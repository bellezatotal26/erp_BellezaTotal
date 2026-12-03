<?php

namespace SoftNova\Services;

/**
 * Relación producto-proveedor: un producto puede comprarse a varios proveedores,
 * cada uno con su propio código (SKU), costo, tiempo de entrega y mínimo de pedido.
 * El proveedor marcado como principal es el que se sugiere al reponer.
 */
class ProductSupplierService
{
    private \PDO $db;

    /** @var list<array{id:int,name:string,norm:string}>|null */
    private ?array $productNameIndex = null;

    /** @var array<int, list<array{id:int,name:string,norm:string}>> */
    private array $supplierNameIndex = [];

    /** @var array<int, list<array{id:int,digits:string}>> EAN de inventario por longitud (búsqueda de EAN casi igual) */
    private array $barcodeByLength = [];

    public function __construct(\PDO $db)
    {
        $this->db = $db;
        SupplyChainSchema::ensure($db);
    }

    private function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Crea o actualiza el vínculo. Solo sobreescribe los campos enviados,
     * para que una compra no borre datos capturados a mano.
     *
     * @param array{supplier_sku?:string,supplier_product_name?:string,last_cost?:float,last_purchase_date?:?string,lead_time_days?:int,min_order_qty?:int,is_primary?:bool,notes?:string} $data
     */
    public function link(int $productId, int $supplierId, array $data = []): int
    {
        if ($productId <= 0 || $supplierId <= 0) {
            return 0;
        }

        $existing = $this->query(
            "SELECT id FROM product_suppliers WHERE product_id = ? AND supplier_id = ?",
            [$productId, $supplierId]
        )->fetch();

        $sku = isset($data['supplier_sku']) ? substr(trim((string)$data['supplier_sku']), 0, 120) : null;
        $supplierName = isset($data['supplier_product_name'])
            ? substr(trim((string)$data['supplier_product_name']), 0, 255)
            : null;
        $cost = isset($data['last_cost']) ? round(max(0, (float)$data['last_cost']), 2) : null;
        $purchaseDate = $this->normalizeDate($data['last_purchase_date'] ?? null);
        $leadTime = isset($data['lead_time_days']) ? max(0, min(365, (int)$data['lead_time_days'])) : null;
        $minOrder = isset($data['min_order_qty']) ? max(1, (int)$data['min_order_qty']) : null;
        $notes = isset($data['notes']) ? substr(trim((string)$data['notes']), 0, 255) : null;

        if ($existing) {
            $id = (int)$existing['id'];
            $this->query(
                "UPDATE product_suppliers SET
                    supplier_sku = COALESCE(NULLIF(?, ''), supplier_sku),
                    supplier_product_name = COALESCE(NULLIF(?, ''), supplier_product_name),
                    last_cost = COALESCE(?, last_cost),
                    last_purchase_date = COALESCE(?, last_purchase_date),
                    lead_time_days = COALESCE(?, lead_time_days),
                    min_order_qty = COALESCE(?, min_order_qty),
                    notes = COALESCE(NULLIF(?, ''), notes),
                    status = 'active'
                 WHERE id = ?",
                [$sku, $supplierName, $cost, $purchaseDate, $leadTime, $minOrder, $notes, $id]
            );
        } else {
            $this->query(
                "INSERT INTO product_suppliers
                    (product_id, supplier_id, supplier_sku, supplier_product_name, last_cost,
                     last_purchase_date, lead_time_days, min_order_qty, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $productId,
                    $supplierId,
                    $sku,
                    $supplierName,
                    $cost ?? 0.0,
                    $purchaseDate,
                    $leadTime ?? 0,
                    $minOrder ?? 1,
                    $notes,
                ]
            );
            $id = (int)$this->db->lastInsertId();
        }

        // El primer proveedor de un producto queda como principal por defecto.
        $shouldBePrimary = !empty($data['is_primary']) || $this->primaryCount($productId) === 0;
        if ($shouldBePrimary) {
            $this->setPrimary($productId, $supplierId);
        }

        return $id;
    }

    public function unlink(int $productId, int $supplierId): bool
    {
        $wasPrimary = (bool)$this->query(
            "SELECT is_primary FROM product_suppliers WHERE product_id = ? AND supplier_id = ?",
            [$productId, $supplierId]
        )->fetchColumn();

        $this->query(
            "DELETE FROM product_suppliers WHERE product_id = ? AND supplier_id = ?",
            [$productId, $supplierId]
        );

        // Sin principal no hay a quién pedir: se promueve el proveedor más barato.
        if ($wasPrimary) {
            $next = $this->query(
                "SELECT supplier_id FROM product_suppliers
                 WHERE product_id = ? AND status = 'active'
                 ORDER BY last_cost ASC, id ASC LIMIT 1",
                [$productId]
            )->fetchColumn();
            if ($next) {
                $this->setPrimary($productId, (int)$next);
            }
        }

        return true;
    }

