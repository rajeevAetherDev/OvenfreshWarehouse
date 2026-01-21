package com.ovenfresh.mms.data.model

import com.google.gson.annotations.SerializedName

/**
 * API Response Wrappers
 */
data class ApiResponse<T>(
    val success: Boolean,
    val data: T? = null,
    val message: String? = null,
    val error: ApiError? = null
)

data class ApiError(
    val code: String,
    val message: String
)

/**
 * Auth Models
 */
data class LoginRequest(
    val username: String,
    val password: String
)

data class LoginResponse(
    val success: Boolean,
    val token: String,
    @SerializedName("expires_in") val expiresIn: Int,
    @SerializedName("expires_at") val expiresAt: String,
    val user: User
)

data class User(
    val id: Int,
    val username: String,
    val name: String,
    val email: String?,
    val role: String
) {
    val isAdmin: Boolean get() = role == "admin"
    val isSupervisor: Boolean get() = role == "supervisor" || isAdmin
    val isOperator: Boolean get() = role == "operator" || isSupervisor
}

/**
 * Item Models
 */
data class Item(
    @SerializedName("item_id") val itemId: Int,
    val sku: String,
    val name: String,
    val description: String?,
    @SerializedName("item_type") val itemType: String,
    @SerializedName("uom_base") val uomBase: String,
    @SerializedName("lot_policy") val lotPolicy: String,
    @SerializedName("category_id") val categoryId: Int?,
    @SerializedName("category_name") val categoryName: String?,
    @SerializedName("shelf_life_days") val shelfLifeDays: Int?,
    @SerializedName("is_active") val isActive: Boolean = true
)

/**
 * Location Models
 */
data class Location(
    @SerializedName("location_id") val locationId: Int,
    val code: String,
    val name: String,
    @SerializedName("location_type") val locationType: String,
    @SerializedName("parent_id") val parentId: Int?,
    val path: String?,
    @SerializedName("is_active") val isActive: Boolean = true,
    val children: List<Location>? = null
)

data class LocationTree(
    val tree: List<Location>,
    val flat: List<Location>
)

/**
 * Lot Models
 */
data class Lot(
    @SerializedName("lot_id") val lotId: Int,
    val barcode: String,
    @SerializedName("item_id") val itemId: Int,
    @SerializedName("vendor_lot") val vendorLot: String?,
    @SerializedName("mfg_date") val mfgDate: String?,
    @SerializedName("expiry_date") val expiryDate: String?,
    @SerializedName("qc_status") val qcStatus: String,
    val status: String,
    @SerializedName("source_type") val sourceType: String,
    @SerializedName("created_at") val createdAt: String
)

/**
 * Scan Response
 */
data class ScanResponse(
    val lot: Lot,
    val item: Item,
    val inventory: InventorySummary,
    val flags: ScanFlags
)

data class InventorySummary(
    @SerializedName("total_available") val totalAvailable: Double,
    val uom: String,
    val locations: List<LocationBalance>
)

data class LocationBalance(
    @SerializedName("location_id") val locationId: Int,
    @SerializedName("location_name") val locationName: String,
    @SerializedName("location_code") val locationCode: String,
    @SerializedName("qty_on_hand") val qtyOnHand: Double,
    @SerializedName("qty_reserved") val qtyReserved: Double,
    @SerializedName("qty_available") val qtyAvailable: Double
)

data class ScanFlags(
    @SerializedName("is_expired") val isExpired: Boolean,
    @SerializedName("days_to_expiry") val daysToExpiry: Int?,
    @SerializedName("qc_passed") val qcPassed: Boolean,
    @SerializedName("is_active") val isActive: Boolean
)

/**
 * GRN Models
 */
data class GrnHeader(
    @SerializedName("grn_id") val grnId: Int,
    @SerializedName("grn_number") val grnNumber: String,
    @SerializedName("vehicle_no") val vehicleNo: String?,
    @SerializedName("invoice_no") val invoiceNo: String?,
    val status: String,
    @SerializedName("received_at") val receivedAt: String,
    @SerializedName("received_by_name") val receivedByName: String,
    @SerializedName("line_count") val lineCount: Int? = null,
    val lines: List<GrnLine>? = null
)

