<?php
/**
 * OvenFresh MMS - Inventory Service
 * Core service for all inventory operations using append-only ledger
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Services;

use OvenFresh\Db\Database;
use OvenFresh\ValidationException;
use OvenFresh\ConflictException;
use OvenFresh\NotFoundException;

class InventoryService
{
    private BarcodeGenerator $barcodeGenerator;

    public function __construct()
    {
        $this->barcodeGenerator = new BarcodeGenerator();
    }

    /**
     * Post ledger entries and update balance atomically
     * This is the ONLY way to modify inventory
     * 
     * @param string $movementType PUTAWAY|MOVE|PICK|DISPATCH|DAMAGE|ADJUSTMENT|CONSUME|PRODUCE
     * @param string|null $referenceType GRN|SO|PRODUCTION_ORDER|ADJUSTMENT etc.
     * @param int|null $referenceId
     * @param array $lines Array of movement lines
     * @param int $userId
     * @param string|null $remarks
     * @return array Result with ledger_ids
     */
    public function postLedgerAndUpdateBalance(
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        array $lines,
        int $userId,
        ?string $remarks = null
    ): array {
        $validMovementTypes = ['PUTAWAY', 'MOVE', 'PICK', 'DISPATCH', 'DAMAGE', 'ADJUSTMENT', 'CONSUME', 'PRODUCE'];
        
        if (!in_array($movementType, $validMovementTypes)) {
            throw new ValidationException("Invalid movement type: {$movementType}");
        }

        if (empty($lines)) {
            throw new ValidationException('Movement must have at least one line');
        }

        Database::beginTransaction();

        try {
            $ledgerIds = [];
            $processedLines = [];

            foreach ($lines as $index => $line) {
                $result = $this->processMovementLine($line, $movementType, $referenceType, $referenceId, $userId, $remarks, $index);
                $ledgerIds[] = $result['ledger_id'];
                $processedLines[] = $result;
            }

            Database::commit();

            return [
                'success' => true,
                'ledger_ids' => $ledgerIds,
                'lines_processed' => count($processedLines),
                'details' => $processedLines,
            ];

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Process a single movement line
     */
    private function processMovementLine(
        array $line,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        int $userId,
        ?string $remarks,
        int $lineIndex
    ): array {
        // Validate required fields
        $lotId = $line['lot_id'] ?? null;
        $barcode = $line['barcode'] ?? null;
        $itemId = $line['item_id'] ?? null;
        $qty = isset($line['qty']) ? (float) $line['qty'] : null;
        $fromLocationId = $line['from_location_id'] ?? null;
        $toLocationId = $line['to_location_id'] ?? null;
        $unitCost = $line['unit_cost'] ?? null;
        $overrideQc = $line['override_qc'] ?? false;
        $overrideReason = $line['override_reason'] ?? null;

        // Resolve lot from barcode if needed
        if (!$lotId && $barcode) {
            $lot = $this->getLotByBarcode($barcode);
            if (!$lot) {
                throw new NotFoundException("Lot with barcode '{$barcode}' not found (line {$lineIndex})");
            }
            $lotId = (int) $lot['lot_id'];
            $itemId = $itemId ?? (int) $lot['item_id'];
        }

        if (!$lotId) {
            throw new ValidationException("lot_id or barcode is required (line {$lineIndex})");
        }

        if ($qty === null || $qty <= 0) {
            throw new ValidationException("qty must be a positive number (line {$lineIndex})");
        }

        // Get lot details
        $lot = $this->getLot($lotId);
        if (!$lot) {
            throw new NotFoundException("Lot {$lotId} not found (line {$lineIndex})");
        }

        $itemId = $itemId ?? (int) $lot['item_id'];

        // Get item details for lot policy and UOM
        $item = $this->getItem($itemId);
        if (!$item) {
            throw new NotFoundException("Item {$itemId} not found (line {$lineIndex})");
        }

        $uom = $line['uom'] ?? $item['uom_base'];

        // Validate lot policy
        $this->validateLotPolicy($item, $lotId, $lineIndex);

        // Validate QC status for movements that require it
        if ($this->requiresQcPass($movementType)) {
            $this->enforceQcAndExpiry($lot, $movementType, $overrideQc, $overrideReason, $userId);
        }

        // Validate from_location availability
        if ($fromLocationId) {
            $available = $this->getAvailableQty($lotId, $fromLocationId);
            if ($available < $qty) {
                throw new ConflictException(
                    "Insufficient quantity at location. Available: {$available}, Requested: {$qty} (line {$lineIndex})"
                );
            }
        }

        // Validate destination location rules
        if ($toLocationId) {
            $this->enforceLocationRules($itemId, $toLocationId, $lineIndex);
        }

        // Insert ledger entry (append-only)
        $qtyDelta = $this->calculateQtyDelta($movementType, $qty, $fromLocationId, $toLocationId);
        
        $ledgerId = $this->insertLedgerEntry(
            $userId,
            $movementType,
            $referenceType,
            $referenceId,
            $itemId,
            $lotId,
            $fromLocationId,
            $toLocationId,
            $qtyDelta,
            $uom,
            $unitCost,
            $remarks
        );

        // Update balance projection
        if ($fromLocationId) {
            $this->updateBalance($lotId, $fromLocationId, -$qty);
        }
        
        if ($toLocationId) {
            $this->updateBalance($lotId, $toLocationId, $qty);
        }

        return [
            'ledger_id' => $ledgerId,
            'lot_id' => $lotId,
            'item_id' => $itemId,
            'qty' => $qty,
            'from_location_id' => $fromLocationId,
            'to_location_id' => $toLocationId,
        ];
    }

    /**
     * Calculate qty_delta based on movement type
     * For ledger, we record the absolute qty moved
     */
    private function calculateQtyDelta(string $movementType, float $qty, ?int $fromLoc, ?int $toLoc): float
    {
        // For movements that only have a source (CONSUME, DISPATCH, DAMAGE)
        if ($fromLoc && !$toLoc) {
            return -$qty;
        }
        
        // For movements that only have a destination (PUTAWAY, PRODUCE)
        if (!$fromLoc && $toLoc) {
            return $qty;
        }

        // For transfers (MOVE, PICK) - record positive qty as it's a transfer
        return $qty;
    }

    /**
     * Insert a ledger entry (append-only)
     */
    private function insertLedgerEntry(
        int $userId,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        int $itemId,
        int $lotId,
        ?int $fromLocationId,
        ?int $toLocationId,
        float $qtyDelta,
        string $uom,
        ?float $unitCost,
        ?string $remarks
    ): int {
        $sql = "INSERT INTO inventory_ledger 
                (ts, user_id, movement_type, reference_type, reference_id, item_id, lot_id, 
                 from_location_id, to_location_id, qty_delta, uom, unit_cost, remarks)
                VALUES (NOW(3), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        Database::execute($sql, [
            $userId,
            $movementType,
            $referenceType,
            $referenceId,
            $itemId,
            $lotId,
            $fromLocationId,
            $toLocationId,
            $qtyDelta,
            $uom,
            $unitCost,
            $remarks,
        ]);

        return (int) Database::lastInsertId();
    }

    /**
     * Update inventory balance (cached projection)
     */
    private function updateBalance(int $lotId, int $locationId, float $qtyChange): void
    {
        $sql = "INSERT INTO inventory_balance (lot_id, location_id, qty_on_hand, qty_reserved, updated_at)
                VALUES (?, ?, ?, 0, NOW())
                ON DUPLICATE KEY UPDATE 
                    qty_on_hand = qty_on_hand + VALUES(qty_on_hand),
                    updated_at = NOW()";

        Database::execute($sql, [$lotId, $locationId, $qtyChange]);

        // Clean up zero balances
        Database::execute(
            "DELETE FROM inventory_balance WHERE lot_id = ? AND location_id = ? AND qty_on_hand = 0 AND qty_reserved = 0",
            [$lotId, $locationId]
        );
    }

    /**
     * Get available quantity at a location
     */
    public function getAvailableQty(int $lotId, int $locationId): float
    {
        $result = Database::queryOne(
            "SELECT qty_on_hand - qty_reserved AS available FROM inventory_balance 
             WHERE lot_id = ? AND location_id = ?",
            [$lotId, $locationId]
        );

        return $result ? (float) $result['available'] : 0.0;
    }

    /**
     * Get lot by ID
     */
    public function getLot(int $lotId): ?array
    {
        return Database::queryOne(
            "SELECT * FROM lots WHERE lot_id = ?",
            [$lotId]
        );
    }

    /**
     * Get lot by barcode
     */
    public function getLotByBarcode(string $barcode): ?array
    {
        return Database::queryOne(
            "SELECT * FROM lots WHERE barcode = ?",
            [$barcode]
        );
    }

    /**
     * Get item by ID
     */
    public function getItem(int $itemId): ?array
    {
        return Database::queryOne(
            "SELECT * FROM items WHERE item_id = ?",
            [$itemId]
        );
    }

    /**
     * Validate lot policy for item
     */
    private function validateLotPolicy(array $item, ?int $lotId, int $lineIndex): void
    {
        if ($item['lot_policy'] === 'required' && !$lotId) {
            throw new ValidationException(
                "Item '{$item['name']}' requires lot tracking but no lot_id provided (line {$lineIndex})"
            );
        }
    }

    /**
     * Check if movement type requires QC pass
     */
    private function requiresQcPass(string $movementType): bool
    {
        return in_array($movementType, ['PUTAWAY', 'CONSUME', 'DISPATCH', 'PICK']);
    }

    /**
     * Enforce QC status and expiry date
     */
    public function enforceQcAndExpiry(array $lot, string $purpose, bool $override = false, ?string $reason = null, ?int $userId = null): void
    {
        // Check expiry
        if ($lot['expiry_date'] && strtotime($lot['expiry_date']) < strtotime('today')) {
            if (!$override) {
                throw new ConflictException(
                    "Lot {$lot['barcode']} has expired on {$lot['expiry_date']}. Override required."
                );
            }
        }

        // Check QC status
        if ($lot['qc_status'] !== 'PASS') {
            if (!$override) {
                throw new ConflictException(
                    "Lot {$lot['barcode']} QC status is '{$lot['qc_status']}', not PASS. Override required for {$purpose}."
                );
            }

            // Log the override
            if ($userId && $reason) {
                $this->logQcOverride($lot['lot_id'], $userId, $lot['qc_status'], 'PASS', $reason);
            }
        }

        // Check lot status
        if ($lot['status'] !== 'ACTIVE') {
            throw new ConflictException(
                "Lot {$lot['barcode']} status is '{$lot['status']}', cannot be used for {$purpose}."
            );
        }
    }

    /**
     * Log QC override for audit
     */
    private function logQcOverride(int $lotId, int $userId, string $fromStatus, string $toStatus, string $reason): void
    {
        Database::execute(
            "INSERT INTO qc_override_log (lot_id, override_by, from_status, to_status, reason) VALUES (?, ?, ?, ?, ?)",
            [$lotId, $userId, $fromStatus, $toStatus, $reason]
        );
    }

    /**
     * Enforce location rules
     */
    public function enforceLocationRules(int $itemId, int $locationId, int $lineIndex = 0): void
    {
        // Get item details including category
        $item = $this->getItem($itemId);
        if (!$item) {
            throw new NotFoundException("Item {$itemId} not found");
        }

        $categoryId = $item['category_id'];

        // Get location rules
        $rules = Database::query(
            "SELECT * FROM location_rules WHERE location_id = ? ORDER BY rule_type DESC",
            [$locationId]
        );

        // If no rules defined, allow all
        if (empty($rules)) {
            return;
        }

        $hasAllowRules = false;
        $isExplicitlyAllowed = false;
        $isExplicitlyDenied = false;

        foreach ($rules as $rule) {
            // Check if rule applies to this item
            $appliesToItem = ($rule['item_id'] && $rule['item_id'] == $itemId);
            $appliesToCategory = ($rule['category_id'] && $rule['category_id'] == $categoryId);

            if (!$appliesToItem && !$appliesToCategory) {
                continue;
            }

            if ($rule['rule_type'] === 'DENY') {
                $isExplicitlyDenied = true;
                break;
            }

            if ($rule['rule_type'] === 'ALLOW') {
                $hasAllowRules = true;
                $isExplicitlyAllowed = true;
            }
        }

        // If denied explicitly
        if ($isExplicitlyDenied) {
            $location = Database::queryOne("SELECT name FROM locations WHERE location_id = ?", [$locationId]);
            throw new ValidationException(
                "Item '{$item['name']}' is not allowed at location '{$location['name']}' (line {$lineIndex})"
            );
        }

        // If there are ALLOW rules but item is not in any of them
        $anyAllowRules = Database::queryScalar(
            "SELECT COUNT(*) FROM location_rules WHERE location_id = ? AND rule_type = 'ALLOW'",
            [$locationId]
        );

        if ($anyAllowRules > 0 && !$isExplicitlyAllowed) {
            $location = Database::queryOne("SELECT name FROM locations WHERE location_id = ?", [$locationId]);
            throw new ValidationException(
                "Item '{$item['name']}' is not in the allowed list for location '{$location['name']}' (line {$lineIndex})"
            );
        }
    }

    /**
     * Create a new lot
     */
    public function createLot(
        int $itemId,
        string $sourceType,
        ?int $sourceRefId,
        ?string $vendorLot,
        ?string $mfgDate,
        ?string $expiryDate,
        string $qcStatus = 'PENDING'
    ): array {
        $barcode = $this->barcodeGenerator->generate();

        $sql = "INSERT INTO lots 
                (barcode, item_id, source_type, source_ref_id, vendor_lot, mfg_date, expiry_date, qc_status, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE')";

        Database::execute($sql, [
            $barcode,
            $itemId,
            $sourceType,
            $sourceRefId,
            $vendorLot,
            $mfgDate,
            $expiryDate,
            $qcStatus,
        ]);

        $lotId = (int) Database::lastInsertId();

        return [
            'lot_id' => $lotId,
            'barcode' => $barcode,
            'item_id' => $itemId,
            'qc_status' => $qcStatus,
        ];
    }

    /**
     * Get balance for a lot across all locations
     */
    public function getLotBalance(int $lotId): array
    {
        return Database::query(
            "SELECT ib.*, l.name as location_name, l.code as location_code
             FROM inventory_balance ib
             JOIN locations l ON ib.location_id = l.location_id
             WHERE ib.lot_id = ? AND ib.qty_on_hand > 0",
            [$lotId]
        );
    }

    /**
     * Get balance at a specific location
     */
    public function getLocationBalance(int $locationId): array
    {
        return Database::query(
            "SELECT ib.*, lo.barcode, lo.qc_status, lo.expiry_date, lo.status as lot_status,
                    i.name as item_name, i.sku, i.item_type, i.uom_base
             FROM inventory_balance ib
             JOIN lots lo ON ib.lot_id = lo.lot_id
             JOIN items i ON lo.item_id = i.item_id
             WHERE ib.location_id = ? AND ib.qty_on_hand > 0
             ORDER BY lo.expiry_date ASC, ib.lot_id ASC",
            [$locationId]
        );
    }

    /**
     * Reserve quantity (for picking/allocation)
     */
    public function reserveQty(int $lotId, int $locationId, float $qty): bool
    {
        $available = $this->getAvailableQty($lotId, $locationId);
        
        if ($available < $qty) {
            return false;
        }

        Database::execute(
            "UPDATE inventory_balance SET qty_reserved = qty_reserved + ?, updated_at = NOW() 
             WHERE lot_id = ? AND location_id = ?",
            [$qty, $lotId, $locationId]
        );

        return true;
    }

    /**
     * Release reserved quantity
     */
    public function releaseReservedQty(int $lotId, int $locationId, float $qty): void
    {
        Database::execute(
            "UPDATE inventory_balance SET qty_reserved = GREATEST(0, qty_reserved - ?), updated_at = NOW() 
             WHERE lot_id = ? AND location_id = ?",
            [$qty, $lotId, $locationId]
        );
    }

    /**
     * Get ledger entries for audit/trace
     */
    public function getLedger(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['from'])) {
            $where[] = 'il.ts >= ?';
            $params[] = $filters['from'];
        }

        if (!empty($filters['to'])) {
            $where[] = 'il.ts <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }

        if (!empty($filters['item_id'])) {
            $where[] = 'il.item_id = ?';
            $params[] = $filters['item_id'];
        }

        if (!empty($filters['lot_id'])) {
            $where[] = 'il.lot_id = ?';
            $params[] = $filters['lot_id'];
        }

        if (!empty($filters['location_id'])) {
            $where[] = '(il.from_location_id = ? OR il.to_location_id = ?)';
            $params[] = $filters['location_id'];
            $params[] = $filters['location_id'];
        }

        if (!empty($filters['movement_type'])) {
            $where[] = 'il.movement_type = ?';
            $params[] = $filters['movement_type'];
        }

        if (!empty($filters['reference_type'])) {
            $where[] = 'il.reference_type = ?';
            $params[] = $filters['reference_type'];
        }

        if (!empty($filters['reference_id'])) {
            $where[] = 'il.reference_id = ?';
            $params[] = $filters['reference_id'];
        }

        $sql = "SELECT il.*, 
                       u.name as user_name,
                       i.name as item_name, i.sku,
                       lo.barcode as lot_barcode,
                       fl.name as from_location_name,
                       tl.name as to_location_name
                FROM inventory_ledger il
                JOIN users u ON il.user_id = u.id
                JOIN items i ON il.item_id = i.item_id
                JOIN lots lo ON il.lot_id = lo.lot_id
                LEFT JOIN locations fl ON il.from_location_id = fl.location_id
                LEFT JOIN locations tl ON il.to_location_id = tl.location_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY il.ts DESC
                LIMIT 1000";

        return Database::query($sql, $params);
    }
}

