<?php
/**
 * OvenFresh MMS - Picking Controller
 * Handles picking assignments and confirmations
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

class PickingController extends BaseController
{
    private InventoryService $inventoryService;
    private BarcodeGenerator $barcodeGenerator;

    public function __construct()
    {
        $this->inventoryService = new InventoryService();
        $this->barcodeGenerator = new BarcodeGenerator();
    }

    /**
     * GET /v1/picking/assignments
     * List picking assignments
     */
    public function assignments(array $params, array $body): array
    {
        $userId = $_GET['user_id'] ?? null;
        $status = $_GET['status'] ?? null;
        $referenceType = $_GET['reference_type'] ?? null;

        $where = [];
        $queryParams = [];

        if ($userId) {
            $where[] = 'pa.assigned_to = ?';
            $queryParams[] = (int) $userId;
        }

        if ($status) {
            $where[] = 'pa.status = ?';
            $queryParams[] = strtoupper($status);
        }

        if ($referenceType) {
            $where[] = 'pa.reference_type = ?';
            $queryParams[] = $referenceType;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $assignments = Database::query(
            "SELECT pa.*, u.name as assigned_to_name,
                    (SELECT COUNT(*) FROM picking_lines WHERE assignment_id = pa.assignment_id) as total_lines,
                    (SELECT COUNT(*) FROM picking_lines WHERE assignment_id = pa.assignment_id AND status = 'COMPLETED') as completed_lines
             FROM picking_assignments pa
             LEFT JOIN users u ON pa.assigned_to = u.id
             {$whereClause}
             ORDER BY pa.priority DESC, pa.due_at ASC, pa.created_at ASC",
            $queryParams
        );

        return $this->success($assignments);
    }

    /**
     * GET /v1/picking/assignments/{assignment_id}
     * Get picking assignment details with lines
     */
    public function assignmentDetails(array $params, array $body): array
    {
        $assignmentId = (int) $params['assignment_id'];

        $assignment = Database::queryOne(
            "SELECT pa.*, u.name as assigned_to_name
             FROM picking_assignments pa
             LEFT JOIN users u ON pa.assigned_to = u.id
             WHERE pa.assignment_id = ?",
            [$assignmentId]
        );

        if (!$assignment) {
            throw new NotFoundException("Picking assignment {$assignmentId} not found");
        }

        $lines = Database::query(
            "SELECT pl.*, 
                    i.name as item_name, i.sku, i.uom_base,
                    lo.barcode as suggested_lot_barcode, lo.expiry_date as suggested_lot_expiry,
                    plo.barcode as picked_lot_barcode,
                    fl.name as from_location_name, fl.code as from_location_code,
                    tl.name as to_location_name, tl.code as to_location_code
             FROM picking_lines pl
             JOIN items i ON pl.item_id = i.item_id
             LEFT JOIN lots lo ON pl.lot_id = lo.lot_id
             LEFT JOIN lots plo ON pl.picked_lot_id = plo.lot_id
             JOIN locations fl ON pl.from_location_id = fl.location_id
             JOIN locations tl ON pl.to_location_id = tl.location_id
             WHERE pl.assignment_id = ?
             ORDER BY pl.line_id",
            [$assignmentId]
        );

        $assignment['lines'] = $lines;

        return $this->success($assignment);
    }

    /**
     * POST /v1/picking/assignments
     * Create a new picking assignment
     */
    public function createAssignment(array $params, array $body): array
    {
        $this->validateRequired($body, ['lines']);

        $referenceType = $this->getString($body, 'reference_type');
        $referenceId = $this->getInt($body, 'reference_id');
        $assignedTo = $this->getInt($body, 'assigned_to');
        $priority = $this->getInt($body, 'priority', 5);
        $dueAt = $this->getString($body, 'due_at');
        $remarks = $this->getString($body, 'remarks');
        $lines = $this->getArray($body, 'lines');

        if (empty($lines)) {
            throw new ValidationException('At least one line is required');
        }

        Database::beginTransaction();

        try {
            // Generate assignment number
            $assignmentNo = $this->barcodeGenerator->generatePickingNumber();

            Database::execute(
                "INSERT INTO picking_assignments 
                 (assignment_no, reference_type, reference_id, assigned_to, priority, status, due_at, remarks)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $assignmentNo,
                    $referenceType,
                    $referenceId,
                    $assignedTo,
                    $priority,
                    $assignedTo ? 'ASSIGNED' : 'PENDING',
                    $dueAt,
                    $remarks
                ]
            );

            $assignmentId = (int) Database::lastInsertId();
            $createdLines = [];

            foreach ($lines as $index => $line) {
                $itemId = $line['item_id'] ?? null;
                $lotId = $line['lot_id'] ?? null;
                $fromLocationId = $line['from_location_id'] ?? null;
                $toLocationId = $line['to_location_id'] ?? null;
                $requestedQty = $line['requested_qty'] ?? null;
                $uom = $line['uom'] ?? null;

                if (!$itemId || !$fromLocationId || !$toLocationId || !$requestedQty) {
                    throw new ValidationException(
                        "item_id, from_location_id, to_location_id, and requested_qty are required (line {$index})"
                    );
                }

                // Validate item
                $item = $this->inventoryService->getItem($itemId);
                if (!$item) {
                    throw new NotFoundException("Item {$itemId} not found (line {$index})");
                }

                $uom = $uom ?? $item['uom_base'];

                // If no specific lot, suggest best lot (FEFO)
                if (!$lotId) {
                    $suggestedLot = $this->suggestLot($itemId, $fromLocationId, $requestedQty);
                    $lotId = $suggestedLot ? $suggestedLot['lot_id'] : null;
                }

                // Reserve quantity if lot specified
                if ($lotId) {
                    $reserved = $this->inventoryService->reserveQty($lotId, $fromLocationId, $requestedQty);
                    if (!$reserved) {
                        throw new ConflictException(
                            "Insufficient quantity to reserve for item '{$item['name']}' (line {$index})"
                        );
                    }
                }

                Database::execute(
                    "INSERT INTO picking_lines 
                     (assignment_id, item_id, lot_id, from_location_id, to_location_id, requested_qty, uom, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'PENDING')",
                    [$assignmentId, $itemId, $lotId, $fromLocationId, $toLocationId, $requestedQty, $uom]
                );

                $createdLines[] = [
                    'line_id' => (int) Database::lastInsertId(),
                    'item_id' => $itemId,
                    'lot_id' => $lotId,
                ];
            }

            Database::commit();

            return $this->success([
                'assignment_id' => $assignmentId,
                'assignment_no' => $assignmentNo,
                'status' => $assignedTo ? 'ASSIGNED' : 'PENDING',
                'lines_created' => count($createdLines),
                'lines' => $createdLines,
            ], 'Picking assignment created successfully');

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * POST /v1/picking/confirm
     * Confirm picking (create PICK movement)
     */
    public function confirm(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'assignment_id', 'lines']);

        $userId = $this->getInt($body, 'user_id');
        $assignmentId = $this->getInt($body, 'assignment_id');
        $lines = $this->getArray($body, 'lines');

        // Get assignment
        $assignment = Database::queryOne(
            "SELECT * FROM picking_assignments WHERE assignment_id = ?",
            [$assignmentId]
        );

        if (!$assignment) {
            throw new NotFoundException("Picking assignment {$assignmentId} not found");
        }

        if (!in_array($assignment['status'], ['PENDING', 'ASSIGNED', 'IN_PROGRESS'])) {
            throw new ConflictException("Cannot confirm. Assignment status is '{$assignment['status']}'");
        }

        Database::beginTransaction();

        try {
            $ledgerIds = [];
            $confirmedLines = [];

            foreach ($lines as $index => $line) {
                $lotId = $line['lot_id'] ?? null;
                $barcode = $line['barcode'] ?? null;
                $qty = isset($line['qty']) ? (float) $line['qty'] : null;
                $fromLocationId = $line['from_location_id'] ?? null;
                $toLocationId = $line['to_location_id'] ?? null;
                $lineId = $line['line_id'] ?? null;

                // Resolve lot from barcode if needed
                if (!$lotId && $barcode) {
                    $lot = $this->inventoryService->getLotByBarcode($barcode);
                    if (!$lot) {
                        throw new NotFoundException("Lot with barcode '{$barcode}' not found (line {$index})");
                    }
                    $lotId = (int) $lot['lot_id'];
                }

                if (!$lotId || !$qty || !$fromLocationId || !$toLocationId) {
                    throw new ValidationException(
                        "lot_id (or barcode), qty, from_location_id, and to_location_id are required (line {$index})"
                    );
                }

                // Get lot and item info
                $lot = $this->inventoryService->getLot($lotId);
                if (!$lot) {
                    throw new NotFoundException("Lot {$lotId} not found (line {$index})");
                }

                // Validate QC status
                $this->inventoryService->enforceQcAndExpiry($lot, 'PICK');

                // Release any reservation first
                $this->inventoryService->releaseReservedQty($lotId, $fromLocationId, $qty);

                // Post PICK movement
                $result = $this->inventoryService->postLedgerAndUpdateBalance(
                    'PICK',
                    'PICKING_ASSIGNMENT',
                    $assignmentId,
                    [
                        [
                            'lot_id' => $lotId,
                            'item_id' => $lot['item_id'],
                            'qty' => $qty,
                            'from_location_id' => $fromLocationId,
                            'to_location_id' => $toLocationId,
                        ]
                    ],
                    $userId,
                    "Picking for assignment {$assignment['assignment_no']}"
                );

                $ledgerIds = array_merge($ledgerIds, $result['ledger_ids']);

                // Update picking line if line_id provided
                if ($lineId) {
                    Database::execute(
                        "UPDATE picking_lines 
                         SET picked_qty = COALESCE(picked_qty, 0) + ?,
                             picked_lot_id = ?,
                             picked_at = NOW(),
                             status = CASE 
                                 WHEN COALESCE(picked_qty, 0) + ? >= requested_qty THEN 'COMPLETED'
                                 ELSE 'PARTIAL'
                             END
                         WHERE line_id = ?",
                        [$qty, $lotId, $qty, $lineId]
                    );
                }

                $confirmedLines[] = [
                    'lot_id' => $lotId,
                    'qty' => $qty,
                    'from_location_id' => $fromLocationId,
                    'to_location_id' => $toLocationId,
                ];
            }

            // Update assignment status
            $completedCount = Database::queryScalar(
                "SELECT COUNT(*) FROM picking_lines WHERE assignment_id = ? AND status = 'COMPLETED'",
                [$assignmentId]
            );
            $totalCount = Database::queryScalar(
                "SELECT COUNT(*) FROM picking_lines WHERE assignment_id = ?",
                [$assignmentId]
            );

            $newStatus = 'IN_PROGRESS';
            if ($completedCount >= $totalCount) {
                $newStatus = 'COMPLETED';
            }

            Database::execute(
                "UPDATE picking_assignments 
                 SET status = ?, 
                     started_at = COALESCE(started_at, NOW()),
                     completed_at = CASE WHEN ? = 'COMPLETED' THEN NOW() ELSE completed_at END,
                     updated_at = NOW()
                 WHERE assignment_id = ?",
                [$newStatus, $newStatus, $assignmentId]
            );

            Database::commit();

            return $this->success([
                'assignment_id' => $assignmentId,
                'assignment_no' => $assignment['assignment_no'],
                'status' => $newStatus,
                'lines_confirmed' => count($confirmedLines),
                'ledger_ids' => $ledgerIds,
            ], 'Picking confirmed successfully');

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Suggest best lot for picking (FEFO - First Expiry First Out)
     */
    private function suggestLot(int $itemId, int $locationId, float $requiredQty): ?array
    {
        // Get available lots sorted by expiry (FEFO)
        $lot = Database::queryOne(
            "SELECT ib.lot_id, ib.qty_on_hand, ib.qty_reserved, lo.barcode, lo.expiry_date
             FROM inventory_balance ib
             JOIN lots lo ON ib.lot_id = lo.lot_id
             WHERE lo.item_id = ? 
               AND ib.location_id = ?
               AND lo.qc_status = 'PASS'
               AND lo.status = 'ACTIVE'
               AND (ib.qty_on_hand - ib.qty_reserved) >= ?
             ORDER BY lo.expiry_date ASC, ib.lot_id ASC
             LIMIT 1",
            [$itemId, $locationId, $requiredQty]
        );

        return $lot ?: null;
    }
}

