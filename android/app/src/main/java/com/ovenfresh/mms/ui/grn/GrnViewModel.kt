package com.ovenfresh.mms.ui.grn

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

data class ReceivedItem(
    val itemId: Int,
    val itemName: String,
    val qty: Double,
    val uom: String,
    val vendorLot: String?,
    val expiryDate: String?,
    val lotId: Int? = null
)

data class GrnUiState(
    val step: GrnStep = GrnStep.CREATE_GRN,
    val isLoading: Boolean = false,
    val error: String? = null,
    val vehicleNo: String = "",
    val invoiceNo: String = "",
    val grnId: Int? = null,
    val grnNumber: String? = null,
    val receivedItems: List<ReceivedItem> = emptyList(),
    val selectedLocation: Location? = null,
    val scannedItem: ScanResponse? = null,
    val pendingQty: String = ""
)

@HiltViewModel
class GrnViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(GrnUiState())
    val uiState: StateFlow<GrnUiState> = _uiState.asStateFlow()
    
    fun updateVehicleNo(value: String) {
        _uiState.value = _uiState.value.copy(vehicleNo = value)
    }
    
    fun updateInvoiceNo(value: String) {
        _uiState.value = _uiState.value.copy(invoiceNo = value)
    }
    
    fun createGrn() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                
                val response = apiService.createGrn(
                    CreateGrnRequest(
                        userId = user.id,
                        vehicleNo = _uiState.value.vehicleNo.ifBlank { null },
                        invoiceNo = _uiState.value.invoiceNo.ifBlank { null }
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val data = response.body()!!.data!!
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        step = GrnStep.SCAN_ITEM,
                        grnId = data.grnId,
                        grnNumber = data.grnNumber
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = response.body()?.error?.message ?: "Failed to create GRN"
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
    
    fun handleScan(barcode: String) {
        when (_uiState.value.step) {
            GrnStep.SCAN_ITEM -> scanItem(barcode)
            GrnStep.SCAN_LOCATION -> scanLocation(barcode)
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
                    
                    // Add to received items
                    val newItem = ReceivedItem(
                        itemId = scanResult.item.itemId,
                        itemName = scanResult.item.name,
                        qty = 1.0, // Default qty, user can edit
                        uom = scanResult.item.uomBase,
                        vendorLot = scanResult.lot.vendorLot,
                        expiryDate = scanResult.lot.expiryDate,
                        lotId = scanResult.lot.lotId
                    )
                    
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        receivedItems = _uiState.value.receivedItems + newItem,
                        scannedItem = scanResult
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = "Item not found: $barcode"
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
    
    private fun scanLocation(barcode: String) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                // In a full implementation, we'd verify the location exists
                // For now, simulate success
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    step = GrnStep.CONFIRM,
                    selectedLocation = Location(
                        locationId = 1,
                        code = barcode,
                        name = barcode,
                        locationType = "SHELF",
                        parentId = null,
                        path = null
                    )
                )
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message
                )
            }
        }
    }
    
    fun proceedToPutaway() {
        _uiState.value = _uiState.value.copy(step = GrnStep.SCAN_LOCATION)
    }
    
    fun completePutaway() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val grnId = _uiState.value.grnId ?: throw Exception("No GRN")
                val location = _uiState.value.selectedLocation ?: throw Exception("No location")
                
                val lines = _uiState.value.receivedItems.map { item ->
                    PutawayLine(
                        itemId = item.itemId,
                        qty = item.qty,
                        uom = item.uom,
                        vendorLot = item.vendorLot,
                        expiryDate = item.expiryDate,
                        toLocationId = location.locationId
                    )
                }
                
                val response = apiService.putaway(
                    PutawayRequest(
                        userId = user.id,
                        grnId = grnId,
                        lines = lines
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(isLoading = false)
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = response.body()?.error?.message ?: "Putaway failed"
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
}

