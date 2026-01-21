<?php
/**
 * OvenFresh MMS - Inbound Controller
 * Handles GRN, QC, and Putaway operations
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Controllers;

use OvenFresh\Db\Database;
use OvenFresh\ValidationException;
use OvenFresh\NotFoundException;
use OvenFresh\ConflictException;
use OvenFresh\Services\InventoryService;
use OvenFresh\Services\BarcodeGenerator;

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Db/Database.php';
require_once __DIR__ . '/../Services/InventoryService.php';
require_once __DIR__ . '/../Services/BarcodeGenerator.php';

class InboundController extends BaseController
{
    private InventoryService $inventoryService;
    private BarcodeGenerator $barcodeGenerator;

    public function __construct()
    {
        $this->inventoryService = new InventoryService();
        $this->barcodeGenerator = new BarcodeGenerator();
    }

    /**
     * POST /v1/inbound/gate-receive
     * Create a new GRN (Goods Received Note)
     */
    public function gateReceive(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id']);

        $userId = $this->getInt($body, 'user_id');
        $poId = $this->getInt($body, 'po_id');
        $vehicleNo = $this->getString($body, 'vehicle_no');
        $invoiceNo = $this->getString($body, 'invoice_no');
        $vendorId = $this->getInt($body, 'vendor_id');
        $remarks = $this->getString($body, 'remarks');

        // Generate GRN number
        $grnNumber = $this->barcodeGenerator->generateGrnNumber();

        Database::execute(
            "INSERT INTO grn_headers 
             (grn_number, po_id, vendor_id, vehicle_no, invoice_no, received_by, status, remarks)
             VALUES (?, ?, ?, ?, ?, ?, 'DRAFT', ?)",
            [$grnNumber, $poId, $vendorId, $vehicleNo, $invoiceNo, $userId, $remarks]
        );

        $grnId = (int) Database::lastInsertId();

        return $this->success([
            'grn_id' => $grnId,
            'grn_number' => $grnNumber,
            'status' => 'DRAFT',
            'message' => 'GRN created successfully',
        ]);
    }

    /**
     * POST /v1/inbound/grn/{grn_id}/lines
     * Add lines to a GRN
     */
    public function addGrnLines(array $params, array $body): array
    {
        $grnId = (int) $params['grn_id'];
        $lines = $this->getArray($body, 'lines');

        if (empty($lines)) {
            throw new ValidationException('At least one line is required');
        }

        // Verify GRN exists and is in DRAFT status
        $grn = $this->getGrn($grnId);
        if ($grn['status'] !== 'DRAFT') {
            throw new ConflictException("Cannot add lines. GRN status is '{$grn['status']}'");
        }

        $addedLines = [];

        foreach ($lines as $index => $line) {
            $itemId = $line['item_id'] ?? null;
            $expectedQty = $line['expected_qty'] ?? null;
            $receivedQty = $line['received_qty'] ?? null;
            $uom = $line['uom'] ?? null;
            $vendorLot = $line['vendor_lot'] ?? null;
            $expiryDate = $line['expiry_date'] ?? null;

            if (!$itemId) {
                throw new ValidationException("item_id is required (line {$index})");
            }

            // Validate item exists
            $item = $this->inventoryService->getItem($itemId);
            if (!$item) {
                throw new NotFoundException("Item {$itemId} not found (line {$index})");
            }

            $uom = $uom ?? $item['uom_base'];

            Database::execute(
                "INSERT INTO grn_lines 
                 (grn_id, item_id, expected_qty, received_qty, uom, vendor_lot, expiry_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?)",
                [$grnId, $itemId, $expectedQty, $receivedQty, $uom, $vendorLot, $expiryDate]
            );

            $addedLines[] = [
                'line_id' => (int) Database::lastInsertId(),
                'item_id' => $itemId,
                'item_name' => $item['name'],
            ];
        }

        return $this->success([
            'grn_id' => $grnId,
            'lines_added' => count($addedLines),
            'lines' => $addedLines,
        ]);
    }

    /**
     * GET /v1/inbound/grn/{grn_id}
     * Get GRN details with lines
     */
    public function getGrnDetails(array $params, array $body): array
    {
        $grnId = (int) $params['grn_id'];

        $grn = Database::queryOne(
            "SELECT g.*, u.name as received_by_name
             FROM grn_headers g
             JOIN users u ON g.received_by = u.id
             WHERE g.grn_id = ?",
            [$grnId]
        );

        if (!$grn) {
            throw new NotFoundException("GRN {$grnId} not found");
        }

        $lines = Database::query(
            "SELECT gl.*, i.name as item_name, i.sku, i.uom_base, i.lot_policy,
                    lo.barcode as lot_barcode
             FROM grn_lines gl
             JOIN items i ON gl.item_id = i.item_id
             LEFT JOIN lots lo ON gl.lot_id = lo.lot_id
             WHERE gl.grn_id = ?
             ORDER BY gl.line_id",
            [$grnId]
        );

        $grn['lines'] = $lines;

        return $this->success($grn);
    }

    /**
     * GET /v1/inbound/grn
     * List GRNs with filters
     */
    public function listGrn(array $params, array $body): array
    {
        $status = $_GET['status'] ?? null;
        $fromDate = $_GET['from'] ?? null;
        $toDate = $_GET['to'] ?? null;

        $where = [];
        $queryParams = [];

        if ($status) {
            $where[] = 'g.status = ?';
            $queryParams[] = strtoupper($status);
        }

        if ($fromDate) {
            $where[] = 'g.received_at >= ?';
            $queryParams[] = $fromDate;
        }

        if ($toDate) {
            $where[] = 'g.received_at <= ?';
            $queryParams[] = $toDate . ' 23:59:59';
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $grns = Database::query(
            "SELECT g.*, u.name as received_by_name,
                    (SELECT COUNT(*) FROM grn_lines WHERE grn_id = g.grn_id) as line_count
             FROM grn_headers g
             JOIN users u ON g.received_by = u.id
             {$whereClause}
             ORDER BY g.received_at DESC
             LIMIT 100",
            $queryParams
        );

        return $this->success($grns);
    }

    /**
     * POST /v1/inbound/qc/submit
     * Submit QC results for GRN items
     */
    public function submitQc(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'grn_id', 'items']);

        $userId = $this->getInt($body, 'user_id');
        $grnId = $this->getInt($body, 'grn_id');
        $items = $this->getArray($body, 'items');

        $grn = $this->getGrn($grnId);
        
        if (!in_array($grn['status'], ['DRAFT', 'PENDING_QC'])) {
            throw new ConflictException("Cannot submit QC. GRN status is '{$grn['status']}'");
        }

        Database::beginTransaction();

        try {
            foreach ($items as $index => $item) {
                $itemId = $item['item_id'] ?? null;
                $receivedQty = $item['received_qty'] ?? null;
                $qcPassQty = $item['qc_pass_qty'] ?? null;
                $qcFailQty = $item['qc_fail_qty'] ?? null;
                $qcNotes = $item['qc_notes'] ?? null;

                if (!$itemId) {
                    throw new ValidationException("item_id is required (item {$index})");
                }

                // Update GRN line
                Database::execute(
                    "UPDATE grn_lines 
                     SET received_qty = COALESCE(?, received_qty),
                         qc_pass_qty = ?,
                         qc_fail_qty = ?,
                         qc_notes = ?
                     WHERE grn_id = ? AND item_id = ?",
                    [$receivedQty, $qcPassQty, $qcFailQty, $qcNotes, $grnId, $itemId]
                );
            }

            // Update GRN status
            Database::execute(
                "UPDATE grn_headers SET status = 'QC_DONE', updated_at = NOW() WHERE grn_id = ?",
                [$grnId]
            );

            Database::commit();

            return $this->success([
                'grn_id' => $grnId,
                'status' => 'QC_DONE',
                'items_processed' => count($items),
            ], 'QC submitted successfully');

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * POST /v1/inbound/putaway
     * Create lots and putaway inventory from GRN
     */
    public function putaway(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'grn_id', 'lines']);

        $userId = $this->getInt($body, 'user_id');
        $grnId = $this->getInt($body, 'grn_id');
        $lines = $this->getArray($body, 'lines');

        $grn = $this->getGrn($grnId);
        
        if (!in_array($grn['status'], ['QC_DONE', 'DRAFT', 'PENDING_QC'])) {
            throw new ConflictException("Cannot putaway. GRN status is '{$grn['status']}'");
        }

        Database::beginTransaction();

        try {
            $createdLots = [];
            $ledgerEntries = [];

            foreach ($lines as $index => $line) {
                $itemId = $line['item_id'] ?? null;
                $qty = $line['qty'] ?? null;
                $uom = $line['uom'] ?? null;
                $vendorLot = $line['vendor_lot'] ?? null;
                $expiryDate = $line['expiry_date'] ?? null;
                $toLocationId = $line['to_location_id'] ?? null;
                $mfgDate = $line['mfg_date'] ?? null;

                if (!$itemId || !$qty || !$toLocationId) {
                    throw new ValidationException("item_id, qty, and to_location_id are required (line {$index})");
                }

                // Validate item
                $item = $this->inventoryService->getItem($itemId);
                if (!$item) {
                    throw new NotFoundException("Item {$itemId} not found (line {$index})");
                }

                $uom = $uom ?? $item['uom_base'];

                // Validate location rules
                $this->inventoryService->enforceLocationRules($itemId, $toLocationId, $index);

                // Calculate expiry date from shelf life if not provided
                if (!$expiryDate && $item['shelf_life_days']) {
                    $expiryDate = date('Y-m-d', strtotime("+{$item['shelf_life_days']} days"));
                }

                // Create lot with QC status PASS (since QC was done)
                $lot = $this->inventoryService->createLot(
                    $itemId,
                    'PURCHASE',
                    $grnId,
                    $vendorLot,
                    $mfgDate,
                    $expiryDate,
                    'PASS' // QC passed
                );

                // Post PUTAWAY ledger
                $result = $this->inventoryService->postLedgerAndUpdateBalance(
                    'PUTAWAY',
                    'GRN',
                    $grnId,
                    [
                        [
                            'lot_id' => $lot['lot_id'],
                            'item_id' => $itemId,
                            'qty' => $qty,
                            'from_location_id' => null,
                            'to_location_id' => $toLocationId,
                        ]
                    ],
                    $userId,
                    "Putaway from GRN {$grn['grn_number']}"
                );

                // Update GRN line with lot reference and putaway qty
                Database::execute(
                    "UPDATE grn_lines 
                     SET lot_id = ?, putaway_qty = COALESCE(putaway_qty, 0) + ?
                     WHERE grn_id = ? AND item_id = ?",
                    [$lot['lot_id'], $qty, $grnId, $itemId]
                );

                $createdLots[] = [
                    'lot_id' => $lot['lot_id'],
                    'barcode' => $lot['barcode'],
                    'item_id' => $itemId,
                    'item_name' => $item['name'],
                    'qty' => $qty,
                    'uom' => $uom,
                    'to_location_id' => $toLocationId,
                ];

                $ledgerEntries = array_merge($ledgerEntries, $result['ledger_ids']);
            }

            // Update GRN status
            Database::execute(
                "UPDATE grn_headers SET status = 'PUTAWAY_DONE', updated_at = NOW() WHERE grn_id = ?",
                [$grnId]
            );

            Database::commit();

            return $this->success([
                'grn_id' => $grnId,
                'status' => 'PUTAWAY_DONE',
                'lots_created' => count($createdLots),
                'lots' => $createdLots,
                'ledger_entries' => $ledgerEntries,
            ], 'Putaway completed successfully');

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Get GRN by ID or throw exception
     */
    private function getGrn(int $grnId): array
    {
        $grn = Database::queryOne(
            "SELECT * FROM grn_headers WHERE grn_id = ?",
            [$grnId]
        );

        if (!$grn) {
            throw new NotFoundException("GRN {$grnId} not found");
        }

        return $grn;
    }
}

