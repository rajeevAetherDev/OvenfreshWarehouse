<?php
/**
 * OvenFresh MMS - Production Controller
 * Handles production orders, dispensing, and batch completion
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Controllers;

use OvenFresh\Db\Database;
use OvenFresh\ValidationException;
use OvenFresh\NotFoundException;
use OvenFresh\Services\ProductionService;

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Db/Database.php';
require_once __DIR__ . '/../Services/ProductionService.php';

class ProductionController extends BaseController
{
    private ProductionService $productionService;

    public function __construct()
    {
        $this->productionService = new ProductionService();
    }

    /**
     * GET /v1/production/orders
     * List production orders
     */
    public function orders(array $params, array $body): array
    {
        $filters = [
            'status' => $_GET['status'] ?? null,
            'station_id' => $_GET['station_id'] ?? null,
            'batch_id' => $_GET['batch_id'] ?? null,
        ];

        $orders = $this->productionService->getOrders($filters);

        return $this->success($orders);
    }

    /**
     * GET /v1/production/orders/{order_id}
     * Get production order details
     */
    public function orderDetails(array $params, array $body): array
    {
        $orderId = (int) $params['order_id'];

        $order = $this->productionService->getOrder($orderId);
        
        if (!$order) {
            throw new NotFoundException("Production order {$orderId} not found");
        }

        // Get consumption history
        $consumption = Database::query(
            "SELECT bc.*, i.name as ingredient_name, lo.barcode
             FROM batch_consumption bc
             JOIN items i ON bc.ingredient_item_id = i.item_id
             JOIN lots lo ON bc.lot_id = lo.lot_id
             WHERE bc.batch_id = ?
             ORDER BY bc.step_id, bc.captured_at",
            [$order['batch_id']]
        );

        // Get outputs
        $outputs = Database::query(
            "SELECT bo.*, i.name as output_name, lo.barcode as produced_barcode
             FROM batch_outputs bo
             JOIN items i ON bo.output_item_id = i.item_id
             JOIN lots lo ON bo.produced_lot_id = lo.lot_id
             WHERE bo.batch_id = ?",
            [$order['batch_id']]
        );

        $order['consumption'] = $consumption;
        $order['outputs'] = $outputs;

        return $this->success($order);
    }

    /**
     * GET /v1/production/orders/{order_id}/dispense-sequence
     * Get dispense sequence for a production order
     */
    public function dispenseSequence(array $params, array $body): array
    {
        $orderId = (int) $params['order_id'];

        $sequence = $this->productionService->getDispenseSequence($orderId);

        return $this->success($sequence);
    }

    /**
     * POST /v1/production/orders
     * Create a new production order
     */
    public function createOrder(array $params, array $body): array
    {
        $this->validateRequired($body, ['recipe_version_id', 'planned_qty', 'uom']);

        $recipeVersionId = $this->getInt($body, 'recipe_version_id');
        $plannedQty = $this->getFloat($body, 'planned_qty');
        $uom = $this->getString($body, 'uom');
        $stationId = $this->getInt($body, 'station_id');
        $plannedStart = $this->getString($body, 'planned_start');
        $priority = $this->getInt($body, 'priority', 5);

        $result = $this->productionService->createOrder(
            $recipeVersionId,
            $plannedQty,
            $uom,
            $stationId,
            $plannedStart,
            $priority
        );

        return $this->success($result, 'Production order created successfully');
    }

    /**
     * POST /v1/production/dispense/start
     * Start dispensing session for a batch
     */
    public function dispenseStart(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'batch_id', 'station_id', 'scale_id']);

        $userId = $this->getInt($body, 'user_id');
        $batchId = $this->getString($body, 'batch_id');
        $stationId = $this->getInt($body, 'station_id');
        $scaleId = $this->getInt($body, 'scale_id');

        $result = $this->productionService->startDispense($batchId, $userId, $stationId, $scaleId);

        return $this->success($result, 'Dispensing session started');
    }

    /**
     * POST /v1/production/dispense/scan-ingredient
     * Scan ingredient barcode during dispensing
     */
    public function dispenseScanIngredient(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'batch_id', 'step_id', 'barcode']);

        $userId = $this->getInt($body, 'user_id');
        $batchId = $this->getString($body, 'batch_id');
        $stepId = $this->getInt($body, 'step_id');
        $barcode = $this->getString($body, 'barcode');

        $result = $this->productionService->scanIngredient($batchId, $stepId, $barcode, $userId);

        return $this->success($result);
    }

    /**
     * POST /v1/production/dispense/record-weight
     * Record weight from scale and consume ingredient
     */
    public function dispenseRecordWeight(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'batch_id', 'step_id', 'lot_id', 'scale_id', 'weight', 'uom', 'captured_at']);

        $userId = $this->getInt($body, 'user_id');
        $batchId = $this->getString($body, 'batch_id');
        $stepId = $this->getInt($body, 'step_id');
        $lotId = $this->getInt($body, 'lot_id');
        $scaleId = $this->getInt($body, 'scale_id');
        $weight = $this->getFloat($body, 'weight');
        $uom = $this->getString($body, 'uom');
        $capturedAt = $this->getString($body, 'captured_at');
        $locationId = $this->getInt($body, 'location_id');
        $rawPayload = $this->getString($body, 'raw_payload');
        $overrideResult = $this->getBool($body, 'override_result', false);
        $overrideReason = $this->getString($body, 'override_reason');

        // Validate override permissions if needed
        if ($overrideResult && !$this->hasRole('supervisor')) {
            throw new \OvenFresh\AuthorizationException('Only supervisors can override failed weight readings');
        }

        $result = $this->productionService->recordWeight(
            $batchId,
            $stepId,
            $lotId,
            $scaleId,
            $weight,
            $uom,
            $capturedAt,
            $userId,
            $locationId,
            $rawPayload,
            $overrideResult,
            $overrideReason
        );

        return $this->success($result);
    }

    /**
     * POST /v1/production/complete
     * Complete production order and create output lots
     */
    public function complete(array $params, array $body): array
    {
        $this->validateRequired($body, ['user_id', 'batch_id', 'output']);

        $userId = $this->getInt($body, 'user_id');
        $batchId = $this->getString($body, 'batch_id');
        $outputs = $this->getArray($body, 'output');
        $yieldWeight = $this->getFloat($body, 'yield_weight');
        $yieldUom = $this->getString($body, 'yield_uom');
        $remarks = $this->getString($body, 'remarks');

        if (empty($outputs)) {
            throw new ValidationException('At least one output item is required');
        }

        $result = $this->productionService->completeOrder(
            $batchId,
            $outputs,
            $userId,
            $yieldWeight,
            $yieldUom,
            $remarks
        );

        return $this->success($result, 'Production order completed successfully');
    }

    /**
     * GET /v1/production/scale-readings
     * Get scale readings for a batch
     */
    public function scaleReadings(array $params, array $body): array
    {
        $batchId = $_GET['batch_id'] ?? null;
        $scaleId = $_GET['scale_id'] ?? null;

        if (!$batchId && !$scaleId) {
            throw new ValidationException('Either batch_id or scale_id is required');
        }

        $where = [];
        $queryParams = [];

        if ($batchId) {
            $where[] = 'sr.batch_id = ?';
            $queryParams[] = $batchId;
        }

        if ($scaleId) {
            $where[] = 'sr.scale_id = ?';
            $queryParams[] = (int) $scaleId;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);

        $readings = Database::query(
            "SELECT sr.*, sc.name as scale_name, lo.barcode
             FROM scale_readings sr
             JOIN scales sc ON sr.scale_id = sc.scale_id
             LEFT JOIN lots lo ON sr.lot_id = lo.lot_id
             {$whereClause}
             ORDER BY sr.captured_at DESC",
            $queryParams
        );

        return $this->success($readings);
    }

    /**
     * GET /v1/production/batch/{batch_id}/consumption
     * Get consumption details for a batch
     */
    public function batchConsumption(array $params, array $body): array
    {
        $batchId = $params['batch_id'];

        $consumption = Database::query(
            "SELECT bc.*, 
                    i.name as ingredient_name, i.sku,
                    lo.barcode, lo.vendor_lot, lo.expiry_date,
                    l.name as location_name
             FROM batch_consumption bc
             JOIN items i ON bc.ingredient_item_id = i.item_id
             JOIN lots lo ON bc.lot_id = lo.lot_id
             LEFT JOIN locations l ON bc.location_id = l.location_id
             WHERE bc.batch_id = ?
             ORDER BY bc.step_id, bc.captured_at",
            [$batchId]
        );

        return $this->success([
            'batch_id' => $batchId,
            'consumption' => $consumption,
        ]);
    }

    /**
     * GET /v1/production/batch/{batch_id}/outputs
     * Get outputs for a batch
     */
    public function batchOutputs(array $params, array $body): array
    {
        $batchId = $params['batch_id'];

        $outputs = Database::query(
            "SELECT bo.*, 
                    i.name as output_name, i.sku,
                    lo.barcode as produced_barcode, lo.qc_status,
                    l.name as location_name
             FROM batch_outputs bo
             JOIN items i ON bo.output_item_id = i.item_id
             JOIN lots lo ON bo.produced_lot_id = lo.lot_id
             JOIN locations l ON bo.to_location_id = l.location_id
             WHERE bo.batch_id = ?",
            [$batchId]
        );

        return $this->success([
            'batch_id' => $batchId,
            'outputs' => $outputs,
        ]);
    }
}

