<?php

namespace SoftNova\Services;

/**
 * Abonos/pagos de venta: estado activo vs revertido (trazabilidad sin borrar histórico).
 * No depende de TenantModel (clase inexistente en este proyecto).
 */
class SalePaymentService
{
    private \PDO $db;

    /** null = desconocido, true/false = ya verificado en este request. */
    private static ?bool $hasStatusColumn = null;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    private function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Condición SQL: solo pagos vigentes (CxC, cierres, totales). */
    public static function activeSql(string $alias = 'sp'): string
    {
        if (self::$hasStatusColumn === false) {
            return '1=1';
        }
        $a = preg_replace('/[^a-zA-Z0-9_]/', '', $alias) ?: 'sp';
        return "COALESCE({$a}.status, 'active') = 'active'";
    }

    public static function hasStatusColumnCached(): ?bool
    {
        return self::$hasStatusColumn;
    }

    /**
     * Asegura columnas de reverso. Devuelve true si `status` existe (o se creó).
     */
    public function ensureReverseSchema(): bool
    {
        if (self::$hasStatusColumn === true) {
            return true;
        }

        try {
            $have = $this->columnMap();
            if (!empty($have['status'])) {
                self::$hasStatusColumn = true;
                $this->ensureAuxColumns($have);
                return true;
            }

            $this->db->exec(
                "ALTER TABLE sale_payments
                 ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'active'
                 COMMENT 'active|reversed'"
            );
            $have = $this->columnMap();
            if (empty($have['status'])) {
                self::$hasStatusColumn = false;
                error_log('SalePaymentService::ensureReverseSchema: no se pudo crear columna status');
                return false;
            }
            self::$hasStatusColumn = true;
            $this->ensureAuxColumns($have);
            try {
                $this->db->exec(
                    "CREATE INDEX idx_sale_payments_status ON sale_payments (sale_id, status)"
                );
            } catch (\Throwable $e) {
                // índice ya existe
            }
            return true;
        } catch (\Throwable $e) {
            try {
                $have = $this->columnMap();
                self::$hasStatusColumn = !empty($have['status']);
                if (self::$hasStatusColumn) {
                    $this->ensureAuxColumns($have);
                    return true;
                }
            } catch (\Throwable $e2) {
                self::$hasStatusColumn = false;
            }
            error_log('SalePaymentService::ensureReverseSchema: ' . $e->getMessage());
            return self::$hasStatusColumn === true;
        }
    }

    public function sumActivePaid(int $saleId): float
    {
        $this->ensureReverseSchema();
        if ($saleId <= 0) {
            return 0.0;
        }
        try {
            if (self::$hasStatusColumn !== false) {
                return round((float)$this->query(
                    "SELECT COALESCE(SUM(amount), 0) FROM sale_payments
                     WHERE sale_id = ? AND COALESCE(status, 'active') = 'active'",
                    [$saleId]
                )->fetchColumn(), 2);
            }
        } catch (\Throwable $e) {
            self::$hasStatusColumn = false;
        }
        return round((float)$this->query(
            "SELECT COALESCE(SUM(amount), 0) FROM sale_payments WHERE sale_id = ?",
            [$saleId]
        )->fetchColumn(), 2);
    }

    /** @return array<string,bool> */
    private function columnMap(): array
    {
        $cols = $this->query('SHOW COLUMNS FROM sale_payments')->fetchAll(\PDO::FETCH_ASSOC) ?: [];
        $have = [];
        foreach ($cols as $c) {
            $have[strtolower((string)($c['Field'] ?? ''))] = true;
        }
        return $have;
    }

    /** @param array<string,bool> $have */
    private function ensureAuxColumns(array $have): void
    {
        $adds = [
            'reversed_at' => "ADD COLUMN reversed_at DATETIME NULL",
            'reversed_by' => "ADD COLUMN reversed_by INT UNSIGNED NULL",
            'reversed_reason' => "ADD COLUMN reversed_reason VARCHAR(255) NULL",
            'card_origin' => "ADD COLUMN card_origin VARCHAR(20) NULL COMMENT 'national|international'",
        ];
        foreach ($adds as $col => $ddl) {
            if (!empty($have[$col])) {
                continue;
            }
            try {
                $this->db->exec("ALTER TABLE sale_payments {$ddl}");
                $have[$col] = true;
            } catch (\Throwable $e) {
                try {
                    $have = $this->columnMap();
                    if (empty($have[$col])) {
                        error_log("SalePaymentService aux {$col}: " . $e->getMessage());
                    }
                } catch (\Throwable $e2) {
                }
            }
        }
    }

    public function hasCardOriginColumn(): bool
    {
        $this->ensureReverseSchema();
        try {
            return !empty($this->columnMap()['card_origin']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** @return 'national'|'international'|null */
    public static function normalizeCardOrigin($origin): ?string
    {
        $v = strtolower(trim((string)$origin));
        if ($v === 'international' || $v === 'intl' || $v === 'internacional') {
            return 'international';
        }
        if ($v === 'national' || $v === 'nacional' || $v === '') {
            return $v === '' ? null : 'national';
        }
        return null;
    }

    /**
     * Inserta un pago; incluye card_origin si la columna existe.
     *
     * @return int id del pago
     */
    public function insertPayment(
        int $saleId,
        float $amount,
        string $method,
        string $notes,
        ?int $userId,
        ?string $cardOrigin = null,
        bool $useNowDate = false
    ): int {
        $this->ensureReverseSchema();
        $origin = self::normalizeCardOrigin($cardOrigin);
        $method = PaymentMethodCatalog::normalize($method);
        if (!in_array($method, CommissionService::GATEWAY_METHODS, true)) {
            $origin = null;
        } elseif ($origin === null) {
            $origin = 'national';
        }

        $hasOrigin = $this->hasCardOriginColumn();
        if ($useNowDate && $hasOrigin) {
            $this->query(
                "INSERT INTO sale_payments (sale_id, amount, payment_date, payment_method, notes, user_id, card_origin)
                 VALUES (?, ?, NOW(), ?, ?, ?, ?)",
                [$saleId, $amount, $method, $notes, $userId, $origin]
            );
        } elseif ($useNowDate) {
            $this->query(
                "INSERT INTO sale_payments (sale_id, amount, payment_date, payment_method, notes, user_id)
                 VALUES (?, ?, NOW(), ?, ?, ?)",
                [$saleId, $amount, $method, $notes, $userId]
            );
        } elseif ($hasOrigin) {
            $this->query(
                "INSERT INTO sale_payments (sale_id, amount, payment_method, notes, user_id, card_origin)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$saleId, $amount, $method, $notes, $userId, $origin]
            );
        } else {
            $this->query(
                "INSERT INTO sale_payments (sale_id, amount, payment_method, notes, user_id)
                 VALUES (?, ?, ?, ?, ?)",
                [$saleId, $amount, $method, $notes, $userId]
            );
        }
        return (int)$this->db->lastInsertId();
    }
}
