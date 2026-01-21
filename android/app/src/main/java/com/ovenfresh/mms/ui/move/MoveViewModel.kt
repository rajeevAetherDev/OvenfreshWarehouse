package com.ovenfresh.mms.ui.move

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.api.ApiService
import com.ovenfresh.mms.data.local.SessionManager
import com.ovenfresh.mms.data.model.*
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class MoveUiState(
    val step: MoveStep = MoveStep.SCAN_ITEM,
    val isLoading: Boolean = false,
    val error: String? = null,
    val scannedItem: ScanResponse? = null,
    val quantity: String = "",
    val fromLocation: Location? = null,
    val toLocation: Location? = null
)

@HiltViewModel
class MoveViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(MoveUiState())
    val uiState: StateFlow<MoveUiState> = _uiState.asStateFlow()
    
    fun handleScan(barcode: String) {
        when (_uiState.value.step) {
            MoveStep.SCAN_ITEM -> scanItem(barcode)
            MoveStep.SCAN_DESTINATION -> scanDestination(barcode)
            else -> {}
        }
    }
    
    private fun scanItem(barcode: String) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val response = apiService.scanBarcode(mapOf("barcode" to barcode))
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val scanResult = response.body()!!.data!!
                    
                    // Set from location from first inventory location
                    val fromLoc = scanResult.inventory.locations.firstOrNull()?.let {
                        Location(
                            locationId = it.locationId,
                            code = it.locationCode,
                            name = it.locationName,
                            locationType = "SHELF",
                            parentId = null,
                            path = null
                        )
                    }
                    
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        scannedItem = scanResult,
                        fromLocation = fromLoc,
                        quantity = "" // Reset quantity
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = response.body()?.error?.message ?: "Item not found"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message ?: "Scan failed"
                )
            }
        }
    }
    
    private fun scanDestination(barcode: String) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                // In a full implementation, verify location exists via API
                val toLoc = Location(
                    locationId = barcode.hashCode(), // Temporary
                    code = barcode,
                    name = barcode,
                    locationType = "SHELF",
                    parentId = null,
                    path = null
                )
                
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    step = MoveStep.CONFIRM,
                    toLocation = toLoc
                )
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message
                )
            }
        }
    }
    
    fun updateQuantity(value: String) {
        _uiState.value = _uiState.value.copy(quantity = value)
    }
    
    fun validateQuantity(): Boolean {
        val qty = _uiState.value.quantity.toDoubleOrNull()
        val available = _uiState.value.scannedItem?.inventory?.totalAvailable ?: 0.0
        
        return when {
            qty == null || qty <= 0 -> {
                _uiState.value = _uiState.value.copy(error = "Enter a valid quantity")
                false
            }
            qty > available -> {
                _uiState.value = _uiState.value.copy(error = "Quantity exceeds available stock")
                false
            }
            else -> {
                _uiState.value = _uiState.value.copy(step = MoveStep.SCAN_DESTINATION)
                true
            }
        }
    }
    
    fun confirmMove() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val item = _uiState.value.scannedItem ?: throw Exception("No item scanned")
                val fromLoc = _uiState.value.fromLocation ?: throw Exception("No from location")
                val toLoc = _uiState.value.toLocation ?: throw Exception("No to location")
                val qty = _uiState.value.quantity.toDoubleOrNull() ?: throw Exception("Invalid quantity")
                
                val response = apiService.createMovement(
                    MovementRequest(
                        userId = user.id,
                        movementType = "MOVE",
                        referenceType = "TRANSFER",
                        lines = listOf(
                            MovementLine(
                                lotId = item.lot.lotId,
                                qty = qty,
                                fromLocationId = fromLoc.locationId,
                                toLocationId = toLoc.locationId
                            )
                        )
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        step = MoveStep.COMPLETE
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = response.body()?.error?.message ?: "Move failed"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message ?: "Error"
                )
            }
        }
    }
    
    fun reset() {
        _uiState.value = MoveUiState()
    }
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
}

