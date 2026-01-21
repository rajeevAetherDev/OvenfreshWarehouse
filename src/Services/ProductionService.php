<?php
/**
 * OvenFresh MMS - Production Service
 * Handles production orders, dispensing, and batch tracking
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Services;

use OvenFresh\Db\Database;
use OvenFresh\ValidationException;
use OvenFresh\ConflictException;
use OvenFresh\NotFoundException;

class ProductionService
{
    private InventoryService $inventoryService;
    private BarcodeGenerator $barcodeGenerator;

    public function __construct()
    {
        $this->inventoryService = new InventoryService();
        $this->barcodeGenerator = new BarcodeGenerator();
    }

    /**
     * Get production orders with filters
     */
    public function getOrders(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'po.status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['station_id'])) {
            $where[] = 'po.station_id = ?';
            $params[] = $filters['station_id'];
        }

        if (!empty($filters['batch_id'])) {
            $where[] = 'po.batch_id = ?';
            $params[] = $filters['batch_id'];
        }

        $sql = "SELECT po.*, 
                       rv.version_no, r.code as recipe_code, r.name as recipe_name,
                       i.name as output_item_name, i.sku as output_item_sku,
                       s.name as station_name
                FROM production_orders po
                JOIN recipe_versions rv ON po.recipe_version_id = rv.recipe_version_id
                JOIN recipes r ON rv.recipe_id = r.recipe_id
                JOIN items i ON r.output_item_id = i.item_id
                LEFT JOIN stations s ON po.station_id = s.station_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY po.priority DESC, po.planned_start ASC, po.created_at ASC";

        return Database::query($sql, $params);
    }

    /**
     * Get production order by ID
     */
    public function getOrder(int $orderId): ?array
    {
        $sql = "SELECT po.*, 
                       rv.version_no, r.code as recipe_code, r.name as recipe_name, r.recipe_id,
                       i.name as output_item_name, i.sku as output_item_sku, i.item_id as output_item_id,
                       s.name as station_name
                FROM production_orders po
                JOIN recipe_versions rv ON po.recipe_version_id = rv.recipe_version_id
                JOIN recipes r ON rv.recipe_id = r.recipe_id
                JOIN items i ON r.output_item_id = i.item_id
                LEFT JOIN stations s ON po.station_id = s.station_id
                WHERE po.order_id = ?";

        return Database::queryOne($sql, [$orderId]);
    }

    /**
     * Get order by batch_id
     */
    public function getOrderByBatchId(string $batchId): ?array
    {
        $sql = "SELECT po.*, 
                       rv.version_no, r.code as recipe_code, r.name as recipe_name, r.recipe_id,
                       i.name as output_item_name, i.sku as output_item_sku, i.item_id as output_item_id,
                       s.name as station_name
                FROM production_orders po
                JOIN recipe_versions rv ON po.recipe_version_id = rv.recipe_version_id
                JOIN recipes r ON rv.recipe_id = r.recipe_id
                JOIN items i ON r.output_item_id = i.item_id
                LEFT JOIN stations s ON po.station_id = s.station_id
                WHERE po.batch_id = ?";

        return Database::queryOne($sql, [$batchId]);
    }

    /**
     * Get dispense sequence for a production order
     * Returns recipe ingredients in order with current completion status
     */
    public function getDispenseSequence(int $orderId): array
    {
        $order = $this->getOrder($orderId);
        if (!$order) {
            throw new NotFoundException("Production order {$orderId} not found");
        }

        // Get recipe ingredients in sequence order
        $ingredients = Database::query(
            "SELECT ri.*, i.name as ingredient_name, i.sku as ingredient_sku, 
                    i.uom_base, i.lot_policy
             FROM recipe_ingredients ri
             JOIN items i ON ri.ingredient_item_id = i.item_id
             WHERE ri.recipe_version_id = ?
             ORDER BY ri.sequence_no ASC",
            [$order['recipe_version_id']]
        );

        // Get completed steps
        $completedSteps = Database::query(
            "SELECT step_id, SUM(qty_used) as total_used, result
             FROM batch_consumption
             WHERE batch_id = ?
             GROUP BY step_id, result",
            [$order['batch_id']]
        );

        $completedMap = [];
        foreach ($completedSteps as $step) {
            $completedMap[$step['step_id']] = $step;
        }

        // Build sequence with status
        $sequence = [];
        $nextStepId = null;

        foreach ($ingredients as $ing) {
            $stepId = (int) $ing['sequence_no'];
            $completed = isset($completedMap[$stepId]);
            $qtyUsed = $completed ? (float) $completedMap[$stepId]['total_used'] : 0;
            $result = $completed ? $completedMap[$stepId]['result'] : null;

            // Scale target qty by planned qty (assuming recipe is for 1 unit)
            $scaledTarget = (float) $ing['target_qty'] * (float) $order['planned_qty'];
            $scaledMin = (float) $ing['tolerance_min'] * (float) $order['planned_qty'];
            $scaledMax = (float) $ing['tolerance_max'] * (float) $order['planned_qty'];

            $step = [
                'step_id' => $stepId,
                'ingredient_item_id' => (int) $ing['ingredient_item_id'],
                'ingredient_name' => $ing['ingredient_name'],
                'ingredient_sku' => $ing['ingredient_sku'],
                'target_qty' => round($scaledTarget, 4),
                'tolerance_min' => round($scaledMin, 4),
                'tolerance_max' => round($scaledMax, 4),
                'uom' => $ing['uom'],
                'is_critical' => (bool) $ing['is_critical'],
                'instructions' => $ing['instructions'],
                'lot_policy' => $ing['lot_policy'],
                'completed' => $completed,
                'qty_used' => round($qtyUsed, 4),
                'result' => $result,
            ];

            // Identify next step
            if (!$completed && $nextStepId === null) {
                $nextStepId = $stepId;
                $step['is_next'] = true;
            } else {
                $step['is_next'] = false;
            }

            $sequence[] = $step;
        }

        return [
            'order' => $order,
            'batch_id' => $order['batch_id'],
            'total_steps' => count($sequence),
            'completed_steps' => count($completedMap),
            'next_step_id' => $nextStepId,
            'sequence' => $sequence,
        ];
    }

    /**
     * Validate weight against recipe tolerance
     */
    public function validateWeightAgainstTolerance(
        int $recipeVersionId,
        int $sequenceNo,
        float $weight,
        float $plannedQty = 1.0
    ): array {
        $ingredient = Database::queryOne(
            "SELECT * FROM recipe_ingredients WHERE recipe_version_id = ? AND sequence_no = ?",
            [$recipeVersionId, $sequenceNo]
        );

        if (!$ingredient) {
            throw new NotFoundException("Recipe ingredient not found for step {$sequenceNo}");
        }

        // Scale tolerances by planned qty
        $scaledMin = (float) $ingredient['tolerance_min'] * $plannedQty;
        $scaledMax = (float) $ingredient['tolerance_max'] * $plannedQty;
        $scaledTarget = (float) $ingredient['target_qty'] * $plannedQty;

        $result = 'PASS';
        
        if ($weight < $scaledMin || $weight > $scaledMax) {
            $result = (bool) $ingredient['is_critical'] ? 'FAIL' : 'PASS';
        }

        $variance = $scaledTarget > 0 ? (($weight - $scaledTarget) / $scaledTarget) * 100 : 0;

        return [
            'result' => $result,
            'is_critical' => (bool) $ingredient['is_critical'],
            'expected' => [
                'target' => round($scaledTarget, 4),
                'min' => round($scaledMin, 4),
                'max' => round($scaledMax, 4),
            ],
            'actual' => round($weight, 4),
            'variance_percent' => round($variance, 2),
            'within_tolerance' => ($weight >= $scaledMin && $weight <= $scaledMax),
        ];
    }

    /**
     * Start dispensing session for a batch
     */
    public function startDispense(string $batchId, int $userId, int $stationId, int $scaleId): array
    {
        $order = $this->getOrderByBatchId($batchId);
        
        if (!$order) {
            throw new NotFoundException("Production order with batch_id '{$batchId}' not found");
        }

        if (!in_array($order['status'], ['READY', 'IN_PROGRESS'])) {
            throw new ConflictException("Cannot start dispensing. Order status is '{$order['status']}'");
        }

        // Update order status and station
        Database::execute(
            "UPDATE production_orders 
             SET status = 'IN_PROGRESS', station_id = ?, started_by = ?, actual_start = NOW(), updated_at = NOW()
             WHERE batch_id = ?",
            [$stationId, $userId, $batchId]
        );

        return $this->getDispenseSequence($order['order_id']);
    }

    /**
     * Scan ingredient barcode during dispensing
     */
    public function scanIngredient(string $batchId, int $stepId, string $barcode, int $userId): array
    {
        $order = $this->getOrderByBatchId($batchId);
        
        if (!$order) {
            throw new NotFoundException("Production order with batch_id '{$batchId}' not found");
        }

        if ($order['status'] !== 'IN_PROGRESS') {
            throw new ConflictException("Order is not in progress");
        }

        // Get lot from barcode
        $lot = $this->inventoryService->getLotByBarcode($barcode);
        
        if (!$lot) {
            throw new NotFoundException("Lot with barcode '{$barcode}' not found");
        }

        // Get the expected ingredient for this step
        $ingredient = Database::queryOne(
            "SELECT ri.*, i.name as ingredient_name, i.sku
             FROM recipe_ingredients ri
             JOIN items i ON ri.ingredient_item_id = i.item_id
             WHERE ri.recipe_version_id = ? AND ri.sequence_no = ?",
            [$order['recipe_version_id'], $stepId]
        );

        if (!$ingredient) {
            throw new NotFoundException("Step {$stepId} not found in recipe");
        }

        // Verify scanned lot matches expected ingredient
        if ($lot['item_id'] != $ingredient['ingredient_item_id']) {
            $item = $this->inventoryService->getItem($lot['item_id']);
            throw new ValidationException(
                "Scanned lot is '{$item['name']}' but expected '{$ingredient['ingredient_name']}'"
            );
        }

        // Verify QC status
        $this->inventoryService->enforceQcAndExpiry($lot, 'CONSUME');

        // Get available quantity
        $balances = $this->inventoryService->getLotBalance($lot['lot_id']);
        $totalAvailable = array_sum(array_column($balances, 'qty_on_hand'));

        return [
            'lot_id' => (int) $lot['lot_id'],
            'barcode' => $lot['barcode'],
            'item_id' => (int) $lot['item_id'],
            'item_name' => $ingredient['ingredient_name'],
            'vendor_lot' => $lot['vendor_lot'],
            'expiry_date' => $lot['expiry_date'],
            'qc_status' => $lot['qc_status'],
            'available_qty' => round($totalAvailable, 4),
            'locations' => $balances,
            'expected_ingredient' => [
                'item_id' => (int) $ingredient['ingredient_item_id'],
                'name' => $ingredient['ingredient_name'],
                'target_qty' => round((float) $ingredient['target_qty'] * (float) $order['planned_qty'], 4),
                'uom' => $ingredient['uom'],
            ],
            'match' => true,
        ];
    }

    /**
     * Record weight and consume lot for batch
     */
    public function recordWeight(
        string $batchId,
        int $stepId,
        int $lotId,
        int $scaleId,
        float $weight,
        string $uom,
        string $capturedAt,
        int $userId,
        ?int $locationId = null,
        ?string $rawPayload = null,
        bool $overrideResult = false,
        ?string $overrideReason = null
    ): array {
        $order = $this->getOrderByBatchId($batchId);
        
        if (!$order) {
            throw new NotFoundException("Production order with batch_id '{$batchId}' not found");
        }

        if ($order['status'] !== 'IN_PROGRESS') {
            throw new ConflictException("Order is not in progress");
        }

        $lot = $this->inventoryService->getLot($lotId);
        if (!$lot) {
            throw new NotFoundException("Lot {$lotId} not found");
        }

        // Get ingredient for this step
        $ingredient = Database::queryOne(
            "SELECT * FROM recipe_ingredients WHERE recipe_version_id = ? AND sequence_no = ?",
            [$order['recipe_version_id'], $stepId]
        );

        if (!$ingredient) {
            throw new NotFoundException("Step {$stepId} not found in recipe");
        }

        // Validate weight against tolerance
        $validation = $this->validateWeightAgainstTolerance(
            $order['recipe_version_id'],
            $stepId,
            $weight,
            (float) $order['planned_qty']
        );

        // Determine result
        $result = $validation['result'];
        if ($overrideResult && $result === 'FAIL') {
            $result = 'OVERRIDE';
        }

        // If location not provided, try to find where the lot is
        if (!$locationId) {
            $balances = $this->inventoryService->getLotBalance($lotId);
            if (!empty($balances)) {
                // Use first location with sufficient quantity
                foreach ($balances as $balance) {
                    if ((float) $balance['qty_on_hand'] >= $weight) {
                        $locationId = (int) $balance['location_id'];
                        break;
                    }
                }
            }
        }

        if (!$locationId) {
            throw new ValidationException("Could not determine source location for lot");
        }

        Database::beginTransaction();

        try {
            // Record scale reading
            Database::execute(
                "INSERT INTO scale_readings (batch_id, step_id, scale_id, lot_id, weight, uom, captured_at, raw_payload)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$batchId, $stepId, $scaleId, $lotId, $weight, $uom, $capturedAt, $rawPayload]
            );

            // Record batch consumption
            Database::execute(
                "INSERT INTO batch_consumption 
                 (batch_id, step_id, ingredient_item_id, lot_id, location_id, qty_used, uom, result, 
                  override_by, override_reason, captured_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $batchId, $stepId, $ingredient['ingredient_item_id'], $lotId, $locationId,
                    $weight, $uom, $result,
                    $overrideResult ? $userId : null,
                    $overrideReason,
                    $capturedAt
                ]
            );

            // Post CONSUME ledger entry (if passed or overridden)
            if ($result !== 'FAIL') {
                $this->inventoryService->postLedgerAndUpdateBalance(
                    'CONSUME',
                    'PRODUCTION_ORDER',
                    $order['order_id'],
                    [
                        [
                            'lot_id' => $lotId,
                            'item_id' => $lot['item_id'],
                            'qty' => $weight,
                            'from_location_id' => $locationId,
                            'to_location_id' => null,
                        ]
                    ],
                    $userId,
                    "Consumed for batch {$batchId}, step {$stepId}"
                );
            }

            Database::commit();

            // Get next step
            $sequence = $this->getDispenseSequence($order['order_id']);

            return [
                'result' => $result,
                'expected' => $validation['expected'],
                'actual' => $validation['actual'],
                'variance_percent' => $validation['variance_percent'],
                'within_tolerance' => $validation['within_tolerance'],
                'is_critical' => $validation['is_critical'],
                'consumed' => $result !== 'FAIL',
                'next_step_id' => $sequence['next_step_id'],
                'completed_steps' => $sequence['completed_steps'],
                'total_steps' => $sequence['total_steps'],
            ];

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Consume lot for batch (simplified version for batch consumption)
     */
    public function consumeLotForBatch(
        string $batchId,
        int $lotId,
        float $qtyUsed,
        int $locationId,
        int $userId
    ): array {
        $order = $this->getOrderByBatchId($batchId);
        
        if (!$order) {
            throw new NotFoundException("Production order with batch_id '{$batchId}' not found");
        }

        $lot = $this->inventoryService->getLot($lotId);
        if (!$lot) {
            throw new NotFoundException("Lot {$lotId} not found");
        }

        return $this->inventoryService->postLedgerAndUpdateBalance(
            'CONSUME',
            'PRODUCTION_ORDER',
            $order['order_id'],
            [
                [
                    'lot_id' => $lotId,
                    'item_id' => $lot['item_id'],
                    'qty' => $qtyUsed,
                    'from_location_id' => $locationId,
                    'to_location_id' => null,
                ]
            ],
            $userId,
            "Consumed for batch {$batchId}"
        );
    }

    /**
     * Complete production order and create output lots
     */
    public function completeOrder(
        string $batchId,
        array $outputs,
        int $userId,
        ?float $yieldWeight = null,
        ?string $yieldUom = null,
        ?string $remarks = null
    ): array {
        $order = $this->getOrderByBatchId($batchId);
        
        if (!$order) {
            throw new NotFoundException("Production order with batch_id '{$batchId}' not found");
        }

        if ($order['status'] !== 'IN_PROGRESS') {
            throw new ConflictException("Order must be IN_PROGRESS to complete. Current status: '{$order['status']}'");
        }

        if (empty($outputs)) {
            throw new ValidationException("At least one output item is required");
        }

        Database::beginTransaction();

        try {
            $producedLots = [];
            $totalQtyProduced = 0;

            foreach ($outputs as $output) {
                $itemId = $output['item_id'] ?? $order['output_item_id'];
                $qty = (float) $output['qty'];
                $uom = $output['uom'] ?? $order['uom'];
                $toLocationId = $output['to_location_id'];

                // Validate location
                $this->inventoryService->enforceLocationRules($itemId, $toLocationId);

                // Create produced lot
                $lot = $this->inventoryService->createLot(
                    $itemId,
                    'PRODUCTION',
                    $order['order_id'],
                    null,
                    date('Y-m-d'),
                    null,
                    'PENDING'
                );

                // Post PRODUCE ledger
                $this->inventoryService->postLedgerAndUpdateBalance(
                    'PRODUCE',
                    'PRODUCTION_ORDER',
                    $order['order_id'],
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
                    "Produced from batch {$batchId}"
                );

                // Record batch output
                Database::execute(
                    "INSERT INTO batch_outputs 
                     (batch_id, output_item_id, produced_lot_id, qty_produced, uom, to_location_id, yield_weight, yield_uom)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [$batchId, $itemId, $lot['lot_id'], $qty, $uom, $toLocationId, $yieldWeight, $yieldUom]
                );

                $producedLots[] = [
                    'lot_id' => $lot['lot_id'],
                    'barcode' => $lot['barcode'],
                    'item_id' => $itemId,
                    'qty_produced' => $qty,
                    'uom' => $uom,
                    'to_location_id' => $toLocationId,
                ];

                $totalQtyProduced += $qty;
            }

            // Update production order status
            Database::execute(
                "UPDATE production_orders 
                 SET status = 'COMPLETED', 
                     actual_qty = ?,
                     completed_by = ?, 
                     actual_end = NOW(), 
                     remarks = CONCAT(IFNULL(remarks, ''), ?),
                     updated_at = NOW()
                 WHERE batch_id = ?",
                [
                    $totalQtyProduced,
                    $userId,
                    $remarks ? "\n" . $remarks : '',
                    $batchId
                ]
            );

            Database::commit();

            return [
                'success' => true,
                'batch_id' => $batchId,
                'order_id' => $order['order_id'],
                'status' => 'COMPLETED',
                'total_qty_produced' => round($totalQtyProduced, 4),
                'yield_weight' => $yieldWeight,
                'yield_uom' => $yieldUom,
                'produced_lots' => $producedLots,
            ];

        } catch (\Exception $e) {
            Database::rollback();
            throw $e;
        }
    }

    /**
     * Create a new production order
     */
    public function createOrder(
        int $recipeVersionId,
        float $plannedQty,
        string $uom,
        ?int $stationId = null,
        ?string $plannedStart = null,
        int $priority = 5
    ): array {
        $batchId = $this->barcodeGenerator->generateBatchId();

        Database::execute(
            "INSERT INTO production_orders 
             (batch_id, recipe_version_id, planned_qty, uom, status, priority, station_id, planned_start)
             VALUES (?, ?, ?, ?, 'READY', ?, ?, ?)",
            [$batchId, $recipeVersionId, $plannedQty, $uom, $priority, $stationId, $plannedStart]
        );

        $orderId = (int) Database::lastInsertId();

        return [
            'order_id' => $orderId,
            'batch_id' => $batchId,
            'status' => 'READY',
        ];
    }
}

