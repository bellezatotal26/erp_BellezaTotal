<?php

namespace SoftNova\Services;

/**
 * Bitácora de importaciones CSV de inventario (un registro por archivo importado).
 *
 * - Cada importación recibe un id de lote que se guarda como reference_id en los
 *   movimientos `csv_import`, para agruparlos en Trazabilidad.
 * - Guarda contadores y el detalle fila a fila (incluye productos sin cambio de stock,
 *   que NO generan movimiento en el kardex).
 * - Registra un evento general en Auditoría (módulo Inventario · acción Importación).
 */
class InventoryImportLog
{
    public const MAX_DETAIL_ROWS = 5000;

    public static function ensureSchema(\PDO $db): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;
        try {
            $db->exec(
                "CREATE TABLE IF NOT EXISTS `inventory_import_batches` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `user_id` INT UNSIGNED NULL,
                    `user_name` VARCHAR(120) NULL,
                    `file_name` VARCHAR(255) NULL,
                    `notes` TEXT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'running',
                    `total_rows` INT NOT NULL DEFAULT 0,
                    `created_count` INT NOT NULL DEFAULT 0,
                    `updated_count` INT NOT NULL DEFAULT 0,
                    `skipped_count` INT NOT NULL DEFAULT 0,
                    `unchanged_count` INT NOT NULL DEFAULT 0,
                    `stock_adjusted_count` INT NOT NULL DEFAULT 0,
                    `data_only_count` INT NOT NULL DEFAULT 0,
                    `unique_products` INT NOT NULL DEFAULT 0,
                    `movements_count` INT NOT NULL DEFAULT 0,
                    `remesas_count` INT NOT NULL DEFAULT 0,
                    `summary` TEXT NULL,
                    `detail_json` LONGTEXT NULL,
                    `started_at` DATETIME NOT NULL,
                    `finished_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_import_batch_started` (`started_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (\Throwable $e) {
            error_log('InventoryImportLog schema: ' . $e->getMessage());
        }
        try {
            if (!$db->query("SHOW COLUMNS FROM inventory_import_batches LIKE 'notes'")->fetch()) {
                $db->exec('ALTER TABLE inventory_import_batches ADD COLUMN `notes` TEXT NULL AFTER `file_name`');
            }
        } catch (\Throwable $e) {
            error_log('InventoryImportLog notes column: ' . $e->getMessage());
        }
    }

    /** Crea el lote (estado "running") y devuelve su id (0 si no se pudo). */
    public static function start(\PDO $db, int $userId, string $fileName = '', string $note = ''): int
    {
        self::ensureSchema($db);
        try {
            $userName = '';
            if ($userId > 0) {
                $st = $db->prepare('SELECT name FROM users WHERE id = ? LIMIT 1');
                $st->execute([$userId]);
                $userName = (string)($st->fetchColumn() ?: '');
            }
            if ($userName === '') {
                $userName = (string)($_SESSION['tenant_user_name'] ?? 'Sistema');
            }
            $fileName = mb_substr(trim($fileName), 0, 255);
            $stmt = $db->prepare(
                "INSERT INTO inventory_import_batches (user_id, user_name, file_name, notes, status, started_at)
                 VALUES (?, ?, ?, ?, 'running', NOW())"
            );
            $note = mb_substr(trim($note), 0, 1000);
            $stmt->execute([
                $userId > 0 ? $userId : null,
                $userName,
                $fileName !== '' ? $fileName : null,
                $note !== '' ? $note : null,
            ]);
            return (int)$db->lastInsertId();
        } catch (\Throwable $e) {
            error_log('InventoryImportLog start: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Cierra el lote con los contadores y deja el evento en Auditoría.
     *
     * @param array<string,mixed> $result Resultado de ProductCsvImporter::importFromFile
     * @param list<array<string,mixed>> $rows Detalle por fila
     */
    public static function finish(\PDO $db, int $batchId, array $result, array $rows): void
    {
        if ($batchId <= 0) {
            return;
        }
        try {
            $json = json_encode(
                array_slice($rows, 0, self::MAX_DETAIL_ROWS),
                JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );
            $stmt = $db->prepare(
                "UPDATE inventory_import_batches SET
                    status = 'completed',
                    total_rows = ?, created_count = ?, updated_count = ?, skipped_count = ?,
                    unchanged_count = ?, stock_adjusted_count = ?, data_only_count = ?,
                    unique_products = ?, movements_count = ?, remesas_count = ?,
                    summary = ?, detail_json = ?, finished_at = NOW()
                 WHERE id = ?"
            );
            $stmt->execute([
                (int)($result['total_rows'] ?? 0),
                (int)($result['created'] ?? 0),
                (int)($result['updated'] ?? 0),
                (int)($result['skipped'] ?? 0),
                (int)($result['unchanged_stock'] ?? 0),
                (int)($result['stock_adjusted'] ?? 0),
                (int)($result['data_only'] ?? 0),
                (int)($result['unique_products'] ?? 0),
                (int)($result['movements'] ?? 0),
                (int)($result['remesas'] ?? 0),
                mb_substr((string)($result['explanation'] ?? ''), 0, 3000),
                $json !== false ? $json : null,
                $batchId,
            ]);
        } catch (\Throwable $e) {
            error_log('InventoryImportLog finish: ' . $e->getMessage());
        }

        self::auditEvent($db, $batchId, $result);
    }

    /** Marca el lote como fallido (excepción durante la importación). */
    public static function fail(\PDO $db, int $batchId, string $message): void
    {
        if ($batchId <= 0) {
            return;
        }
        try {
            $stmt = $db->prepare(
                "UPDATE inventory_import_batches SET status = 'failed', summary = ?, finished_at = NOW() WHERE id = ?"
            );
            $stmt->execute([mb_substr($message, 0, 3000), $batchId]);
        } catch (\Throwable $e) {
            // ignore
        }
        TenantAuditService::safeLog(
            $db,
            'import',
            'inventario',
            'Importación CSV de inventario FALLIDA (lote #' . $batchId . '): ' . mb_substr($message, 0, 300),
            'inventory_import',
            $batchId,
            ['batch_id' => $batchId, 'error' => mb_substr($message, 0, 500)],
            'danger'
        );
    }

    /**
     * Genera (una sola vez) eventos de Auditoría para importaciones CSV anteriores al registro de lotes,
     * reconstruidos desde los movimientos `csv_import` sin lote. Usa la fecha real del primer movimiento.
     */
    public static function backfillLegacyAudit(\PDO $db): void
    {
        $flag = 'import_csv_audit_backfill_v1';
        try {
            $st = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
            $st->execute([$flag]);
            if ($st->fetchColumn() !== false) {
                return;
            }

            new TenantAuditService($db); // asegura esquema y columnas

            $rows = $db->query(
                "SELECT sm.id, sm.user_id, sm.product_id, sm.created_at, u.name AS user_name
                 FROM stock_movements sm
                 LEFT JOIN users u ON u.id = sm.user_id
                 WHERE sm.reference_type = 'csv_import' AND (sm.reference_id IS NULL OR sm.reference_id = 0)
                 ORDER BY sm.created_at ASC, sm.id ASC"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $groups = [];
            $cur = null;
            foreach ($rows as $r) {
                $ts = strtotime((string)$r['created_at']);
                $uid = (int)($r['user_id'] ?? 0);
                if ($cur === null || $cur['uid'] !== $uid || ($ts - $cur['last_ts']) > 600) {
                    if ($cur !== null) {
                        $groups[] = $cur;
                    }
                    $cur = [
                        'uid' => $uid,
                        'user' => (string)($r['user_name'] ?? ''),
                        'first' => (string)$r['created_at'],
                        'last' => (string)$r['created_at'],
                        'last_ts' => $ts,
                        'movements' => 0,
                        'products' => [],
                    ];
                }
                $cur['last'] = (string)$r['created_at'];
                $cur['last_ts'] = $ts;
                $cur['movements']++;
                $cur['products'][(int)$r['product_id']] = true;
            }
            if ($cur !== null) {
                $groups[] = $cur;
            }

            $ins = $db->prepare(
                "INSERT INTO audit_logs
                    (user_id, user_name, action, module, entity_type, entity_id, severity, meta_json, description, created_at)
                 VALUES (?, ?, 'import', 'inventario', 'inventory_import_legacy', NULL, 'info', ?, ?, ?)"
            );
            foreach ($groups as $g) {
                $who = $g['user'] !== '' ? $g['user'] : 'Sistema';
                $products = count($g['products']);
                $desc = sprintf(
                    'Importación CSV de inventario (reconstruida del historial) por %s: %d producto(s) con ajuste de stock, %d movimiento(s) en kardex. '
                    . 'Inicio %s · fin %s. Los productos que ya tenían el mismo stock no generaron movimiento y no se pueden reconstruir.',
                    $who,
                    $products,
                    $g['movements'],
                    $g['first'],
                    $g['last']
                );
                $ins->execute([
                    $g['uid'] > 0 ? $g['uid'] : null,
                    $who,
                    json_encode([
                        'legacy' => true,
                        'products_adjusted' => $products,
                        'movements' => $g['movements'],
                        'first_at' => $g['first'],
                        'last_at' => $g['last'],
                    ], JSON_UNESCAPED_UNICODE),
                    $desc,
                    $g['first'],
                ]);
            }

            $db->prepare(
                "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            )->execute([$flag, date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            error_log('InventoryImportLog backfill: ' . $e->getMessage());
        }
    }

    /**
     * Detecta (una sola vez) actualizaciones masivas de productos SIN movimiento de stock, típicas de una
     * importación CSV que solo cambió datos (nombres, precios...). Se infieren de products.updated_at:
     * grupos de >= 15 productos modificados con menos de 5 min entre sí y sin kardex en ese momento.
     * Es una reconstrucción aproximada: no conoce usuario ni archivo.
     */
    public static function backfillBulkProductUpdates(\PDO $db): void
    {
        $flag = 'import_csv_data_audit_backfill_v1';
        try {
            $st = $db->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
            $st->execute([$flag]);
            if ($st->fetchColumn() !== false) {
                return;
            }
            $hasUpdated = $db->query("SHOW COLUMNS FROM products LIKE 'updated_at'")->fetch();
            if (!$hasUpdated) {
                self::markFlag($db, $flag);
                return;
            }
            new TenantAuditService($db);

            $rows = $db->query(
                "SELECT p.id, p.updated_at
                 FROM products p
                 WHERE p.updated_at > p.created_at + INTERVAL 1 MINUTE
                   AND NOT EXISTS (
                        SELECT 1 FROM stock_movements sm
                        WHERE sm.product_id = p.id
                          AND sm.created_at BETWEEN p.updated_at - INTERVAL 2 MINUTE AND p.updated_at + INTERVAL 2 MINUTE
                   )
                 ORDER BY p.updated_at ASC"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];

            $clusters = [];
            $cur = null;
            foreach ($rows as $r) {
                $ts = strtotime((string)$r['updated_at']);
                if ($cur === null || ($ts - $cur['last_ts']) > 300) {
                    if ($cur !== null) {
                        $clusters[] = $cur;
                    }
                    $cur = ['first' => (string)$r['updated_at'], 'last' => (string)$r['updated_at'], 'last_ts' => $ts, 'count' => 0];
                }
                $cur['last'] = (string)$r['updated_at'];
                $cur['last_ts'] = $ts;
                $cur['count']++;
            }
            if ($cur !== null) {
                $clusters[] = $cur;
            }

            $ins = $db->prepare(
                "INSERT INTO audit_logs
                    (user_id, user_name, action, module, entity_type, entity_id, severity, meta_json, description, created_at)
                 VALUES (NULL, 'Sistema', 'import', 'inventario', 'inventory_import_legacy', NULL, 'info', ?, ?, ?)"
            );
            foreach ($clusters as $c) {
                if ($c['count'] < 15) {
                    continue;
                }
                $desc = sprintf(
                    'Actualización masiva de datos de productos detectada (posible importación CSV sin cambio de stock): '
                    . '%d producto(s) modificados entre %s y %s. Reconstruido del historial; no se conoce el usuario ni el archivo.',
                    $c['count'],
                    $c['first'],
                    $c['last']
                );
                $ins->execute([
                    json_encode([
                        'legacy' => true,
                        'inferred' => 'products.updated_at',
                        'products_modified' => $c['count'],
                        'first_at' => $c['first'],
                        'last_at' => $c['last'],
                    ], JSON_UNESCAPED_UNICODE),
                    $desc,
                    $c['first'],
                ]);
            }
            self::markFlag($db, $flag);
        } catch (\Throwable $e) {
            error_log('InventoryImportLog bulk backfill: ' . $e->getMessage());
        }
    }

    private static function markFlag(\PDO $db, string $flag): void
    {
        try {
            $db->prepare(
                "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
            )->execute([$flag, date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            // ignore
        }
    }

    /** @param array<string,mixed> $result */
    private static function auditEvent(\PDO $db, int $batchId, array $result): void
    {
        $batch = self::find($db, $batchId, false);
        $file = (string)($batch['file_name'] ?? '');
        $who = (string)($batch['user_name'] ?? '');
        $note = trim((string)($batch['notes'] ?? ''));

        $created = (int)($result['created'] ?? 0);
        $updated = (int)($result['updated'] ?? 0);
        $skipped = (int)($result['skipped'] ?? 0);
        $adjusted = (int)($result['stock_adjusted'] ?? 0);
        $unchanged = (int)($result['unchanged_stock'] ?? 0);
        $dataOnly = (int)($result['data_only'] ?? 0);
        $movements = (int)($result['movements'] ?? 0);

        $desc = sprintf(
            'Importación CSV de inventario%s%s (lote #%d): %d fila(s) → %d producto(s) distintos · %d nuevos, %d actualizados '
            . '(%d con ajuste de stock, %d sin cambio de stock, %d solo datos), %d movimiento(s) en kardex%s.',
            $file !== '' ? ' «' . $file . '»' : '',
            $who !== '' ? ' por ' . $who : '',
            $batchId,
            (int)($result['total_rows'] ?? 0),
            (int)($result['unique_products'] ?? 0),
            $created,
            $updated,
            $adjusted,
            $unchanged,
            $dataOnly,
            $movements,
            ($skipped > 0 ? ', ' . $skipped . ' omitida(s)' : '')
            . ((int)($result['names_changed'] ?? 0) > 0 ? ', ' . (int)$result['names_changed'] . ' nombre(s) modificado(s)' : '')
        );
        if ($note !== '') {
            $desc .= ' Observación: ' . $note;
        }

        TenantAuditService::safeLog(
            $db,
            'import',
            'inventario',
            $desc,
            'inventory_import',
            $batchId,
            [
                'batch_id' => $batchId,
                'file' => $file,
                'user' => $who,
                'note' => $note,
                'total_rows' => (int)($result['total_rows'] ?? 0),
                'unique_products' => (int)($result['unique_products'] ?? 0),
                'created' => $created,
                'updated' => $updated,
                'stock_adjusted' => $adjusted,
                'unchanged_stock' => $unchanged,
                'data_only' => $dataOnly,
                'names_changed' => (int)($result['names_changed'] ?? 0),
                'skipped' => $skipped,
                'movements' => $movements,
                'remesas' => (int)($result['remesas'] ?? 0),
                'skip_reasons' => $result['skip_reasons'] ?? [],
            ],
            $skipped > 0 ? 'warning' : 'info'
        );
    }

    /** @return array<string,mixed>|null */
    public static function find(\PDO $db, int $id, bool $withDetail = true): ?array
    {
        if ($id <= 0) {
            return null;
        }
        self::ensureSchema($db);
        try {
            $cols = $withDetail ? '*' : 'id, user_id, user_name, file_name, notes, status, total_rows, created_count, updated_count, '
                . 'skipped_count, unchanged_count, stock_adjusted_count, data_only_count, unique_products, movements_count, '
                . 'remesas_count, summary, started_at, finished_at';
            $stmt = $db->prepare("SELECT {$cols} FROM inventory_import_batches WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            if ($withDetail) {
                $decoded = json_decode((string)($row['detail_json'] ?? ''), true);
                $row['detail'] = is_array($decoded) ? $decoded : [];
                unset($row['detail_json']);
            }
            return $row;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** @return list<array<string,mixed>> */
    public static function recent(\PDO $db, int $limit = 8): array
    {
        self::ensureSchema($db);
        $limit = max(1, min(50, $limit));
        try {
            return $db->query(
                "SELECT id, user_id, user_name, file_name, notes, status, total_rows, created_count, updated_count, skipped_count,
                        unchanged_count, stock_adjusted_count, data_only_count, unique_products, movements_count,
                        remesas_count, started_at, finished_at
                 FROM inventory_import_batches
                 ORDER BY id DESC
                 LIMIT {$limit}"
            )->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @param list<int> $ids
     * @return array<int,array<string,mixed>> indexado por id
     */
    public static function byIds(\PDO $db, array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $i): bool => $i > 0)));
        if ($ids === []) {
            return [];
        }
        self::ensureSchema($db);
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $db->prepare(
                "SELECT id, user_name, file_name, notes, status, total_rows, created_count, updated_count, skipped_count,
                        unchanged_count, stock_adjusted_count, data_only_count, unique_products, movements_count, started_at
                 FROM inventory_import_batches WHERE id IN ({$in})"
            );
            $stmt->execute($ids);
            $out = [];
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [] as $row) {
                $out[(int)$row['id']] = $row;
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
