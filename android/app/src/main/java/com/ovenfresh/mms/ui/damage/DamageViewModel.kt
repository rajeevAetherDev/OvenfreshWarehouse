package com.ovenfresh.mms.ui.damage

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

data class DamageUiState(
    val isLoading: Boolean = false,
    val error: String? = null,
    val scannedItem: ScanResponse? = null,
    val quantity: String = "",
    val reason: String = "",
    val success: Boolean = false
)

@HiltViewModel
class DamageViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(DamageUiState())
    val uiState: StateFlow<DamageUiState> = _uiState.asStateFlow()
    
    fun scanItem(barcode: String) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null, success = false)
            
            try {
                val response = apiService.scanBarcode(mapOf("barcode" to barcode))
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        scannedItem = response.body()!!.data,
                        quantity = "",
                        reason = ""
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
    
    fun updateQuantity(qty: String) {
        _uiState.value = _uiState.value.copy(quantity = qty)
    }
    
    fun updateReason(reason: String) {
        _uiState.value = _uiState.value.copy(reason = reason)
    }
    
    fun submitDamage() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val scan = _uiState.value.scannedItem ?: throw Exception("No item scanned")
                val qty = _uiState.value.quantity.toDoubleOrNull() ?: throw Exception("Invalid quantity")
                val reason = _uiState.value.reason
                
                if (reason.isBlank()) throw Exception("Reason is required")
                
                // Get from location
                val fromLocation = scan.inventory.locations.firstOrNull() 
                    ?: throw Exception("No inventory location found")
                
                val response = apiService.createMovement(
                    MovementRequest(
                        userId = user.id,
                        movementType = "DAMAGE",
                        referenceType = "DAMAGE_REPORT",
                        remarks = reason,
                        lines = listOf(
                            MovementLine(
                                lotId = scan.lot.lotId,
                                qty = qty,
                                fromLocationId = fromLocation.locationId
                            )
                        )
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        success = true
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = response.body()?.error?.message ?: "Failed to report damage"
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
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
    
    fun reset() {
        _uiState.value = DamageUiState()
    }
}