data class GrnLine(
    @SerializedName("line_id") val lineId: Int,
    @SerializedName("item_id") val itemId: Int,
    @SerializedName("item_name") val itemName: String,
    val sku: String,
    @SerializedName("expected_qty") val expectedQty: Double?,
    @SerializedName("received_qty") val receivedQty: Double?,
    @SerializedName("qc_pass_qty") val qcPassQty: Double?,
    @SerializedName("qc_fail_qty") val qcFailQty: Double?,
    val uom: String,
    @SerializedName("vendor_lot") val vendorLot: String?,
    @SerializedName("expiry_date") val expiryDate: String?
)

data class CreateGrnRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("vehicle_no") val vehicleNo: String?,
    @SerializedName("invoice_no") val invoiceNo: String?
)

data class CreateGrnResponse(
    @SerializedName("grn_id") val grnId: Int,
    @SerializedName("grn_number") val grnNumber: String,
    val status: String
)

data class PutawayRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("grn_id") val grnId: Int,
    val lines: List<PutawayLine>
)

data class PutawayLine(
    @SerializedName("item_id") val itemId: Int,
    val qty: Double,
    val uom: String,
    @SerializedName("vendor_lot") val vendorLot: String?,
    @SerializedName("expiry_date") val expiryDate: String?,
    @SerializedName("to_location_id") val toLocationId: Int
)

/**
 * Movement Models
 */
data class MovementRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("movement_type") val movementType: String,
    @SerializedName("reference_type") val referenceType: String? = null,
    @SerializedName("reference_id") val referenceId: Int? = null,
    val remarks: String? = null,
    val lines: List<MovementLine>
)

data class MovementLine(
    @SerializedName("lot_id") val lotId: Int? = null,
    val barcode: String? = null,
    @SerializedName("item_id") val itemId: Int? = null,
    val qty: Double,
    @SerializedName("from_location_id") val fromLocationId: Int? = null,
    @SerializedName("to_location_id") val toLocationId: Int? = null,
    @SerializedName("override_qc") val overrideQc: Boolean = false,
    @SerializedName("override_reason") val overrideReason: String? = null
)

data class MovementResponse(
    @SerializedName("movement_type") val movementType: String,
    @SerializedName("ledger_entries_created") val ledgerEntriesCreated: Int,
    @SerializedName("ledger_ids") val ledgerIds: List<Int>
)

/**
 * Picking Models
 */
data class PickingAssignment(
    @SerializedName("assignment_id") val assignmentId: Int,
    @SerializedName("assignment_no") val assignmentNo: String,
    @SerializedName("reference_type") val referenceType: String?,
    @SerializedName("assigned_to") val assignedTo: Int?,
    @SerializedName("assigned_to_name") val assignedToName: String?,
    val priority: Int,
    val status: String,
    @SerializedName("due_at") val dueAt: String?,
    @SerializedName("total_lines") val totalLines: Int,
    @SerializedName("completed_lines") val completedLines: Int,
    val lines: List<PickingLine>? = null
)

data class PickingLine(
    @SerializedName("line_id") val lineId: Int,
    @SerializedName("item_id") val itemId: Int,
    @SerializedName("item_name") val itemName: String,
    val sku: String,
    @SerializedName("lot_id") val lotId: Int?,
    @SerializedName("suggested_lot_barcode") val suggestedLotBarcode: String?,
    @SerializedName("from_location_id") val fromLocationId: Int,
    @SerializedName("from_location_name") val fromLocationName: String,
    @SerializedName("to_location_id") val toLocationId: Int,
    @SerializedName("to_location_name") val toLocationName: String,
    @SerializedName("requested_qty") val requestedQty: Double,
    @SerializedName("picked_qty") val pickedQty: Double?,
    val uom: String,
    val status: String
)

data class ConfirmPickRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("assignment_id") val assignmentId: Int,
    val lines: List<ConfirmPickLine>
)

data class ConfirmPickLine(
    @SerializedName("lot_id") val lotId: Int? = null,
    val barcode: String? = null,
    val qty: Double,
    @SerializedName("from_location_id") val fromLocationId: Int,
    @SerializedName("to_location_id") val toLocationId: Int,
    @SerializedName("line_id") val lineId: Int? = null
)

/**
 * Production Models
 */
data class ProductionOrder(
    @SerializedName("order_id") val orderId: Int,
    @SerializedName("batch_id") val batchId: String,
    @SerializedName("recipe_name") val recipeName: String,
    @SerializedName("recipe_code") val recipeCode: String?,
    @SerializedName("output_item_name") val outputItemName: String,
    @SerializedName("planned_qty") val plannedQty: Double,
    val uom: String,
    val status: String,
    val priority: Int,
    @SerializedName("station_name") val stationName: String?
)

