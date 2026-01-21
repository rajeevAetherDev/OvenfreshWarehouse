package com.ovenfresh.mms.ui.production

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.api.ApiService
import com.ovenfresh.mms.data.local.SessionManager
import com.ovenfresh.mms.data.model.*
import com.ovenfresh.mms.hardware.HardwareManager
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import java.time.Instant
import javax.inject.Inject

data class ProductionUiState(
    val isLoading: Boolean = false,
    val isProcessing: Boolean = false,
    val error: String? = null,
    val successMessage: String? = null,
    val orders: List<ProductionOrder> = emptyList(),
    val selectedOrder: ProductionOrder? = null,
    val dispenseSequence: DispenseSequence? = null,
    val scannedLot: ScanIngredientResponse? = null,
    val currentWeight: Double? = null,
    val weightStable: Boolean = false,
    val withinTolerance: Boolean = false
)

@HiltViewModel
class ProductionViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager,
    private val hardwareManager: HardwareManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(ProductionUiState())
    val uiState: StateFlow<ProductionUiState> = _uiState.asStateFlow()
    
    fun loadOrders() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val response = apiService.getProductionOrders(status = "READY")
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        orders = response.body()!!.data ?: emptyList()
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = "Failed to load orders"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message ?: "Network error"
                )
            }
        }
    }
    
    fun loadDispenseSequence(orderId: Int) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val response = apiService.getDispenseSequence(orderId)
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val sequence = response.body()!!.data!!
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        selectedOrder = sequence.order,
                        dispenseSequence = sequence
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = "Failed to load sequence"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message ?: "Network error"
                )
            }
        }
    }
    
    fun scanIngredient(barcode: String) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isProcessing = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val sequence = _uiState.value.dispenseSequence ?: throw Exception("No sequence")
                val currentStep = sequence.sequence.find { it.isNext } ?: throw Exception("No current step")
                
                val response = apiService.scanIngredient(
                    ScanIngredientRequest(
                        userId = user.id,
                        batchId = sequence.batchId,
                        stepId = currentStep.stepId,
                        barcode = barcode
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val scanResult = response.body()!!.data!!
                    
                    if (!scanResult.match) {
                        _uiState.value = _uiState.value.copy(
                            isProcessing = false,
                            error = "Wrong ingredient! Expected: ${currentStep.ingredientName}"
                        )
                    } else {
                        _uiState.value = _uiState.value.copy(
                            isProcessing = false,
                            scannedLot = scanResult
                        )
                    }
                } else {
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        error = response.body()?.error?.message ?: "Scan failed"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isProcessing = false,
                    error = e.message ?: "Error"
                )
            }
        }
    }
    
    fun readScale() {
        viewModelScope.launch {
            try {
                // Try to get weight from hardware manager
                val reading = hardwareManager.requestStableWeight()
                
                if (reading != null) {
                    val sequence = _uiState.value.dispenseSequence ?: return@launch
                    val currentStep = sequence.sequence.find { it.isNext } ?: return@launch
                    
                    val weight = reading.toKilograms()
                    val withinTolerance = weight >= currentStep.toleranceMin && 
                                         weight <= currentStep.toleranceMax
                    
                    _uiState.value = _uiState.value.copy(
                        currentWeight = weight,
                        weightStable = reading.isStable,
                        withinTolerance = withinTolerance
                    )
                } else {
                    // Simulate for demo
                    val sequence = _uiState.value.dispenseSequence ?: return@launch
                    val currentStep = sequence.sequence.find { it.isNext } ?: return@launch
                    
                    // Simulate a weight near target
                    val simulatedWeight = currentStep.targetQty + (Math.random() - 0.5) * 0.02
                    val withinTolerance = simulatedWeight >= currentStep.toleranceMin && 
                                         simulatedWeight <= currentStep.toleranceMax
                    
                    _uiState.value = _uiState.value.copy(
                        currentWeight = simulatedWeight,
                        weightStable = true,
                        withinTolerance = withinTolerance
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    error = "Scale error: ${e.message}"
                )
            }
        }
    }
    
    fun recordWeight() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isProcessing = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val sequence = _uiState.value.dispenseSequence ?: throw Exception("No sequence")
                val currentStep = sequence.sequence.find { it.isNext } ?: throw Exception("No current step")
                val lot = _uiState.value.scannedLot ?: throw Exception("No lot scanned")
                val weight = _uiState.value.currentWeight ?: throw Exception("No weight")
                
                val response = apiService.recordWeight(
                    RecordWeightRequest(
                        userId = user.id,
                        batchId = sequence.batchId,
                        stepId = currentStep.stepId,
                        lotId = lot.lotId,
                        scaleId = sessionManager.getDefaultScaleId().takeIf { it > 0 } ?: 1,
                        weight = weight,
                        uom = currentStep.uom,
                        capturedAt = Instant.now().toString()
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val result = response.body()!!.data!!
                    
                    // Refresh sequence
                    val order = _uiState.value.selectedOrder ?: return@launch
                    loadDispenseSequence(order.orderId)
                    
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        scannedLot = null,
                        currentWeight = null,
                        successMessage = if (result.result == "PASS") 
                            "Step complete! ${result.completedSteps}/${result.totalSteps}"
                        else
                            "Weight recorded (${result.result})"
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        error = response.body()?.error?.message ?: "Failed to record weight"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isProcessing = false,
                    error = e.message ?: "Error"
                )
            }
        }
    }
    
    fun completeBatch() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isProcessing = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val order = _uiState.value.selectedOrder ?: throw Exception("No order")
                
                val response = apiService.completeBatch(
                    CompleteBatchRequest(
                        userId = user.id,
                        batchId = order.batchId,
                        output = listOf(
                            BatchOutput(
                                qty = order.plannedQty,
                                toLocationId = 11 // Production output location - should be configurable
                            )
                        )
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        successMessage = "Batch completed successfully!"
                    )
                    
                    // Print label if printer connected
                    hardwareManager.printBatchLabel(
                        batchId = order.batchId,
                        recipeName = order.recipeName,
                        outputItem = order.outputItemName,
                        quantity = "${order.plannedQty} ${order.uom}",
                        productionDate = java.time.LocalDate.now().toString(),
                        expiryDate = null
                    )
                    
                    // Go back to list
                    backToList()
                } else {
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        error = response.body()?.error?.message ?: "Failed to complete batch"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isProcessing = false,
                    error = e.message ?: "Error"
                )
            }
        }
    }
    
    fun backToList() {
        _uiState.value = _uiState.value.copy(
            selectedOrder = null,
            dispenseSequence = null,
            scannedLot = null,
            currentWeight = null
        )
        loadOrders()
    }
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
    
    fun clearSuccess() {
        _uiState.value = _uiState.value.copy(successMessage = null)
    }
}

