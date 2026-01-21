<?php
/**
 * OvenFresh MMS - Inventory Controller
 * Handles inventory movements, balance, and scanning
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Controllers;

use OvenFresh\Db\Database;
use OvenFresh\ValidationException;
use OvenFresh\NotFoundException;
use OvenFresh\Services\InventoryService;

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Db/Database.php';
require_once __DIR__ . '/../Services/InventoryService.php';

class InventoryController extends BaseController
{
    private InventoryService $inventoryService;

    public function __construct()
    {
        $this->inventoryService = new InventoryService();
    }

    /**
     * POST /v1/inventory/movements
     * Create inventory movement(s)
     */
    public function movements(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'movement_type', 'lines']);

        $userId = $this->getInt($body, 'user_id');
        $movementType = strtoupper($this->getString($body, 'movement_type'));
        $referenceType = $this->getString($body, 'reference_type');
        $referenceId = $this->getInt($body, 'reference_id');
        $remarks = $this->getString($body, 'remarks');
        $lines = $this->getArray($body, 'lines');

        if (empty($lines)) {
            throw new ValidationException('At least one line is required');
        }

        // Process each line
        $processedLines = [];
        foreach ($lines as $index => $line) {
            $processedLines[] = [
                'lot_id' => $line['lot_id'] ?? null,
                'barcode' => $line['barcode'] ?? null,
                'item_id' => $line['item_id'] ?? null,
                'qty' => isset($line['qty']) ? (float) $line['qty'] : null,
                'from_location_id' => $line['from_location_id'] ?? null,
                'to_location_id' => $line['to_location_id'] ?? null,
                'unit_cost' => $line['unit_cost'] ?? null,
                'override_qc' => $line['override_qc'] ?? false,
                'override_reason' => $line['override_reason'] ?? null,
            ];
        }

        $result = $this->inventoryService->postLedgerAndUpdateBalance(
            $movementType,
            $referenceType,
            $referenceId,
            $processedLines,
            $userId,
            $remarks
        );

        return $this->success([
            'movement_type' => $movementType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'ledger_entries_created' => count($result['ledger_ids']),
            'ledger_ids' => $result['ledger_ids'],
            'details' => $result['details'],
        ], 'Movement recorded successfully');
    }

    /**
     * POST /v1/scan/barcode
     * Scan barcode and get lot information
     */
    public function scanBarcode(array $params, array $body): array
    {
        $this->validateRequired($body, ['barcode']);

        $barcode = $this->getString($body, 'barcode');

        // Find lot by barcode
        $lot = $this->inventoryService->getLotByBarcode($barcode);

        if (!$lot) {
            throw new NotFoundException("Barcode '{$barcode}' not found");
        }

        // Get item details
        $item = $this->inventoryService->getItem($lot['item_id']);

        // Get current locations and quantities
        $balances = $this->inventoryService->getLotBalance($lot['lot_id']);

        $totalQty = 0;
        $locations = [];
        
        foreach ($balances as $balance) {
            $available = (float) $balance['qty_on_hand'] - (float) $balance['qty_reserved'];
            $totalQty += $available;
            
            $locations[] = [
                'location_id' => (int) $balance['location_id'],
                'location_name' => $balance['location_name'],
                'location_code' => $balance['location_code'],
                'qty_on_hand' => round((float) $balance['qty_on_hand'], 4),
                'qty_reserved' => round((float) $balance['qty_reserved'], 4),
                'qty_available' => round($available, 4),
            ];
        }

        // Check expiry
        $isExpired = false;
        $daysToExpiry = null;
        
        if ($lot['expiry_date']) {
            $expiryTs = strtotime($lot['expiry_date']);
            $todayTs = strtotime('today');
            $isExpired = $expiryTs < $todayTs;
            $daysToExpiry = (int) (($expiryTs - $todayTs) / 86400);
        }

        return $this->success([
            'lot' => [
                'lot_id' => (int) $lot['lot_id'],
                'barcode' => $lot['barcode'],
                'vendor_lot' => $lot['vendor_lot'],
                'mfg_date' => $lot['mfg_date'],
                'expiry_date' => $lot['expiry_date'],
                'qc_status' => $lot['qc_status'],
                'status' => $lot['status'],
                'source_type' => $lot['source_type'],
                'created_at' => $lot['created_at'],
            ],
            'item' => [
                'item_id' => (int) $item['item_id'],
                'sku' => $item['sku'],
                'name' => $item['name'],
                'item_type' => $item['item_type'],
                'uom_base' => $item['uom_base'],
                'lot_policy' => $item['lot_policy'],
            ],
            'inventory' => [
                'total_available' => round($totalQty, 4),
                'uom' => $item['uom_base'],
                'locations' => $locations,
            ],
            'flags' => [
                'is_expired' => $isExpired,
                'days_to_expiry' => $daysToExpiry,
                'qc_passed' => $lot['qc_status'] === 'PASS',
                'is_active' => $lot['status'] === 'ACTIVE',
            ],
        ]);
    }

    /**
     * GET /v1/inventory/balance
     * Get inventory balance by location or item
     */
    public function balance(array $params, array $body): array
    {
        $locationId = $_GET['location_id'] ?? null;
        $itemId = $_GET['item_id'] ?? null;
        $includeEmpty = ($_GET['include_empty'] ?? '0') === '1';

        if (!$locationId && !$itemId) {
            throw new ValidationException('Either location_id or item_id is required');
        }

        $where = ['ib.qty_on_hand > 0 OR ib.qty_reserved > 0'];
        $queryParams = [];

        if ($locationId) {
            $where[] = 'ib.location_id = ?';
            $queryParams[] = (int) $locationId;
        }

        if ($itemId) {
            $where[] = 'lo.item_id = ?';
            $queryParams[] = (int) $itemId;
        }

        if (!$includeEmpty) {
            $where[] = 'ib.qty_on_hand > 0';
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $balances = Database::query(
            "SELECT ib.*, 
                    lo.barcode, lo.vendor_lot, lo.expiry_date, lo.qc_status, lo.status as lot_status,
                    i.item_id, i.name as item_name, i.sku, i.item_type, i.uom_base,
                    l.name as location_name, l.code as location_code
             FROM inventory_balance ib
             JOIN lots lo ON ib.lot_id = lo.lot_id
             JOIN items i ON lo.item_id = i.item_id
             JOIN locations l ON ib.location_id = l.location_id
             {$whereClause}
             ORDER BY i.name, lo.expiry_date ASC, ib.lot_id",
            $queryParams
        );

        // Calculate totals
        $totals = [];
        foreach ($balances as $row) {
            $key = $row['item_id'];
            if (!isset($totals[$key])) {
                $totals[$key] = [
                    'item_id' => (int) $row['item_id'],
                    'item_name' => $row['item_name'],
                    'sku' => $row['sku'],
                    'uom' => $row['uom_base'],
                    'total_on_hand' => 0,
                    'total_reserved' => 0,
                    'total_available' => 0,
                ];
            }
            $totals[$key]['total_on_hand'] += (float) $row['qty_on_hand'];
            $totals[$key]['total_reserved'] += (float) $row['qty_reserved'];
            $totals[$key]['total_available'] += (float) $row['qty_on_hand'] - (float) $row['qty_reserved'];
        }

        return $this->success([
            'balances' => $balances,
            'totals' => array_values($totals),
        ]);
    }

    /**
     * GET /v1/inventory/ledger
     * Get inventory ledger entries (audit log)
     */
    public function ledger(array $params, array $body): array
    {
        $filters = [
            'from' => $_GET['from'] ?? null,
            'to' => $_GET['to'] ?? null,
            'item_id' => $_GET['item_id'] ?? null,
            'lot_id' => $_GET['lot_id'] ?? null,
            'location_id' => $_GET['location_id'] ?? null,
            'movement_type' => $_GET['movement_type'] ?? null,
            'reference_type' => $_GET['reference_type'] ?? null,
            'reference_id' => $_GET['reference_id'] ?? null,
        ];

        $entries = $this->inventoryService->getLedger($filters);

        return $this->success([
            'count' => count($entries),
            'entries' => $entries,
        ]);
    }

    /**
     * GET /v1/trace/lot/{lot_id}
     * Get full traceability for a lot
     */
    public function traceLot(array $params, array $body): array
    {
        $lotId = (int) $params['lot_id'];

        $lot = $this->inventoryService->getLot($lotId);
        if (!$lot) {
            throw new NotFoundException("Lot {$lotId} not found");
        }

        $item = $this->inventoryService->getItem($lot['item_id']);

        // Get all ledger entries for this lot
        $ledgerEntries = Database::query(
            "SELECT il.*, u.name as user_name,
                    fl.name as from_location_name, tl.name as to_location_name
             FROM inventory_ledger il
             JOIN users u ON il.user_id = u.id
             LEFT JOIN locations fl ON il.from_location_id = fl.location_id
             LEFT JOIN locations tl ON il.to_location_id = tl.location_id
             WHERE il.lot_id = ?
             ORDER BY il.ts ASC",
            [$lotId]
        );

        // If this is a produced lot, get the consumed lots (upstream)
        $upstreamLots = [];
        if ($lot['source_type'] === 'PRODUCTION') {
            $batchConsumption = Database::query(
                "SELECT bc.*, lo.barcode as consumed_lot_barcode, i.name as ingredient_name
                 FROM batch_consumption bc
                 JOIN lots lo ON bc.lot_id = lo.lot_id
                 JOIN items i ON bc.ingredient_item_id = i.item_id
                 JOIN production_orders po ON bc.batch_id = po.batch_id
                 JOIN batch_outputs bo ON po.batch_id = bo.batch_id
                 WHERE bo.produced_lot_id = ?
                 ORDER BY bc.step_id",
                [$lotId]
            );
            $upstreamLots = $batchConsumption;
        }

        // Get downstream usage (if this lot was consumed in production)
        $downstreamLots = Database::query(
            "SELECT bo.*, lo.barcode as produced_lot_barcode, i.name as output_name, bc.qty_used
             FROM batch_consumption bc
             JOIN production_orders po ON bc.batch_id = po.batch_id
             JOIN batch_outputs bo ON po.batch_id = bo.batch_id
             JOIN lots lo ON bo.produced_lot_id = lo.lot_id
             JOIN items i ON bo.output_item_id = i.item_id
             WHERE bc.lot_id = ?",
            [$lotId]
        );

        // Get dispatch/shipping info
        $dispatches = Database::query(
            "SELECT il.*, il.reference_type, il.reference_id, il.remarks
             FROM inventory_ledger il
             WHERE il.lot_id = ? AND il.movement_type = 'DISPATCH'
             ORDER BY il.ts",
            [$lotId]
        );

        // Current balance
        $currentBalance = $this->inventoryService->getLotBalance($lotId);

        return $this->success([
            'lot' => [
                'lot_id' => (int) $lot['lot_id'],
                'barcode' => $lot['barcode'],
                'vendor_lot' => $lot['vendor_lot'],
                'source_type' => $lot['source_type'],
                'source_ref_id' => $lot['source_ref_id'],
                'mfg_date' => $lot['mfg_date'],
                'expiry_date' => $lot['expiry_date'],
                'qc_status' => $lot['qc_status'],
                'status' => $lot['status'],
                'created_at' => $lot['created_at'],
            ],
            'item' => [
                'item_id' => (int) $item['item_id'],
                'sku' => $item['sku'],
                'name' => $item['name'],
                'item_type' => $item['item_type'],
            ],
            'current_balance' => $currentBalance,
            'ledger_history' => $ledgerEntries,
            'upstream' => [
                'description' => 'Lots consumed to produce this lot (if production)',
                'lots' => $upstreamLots,
            ],
            'downstream' => [
                'description' => 'Products made using this lot',
                'lots' => $downstreamLots,
            ],
            'dispatches' => $dispatches,
        ]);
    }

    /**
     * GET /v1/inventory/lot/{lot_id}
     * Get lot details
     */
    public function lotDetails(array $params, array $body): array
    {
        $lotId = (int) $params['lot_id'];

        $lot = $this->inventoryService->getLot($lotId);
        if (!$lot) {
            throw new NotFoundException("Lot {$lotId} not found");
        }

        $item = $this->inventoryService->getItem($lot['item_id']);
        $balances = $this->inventoryService->getLotBalance($lotId);

        return $this->success([
            'lot' => $lot,
            'item' => $item,
            'balances' => $balances,
        ]);
    }
}