data class DispenseSequence(
    val order: ProductionOrder,
    @SerializedName("batch_id") val batchId: String,
    @SerializedName("total_steps") val totalSteps: Int,
    @SerializedName("completed_steps") val completedSteps: Int,
    @SerializedName("next_step_id") val nextStepId: Int?,
    val sequence: List<DispenseStep>
)

data class DispenseStep(
    @SerializedName("step_id") val stepId: Int,
    @SerializedName("ingredient_item_id") val ingredientItemId: Int,
    @SerializedName("ingredient_name") val ingredientName: String,
    @SerializedName("ingredient_sku") val ingredientSku: String?,
    @SerializedName("target_qty") val targetQty: Double,
    @SerializedName("tolerance_min") val toleranceMin: Double,
    @SerializedName("tolerance_max") val toleranceMax: Double,
    val uom: String,
    @SerializedName("is_critical") val isCritical: Boolean,
    val instructions: String?,
    val completed: Boolean,
    @SerializedName("qty_used") val qtyUsed: Double,
    val result: String?,
    @SerializedName("is_next") val isNext: Boolean
)

data class StartDispenseRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("batch_id") val batchId: String,
    @SerializedName("station_id") val stationId: Int,
    @SerializedName("scale_id") val scaleId: Int
)

data class ScanIngredientRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("batch_id") val batchId: String,
    @SerializedName("step_id") val stepId: Int,
    val barcode: String
)

data class ScanIngredientResponse(
    @SerializedName("lot_id") val lotId: Int,
    val barcode: String,
    @SerializedName("item_id") val itemId: Int,
    @SerializedName("item_name") val itemName: String,
    @SerializedName("vendor_lot") val vendorLot: String?,
    @SerializedName("expiry_date") val expiryDate: String?,
    @SerializedName("qc_status") val qcStatus: String,
    @SerializedName("available_qty") val availableQty: Double,
    val match: Boolean,
    @SerializedName("expected_ingredient") val expectedIngredient: ExpectedIngredient
)

data class ExpectedIngredient(
    @SerializedName("item_id") val itemId: Int,
    val name: String,
    @SerializedName("target_qty") val targetQty: Double,
    val uom: String
)

data class RecordWeightRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("batch_id") val batchId: String,
    @SerializedName("step_id") val stepId: Int,
    @SerializedName("lot_id") val lotId: Int,
    @SerializedName("scale_id") val scaleId: Int,
    val weight: Double,
    val uom: String,
    @SerializedName("captured_at") val capturedAt: String,
    @SerializedName("location_id") val locationId: Int? = null,
    @SerializedName("override_result") val overrideResult: Boolean = false,
    @SerializedName("override_reason") val overrideReason: String? = null
)

data class RecordWeightResponse(
    val result: String,
    val expected: WeightExpected,
    val actual: Double,
    @SerializedName("variance_percent") val variancePercent: Double,
    @SerializedName("within_tolerance") val withinTolerance: Boolean,
    @SerializedName("is_critical") val isCritical: Boolean,
    val consumed: Boolean,
    @SerializedName("next_step_id") val nextStepId: Int?,
    @SerializedName("completed_steps") val completedSteps: Int,
    @SerializedName("total_steps") val totalSteps: Int
)

data class WeightExpected(
    val target: Double,
    val min: Double,
    val max: Double
)

data class CompleteBatchRequest(
    @SerializedName("user_id") val userId: Int,
    @SerializedName("batch_id") val batchId: String,
    val output: List<BatchOutput>,
    @SerializedName("yield_weight") val yieldWeight: Double? = null,
    @SerializedName("yield_uom") val yieldUom: String? = null,
    val remarks: String? = null
)

data class BatchOutput(
    @SerializedName("item_id") val itemId: Int? = null,
    val qty: Double,
    val uom: String? = null,
    @SerializedName("to_location_id") val toLocationId: Int
)

/**
 * Station & Scale Models
 */
data class Station(
    @SerializedName("station_id") val stationId: Int,
    val code: String,
    val name: String,
    @SerializedName("station_type") val stationType: String,
    @SerializedName("location_name") val locationName: String?
)

data class Scale(
    @SerializedName("scale_id") val scaleId: Int,
    val code: String,
    val name: String,
    @SerializedName("station_id") val stationId: Int?,
    @SerializedName("capacity_kg") val capacityKg: Double?,
    @SerializedName("precision_g") val precisionG: Double?,
    @SerializedName("station_name") val stationName: String?
)