    public function setPrimary(int $productId, int $supplierId): void
    {
        $this->query(
            "UPDATE product_suppliers SET is_primary = IF(supplier_id = ?, 1, 0) WHERE product_id = ?",
            [$supplierId, $productId]
        );
    }

    /** @return list<array<string,mixed>> */
    public function suppliersFor(int $productId): array
    {
        return $this->query(
            "SELECT ps.*, s.name supplier_name, s.email supplier_email, s.phone supplier_phone
             FROM product_suppliers ps
             JOIN suppliers s ON s.id = ps.supplier_id
             WHERE ps.product_id = ?
             ORDER BY ps.is_primary DESC, ps.last_cost ASC, s.name ASC",
            [$productId]
        )->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function primaryFor(int $productId): ?array
    {
        $row = $this->query(
            "SELECT ps.*, s.name supplier_name, s.email supplier_email, s.phone supplier_phone
             FROM product_suppliers ps
             JOIN suppliers s ON s.id = ps.supplier_id
             WHERE ps.product_id = ? AND ps.status = 'active'
             ORDER BY ps.is_primary DESC, ps.last_cost ASC, ps.id ASC
             LIMIT 1",
            [$productId]
        )->fetch();

        return $row ?: null;
    }

    /** @return list<array<string,mixed>> */
    public function productsFor(int $supplierId, int $limit = 200): array
    {
        return $this->query(
            "SELECT ps.*, p.code, p.name, p.stock, p.min_stock, p.purchase_price, p.sale_price
             FROM product_suppliers ps
             JOIN products p ON p.id = ps.product_id
             WHERE ps.supplier_id = ? AND p.status = 'active'
             ORDER BY p.name ASC
             LIMIT " . max(1, min(1000, $limit)),
            [$supplierId]
        )->fetchAll();
    }

    /**
     * Busca el producto que corresponde a una línea de factura del proveedor.
     *
     * Prioridad (el EAN manda):
     *  1. EAN exacto (barcode o código del producto igual al EAN de la línea).
     *  2. EAN casi igual (1 dígito distinto: error de lectura de la IA, p. ej. 8 ↔ 6). Dos EAN válidos
     *     nunca difieren en un solo dígito, así que es el mismo producto con un EAN mal digitado.
     *  3. Nombre (exacto, alias del proveedor o similar). Si la línea trae EAN, solo se acepta contra
     *     productos que NO tienen EAN en inventario (un producto con otro EAN es otro producto).
     *  4. SKU/código: solo como ayuda, con la misma restricción. El SKU que queda en inventario es
     *     siempre el del producto existente, nunca el de la factura.
     *
     * @return array{product_id:int,match_type:string,confidence:int}|null
     */
    public function matchInvoiceLine(
        ?int $supplierId,
        string $supplierSku,
        string $description,
        string $barcode = ''
    ): ?array {
        $sku = trim($supplierSku);
        $description = trim($description);
        $barcode = $this->normalizeBarcode($barcode);
        // Con EAN en la línea, los emparejamientos que no son por EAN solo valen contra productos sin EAN.
        $onlyNoEan = $barcode !== '';

        if ($barcode !== '') {
            $row = $this->query(
                "SELECT id FROM products
                 WHERE barcode = ? OR code = ?
                 LIMIT 1",
                [$barcode, $barcode]
            )->fetch();
            if ($row) {
                return ['product_id' => (int)$row['id'], 'match_type' => 'ean', 'confidence' => 100];
            }

            $nearId = $this->findNearBarcodeProduct($barcode);
            if ($nearId > 0) {
                return ['product_id' => $nearId, 'match_type' => 'ean_near', 'confidence' => 85];
            }
        }

        if ($description !== '') {
            $byName = $this->matchByProductName($supplierId, $description, $onlyNoEan);
            if ($byName !== null) {
                return $byName;
            }
        }

        // SKU: ayuda, no prioridad.
        $noEanSql = $onlyNoEan ? " AND (p.barcode IS NULL OR TRIM(p.barcode) = '')" : '';
        if ($supplierId && $sku !== '') {
            $row = $this->query(
                "SELECT ps.product_id FROM product_suppliers ps
                 INNER JOIN products p ON p.id = ps.product_id
                 WHERE ps.supplier_id = ? AND ps.supplier_sku = ? AND ps.status = 'active'" . $noEanSql . "
                 LIMIT 1",
                [$supplierId, $sku]
            )->fetch();
            if ($row) {
                return ['product_id' => (int)$row['product_id'], 'match_type' => 'supplier_sku', 'confidence' => 85];
            }
        }

        if ($sku !== '') {
            $row = $this->query(
                "SELECT p.id FROM products p WHERE (p.code = ? OR p.barcode = ?)" . $noEanSql . " LIMIT 1",
                [$sku, $sku]
            )->fetch();
            if ($row) {
                return ['product_id' => (int)$row['id'], 'match_type' => 'code', 'confidence' => 85];
            }
        }

        return null;
    }

    /**
     * Producto cuyo EAN difiere en exactamente un dígito del EAN de la línea (error de lectura/digitación).
     * Si hay más de un candidato es ambiguo y no se empareja.
     */
    private function findNearBarcodeProduct(string $barcode): int
    {
        $digits = preg_replace('/\D+/', '', $barcode) ?? '';
        $len = strlen($digits);
        if ($len < 8) {
            return 0;
        }
        if (!isset($this->barcodeByLength[$len])) {
            $this->barcodeByLength[$len] = [];
            try {
                $rows = $this->query(
                    "SELECT id, barcode FROM products
                     WHERE barcode IS NOT NULL AND TRIM(barcode) <> '' AND CHAR_LENGTH(TRIM(barcode)) = ?
                     LIMIT 20000",
                    [$len]
                )->fetchAll() ?: [];
            } catch (\Throwable $e) {
                $rows = [];
            }
            foreach ($rows as $r) {
                $bc = preg_replace('/\D+/', '', (string)$r['barcode']) ?? '';
                if (strlen($bc) === $len) {
                    $this->barcodeByLength[$len][] = ['id' => (int)$r['id'], 'digits' => $bc];
                }
            }
        }
        $found = 0;
        foreach ($this->barcodeByLength[$len] as $cand) {
            $diff = 0;
            $c = $cand['digits'];
            for ($i = 0; $i < $len; $i++) {
                if ($c[$i] !== $digits[$i]) {
                    $diff++;
                    if ($diff > 1) {
                        break;
                    }
                }
            }
            if ($diff === 1) {
                if ($found > 0 && $found !== $cand['id']) {
                    return 0; // ambiguo
                }
                $found = $cand['id'];
            }
        }
        return $found;
    }

    /**
     * Empareja por nombre de inventario o alias del proveedor (exacto → normalizado → similar).
     * $onlyNoEan: solo productos sin EAN en inventario.
     *
     * @return array{product_id:int,match_type:string,confidence:int}|null
     */
    private function matchByProductName(?int $supplierId, string $description, bool $onlyNoEan = false): ?array
    {
        $description = trim($description);
        if ($description === '') {
            return null;
        }
        $needle = $this->normalizeProductName($description);
        if ($needle === '' || mb_strlen($needle) < 3) {
            return null;
        }
        $noEanSql = $onlyNoEan ? " AND (barcode IS NULL OR TRIM(barcode) = '')" : '';

        // Exacto (mayúsculas/minúsculas e espacios extremos).
        $row = $this->query(
            "SELECT id FROM products
             WHERE status = 'active' AND LOWER(TRIM(name)) = LOWER(?)" . $noEanSql . "
             LIMIT 1",
            [$description]
        )->fetch();
        if ($row) {
            return ['product_id' => (int)$row['id'], 'match_type' => 'name', 'confidence' => 92];
        }

        // Alias guardado en vínculo proveedor (mismo texto de factura que ya se usó).
        if ($supplierId && $supplierId > 0) {
            $row = $this->query(
                "SELECT ps.product_id
                 FROM product_suppliers ps
                 INNER JOIN products p ON p.id = ps.product_id
                 WHERE ps.supplier_id = ?
                   AND ps.status = 'active'
                   AND p.status = 'active'
                   AND LOWER(TRIM(COALESCE(ps.supplier_product_name, ''))) = LOWER(?)"
                . ($onlyNoEan ? " AND (p.barcode IS NULL OR TRIM(p.barcode) = '')" : '') . "
                 LIMIT 1",
                [$supplierId, $description]
            )->fetch();
            if ($row) {
                return ['product_id' => (int)$row['product_id'], 'match_type' => 'name', 'confidence' => 90];
            }
        }

        $bestId = 0;
        $bestScore = 0.0;
        $bestType = 'name_similar';

        $candidates = $this->productNameIndex();
        if ($supplierId && $supplierId > 0) {
            $candidates = array_merge($candidates, $this->supplierProductNameIndex($supplierId));
        }

        foreach ($candidates as $cand) {
            if ($onlyNoEan && empty($cand['no_ean'])) {
                continue;
            }
            $hay = (string)($cand['norm'] ?? '');
            if ($hay === '') {
                continue;
            }
            if ($hay === $needle) {
                return [
                    'product_id' => (int)$cand['id'],
                    'match_type' => 'name',
                    'confidence' => 90,
                ];
            }

            $score = $this->nameSimilarityScore($needle, $hay);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestId = (int)$cand['id'];
                $bestType = 'name_similar';
            }
        }

        // Umbral alto: auto-emparejar en la revisión (confidence >= 80 en el import).
        if ($bestId > 0 && $bestScore >= 88.0) {
            return [
                'product_id' => $bestId,
                'match_type' => $bestType,
                'confidence' => (int)min(89, max(80, round($bestScore))),
            ];
        }
        // Similar razonable: sugerir con confianza media-alta (aún auto-selecciona).
        if ($bestId > 0 && $bestScore >= 80.0) {
            return [
                'product_id' => $bestId,
                'match_type' => 'name_similar',
                'confidence' => (int)min(84, max(80, round($bestScore))),
            ];
        }

        return null;
    }

