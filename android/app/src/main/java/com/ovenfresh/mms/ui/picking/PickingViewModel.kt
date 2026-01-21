package com.ovenfresh.mms.ui.picking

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

data class PickingUiState(
    val isLoading: Boolean = false,
    val isProcessing: Boolean = false,
    val error: String? = null,
    val assignments: List<PickingAssignment> = emptyList(),
    val selectedAssignment: PickingAssignment? = null,
    val lines: List<PickingLine> = emptyList(),
    val scannedItem: ScanResponse? = null,
    val pickQuantity: String = ""
)

@HiltViewModel
class PickingViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(PickingUiState())
    val uiState: StateFlow<PickingUiState> = _uiState.asStateFlow()
    
    fun loadAssignments() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val user = sessionManager.getUser()
                val response = apiService.getPickingAssignments(
                    userId = user?.id,
                    status = "ASSIGNED"
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        assignments = response.body()!!.data ?: emptyList()
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = "Failed to load assignments"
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
    
    fun loadAssignment(assignmentId: Int) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                val response = apiService.getPickingAssignment(assignmentId)
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val assignment = response.body()!!.data!!
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        selectedAssignment = assignment,
                        lines = assignment.lines ?: emptyList()
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isLoading = false,
                        error = "Failed to load assignment"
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
    
    fun scanItem(barcode: String) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isProcessing = true, error = null)
            
            try {
                val response = apiService.scanBarcode(mapOf("barcode" to barcode))
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val scan = response.body()!!.data!!
                    val currentLine = _uiState.value.lines.find { it.status == "PENDING" }
                    
                    // Verify item matches
                    if (currentLine != null && scan.item.itemId != currentLine.itemId) {
                        _uiState.value = _uiState.value.copy(
                            isProcessing = false,
                            error = "Wrong item! Expected: ${currentLine.itemName}"
                        )
                    } else {
                        _uiState.value = _uiState.value.copy(
                            isProcessing = false,
                            scannedItem = scan,
                            pickQuantity = currentLine?.requestedQty?.toString() ?: ""
                        )
                    }
                } else {
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        error = "Item not found"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isProcessing = false,
                    error = e.message ?: "Scan failed"
                )
            }
        }
    }
    
    fun confirmPick() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isProcessing = true, error = null)
            
            try {
                val user = sessionManager.getUser() ?: throw Exception("Not logged in")
                val assignment = _uiState.value.selectedAssignment ?: throw Exception("No assignment")
                val scan = _uiState.value.scannedItem ?: throw Exception("No item scanned")
                val currentLine = _uiState.value.lines.find { it.status == "PENDING" } 
                    ?: throw Exception("No pending line")
                val qty = _uiState.value.pickQuantity.toDoubleOrNull() 
                    ?: throw Exception("Invalid quantity")
                
                val response = apiService.confirmPicking(
                    ConfirmPickRequest(
                        userId = user.id,
                        assignmentId = assignment.assignmentId,
                        lines = listOf(
                            ConfirmPickLine(
                                lotId = scan.lot.lotId,
                                qty = qty,
                                fromLocationId = currentLine.fromLocationId,
                                toLocationId = currentLine.toLocationId,
                                lineId = currentLine.lineId
                            )
                        )
                    )
                )
                
                if (response.isSuccessful && response.body()?.success == true) {
                    // Refresh assignment
                    loadAssignment(assignment.assignmentId)
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        scannedItem = null,
                        pickQuantity = ""
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isProcessing = false,
                        error = response.body()?.error?.message ?: "Pick failed"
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
            selectedAssignment = null,
            lines = emptyList(),
            scannedItem = null
        )
        loadAssignments()
    }
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
}