    /**
     * @return list<array{id:int,name:string,norm:string}>
     */
    private function productNameIndex(): array
    {
        if ($this->productNameIndex !== null) {
            return $this->productNameIndex;
        }
        $this->productNameIndex = [];
        try {
            $rows = $this->query(
                "SELECT id, name, (barcode IS NULL OR TRIM(barcode) = '') AS no_ean FROM products
                 WHERE status = 'active' AND TRIM(COALESCE(name, '')) <> ''
                 ORDER BY id DESC
                 LIMIT 8000"
            )->fetchAll() ?: [];
        } catch (\Throwable $e) {
            return $this->productNameIndex;
        }
        foreach ($rows as $r) {
            $name = trim((string)($r['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $this->productNameIndex[] = [
                'id' => (int)$r['id'],
                'name' => $name,
                'norm' => $this->normalizeProductName($name),
                'no_ean' => (int)($r['no_ean'] ?? 0) === 1,
            ];
        }
        return $this->productNameIndex;
    }

    /**
     * @return list<array{id:int,name:string,norm:string}>
     */
    private function supplierProductNameIndex(int $supplierId): array
    {
        if (isset($this->supplierNameIndex[$supplierId])) {
            return $this->supplierNameIndex[$supplierId];
        }
        $out = [];
        try {
            $rows = $this->query(
                "SELECT ps.product_id AS id, ps.supplier_product_name AS name,
                        (p.barcode IS NULL OR TRIM(p.barcode) = '') AS no_ean
                 FROM product_suppliers ps
                 INNER JOIN products p ON p.id = ps.product_id
                 WHERE ps.supplier_id = ?
                   AND ps.status = 'active'
                   AND p.status = 'active'
                   AND TRIM(COALESCE(ps.supplier_product_name, '')) <> ''
                 LIMIT 4000",
                [$supplierId]
            )->fetchAll() ?: [];
        } catch (\Throwable $e) {
            $this->supplierNameIndex[$supplierId] = [];
            return [];
        }
        foreach ($rows as $r) {
            $name = trim((string)($r['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $out[] = [
                'id' => (int)$r['id'],
                'name' => $name,
                'norm' => $this->normalizeProductName($name),
                'no_ean' => (int)($r['no_ean'] ?? 0) === 1,
            ];
        }
        $this->supplierNameIndex[$supplierId] = $out;
        return $out;
    }

    /** Normaliza para comparar: minúsculas, sin tildes, sin puntuación sobrante. */
    private function normalizeProductName(string $value): string
    {
        $value = trim(mb_strtolower($value, 'UTF-8'));
        if ($value === '') {
            return '';
        }
        if (class_exists(\Transliterator::class)) {
            $tr = \Transliterator::create('Any-Latin; Latin-ASCII; Lower()');
            if ($tr) {
                $converted = $tr->transliterate($value);
                if (is_string($converted) && $converted !== '') {
                    $value = $converted;
                }
            }
        } elseif (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if (is_string($converted) && $converted !== '') {
                $value = mb_strtolower($converted, 'UTF-8');
            }
        }
        $value = preg_replace('/[^a-z0-9]+/u', ' ', $value) ?? $value;
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return trim($value);
    }

    /** Puntaje 0–100: similar_text + bonus si uno contiene al otro con longitudes cercanas. */
    private function nameSimilarityScore(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }
        if ($a === $b) {
            return 100.0;
        }
        $pct = 0.0;
        similar_text($a, $b, $pct);
        $score = (float)$pct;

        $lenA = mb_strlen($a);
        $lenB = mb_strlen($b);
        $minLen = min($lenA, $lenB);
        $maxLen = max($lenA, $lenB);
        if ($minLen >= 4 && $maxLen > 0) {
            $ratio = $minLen / $maxLen;
            if (str_contains($a, $b) || str_contains($b, $a)) {
                // Contención con longitudes parecidas → muy probable el mismo producto.
                $score = max($score, 72.0 + (28.0 * $ratio));
            }
            // Tokens en común (palabras ≥ 3 chars).
            $tokA = array_values(array_filter(explode(' ', $a), static fn($t) => mb_strlen($t) >= 3));
            $tokB = array_values(array_filter(explode(' ', $b), static fn($t) => mb_strlen($t) >= 3));
            if ($tokA !== [] && $tokB !== []) {
                $setB = array_fill_keys($tokB, true);
                $hit = 0;
                foreach ($tokA as $t) {
                    if (isset($setB[$t])) {
                        $hit++;
                    }
                }
                $tokenScore = 100.0 * $hit / max(count($tokA), count($tokB));
                if ($hit >= 2 || ($hit === 1 && count($tokA) === 1)) {
                    $score = max($score, $tokenScore * 0.92);
                }
            }
        }

        return round(min(100.0, $score), 2);
    }

    private function normalizeBarcode(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        $compact = preg_replace('/[\s\-]/', '', $value) ?? $value;
        return substr($compact, 0, 64);
    }

    /**
     * Registra el vínculo tras recibir una orden de compra, guardando el costo real.
     */
    public function syncFromPurchaseOrder(int $orderId): int
    {
        $rows = $this->query(
            "SELECT o.supplier_id, o.order_date, i.product_id, i.unit_cost
             FROM purchase_orders o
             JOIN purchase_order_items i ON i.purchase_order_id = o.id
             WHERE o.id = ? AND o.supplier_id IS NOT NULL AND i.product_id IS NOT NULL",
            [$orderId]
        )->fetchAll();

        $linked = 0;
        foreach ($rows as $row) {
            $cost = round((float)$row['unit_cost'], 2);
            $payload = [
                'last_purchase_date' => substr((string)$row['order_date'], 0, 10),
            ];
            // No pisar último costo útil con bonificaciones a $0.
            if ($cost > 0.009) {
                $payload['last_cost'] = $cost;
            }
            $this->link((int)$row['product_id'], (int)$row['supplier_id'], $payload);
            $linked++;
        }

        return $linked;
    }

    /**
     * Deriva vínculos a partir del histórico de entradas de inventario.
     * Sirve para poblar la relación en instalaciones que ya venían operando.
     *
     * @return array{linked:int}
     */
    public function backfillFromHistory(int $limit = 500): array
    {
        $linked = 0;
        try {
            $rows = $this->query(
                "SELECT sm.product_id, sm.supplier_id,
                        MAX(COALESCE(sm.movement_date, DATE(sm.created_at))) last_date,
                        AVG(NULLIF(sm.unit_cost, 0)) avg_cost
                 FROM stock_movements sm
                 WHERE sm.supplier_id IS NOT NULL AND sm.type = 'in'
                 GROUP BY sm.product_id, sm.supplier_id
                 ORDER BY last_date DESC
                 LIMIT " . max(1, min(2000, $limit))
            )->fetchAll();
        } catch (\Throwable $e) {
            return ['linked' => 0];
        }

        foreach ($rows as $row) {
            $this->link((int)$row['product_id'], (int)$row['supplier_id'], [
                'last_cost' => (float)($row['avg_cost'] ?? 0),
                'last_purchase_date' => (string)$row['last_date'],
            ]);
            $linked++;
        }

        return ['linked' => $linked];
    }

    private function primaryCount(int $productId): int
    {
        return (int)$this->query(
            "SELECT COUNT(*) FROM product_suppliers WHERE product_id = ? AND is_primary = 1",
            [$productId]
        )->fetchColumn();
    }

    private function normalizeDate(?string $date): ?string
    {
        $date = trim((string)$date);
        if ($date === '') {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return ($dt && $dt->format('Y-m-d') === $date) ? $date : null;
    }
}
