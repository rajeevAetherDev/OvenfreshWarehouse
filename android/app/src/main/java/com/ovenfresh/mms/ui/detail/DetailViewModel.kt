package com.ovenfresh.mms.ui.detail

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.api.ApiService
import com.ovenfresh.mms.data.model.ScanResponse
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class DetailUiState(
    val isLoading: Boolean = false,
    val scanResult: ScanResponse? = null,
    val error: String? = null
)

@HiltViewModel
class DetailViewModel @Inject constructor(
    private val apiService: ApiService
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(DetailUiState())
    val uiState: StateFlow<DetailUiState> = _uiState.asStateFlow()
    
    fun scanBarcode(barcode: String) {
        viewModelScope.launch {
            _uiState.value = DetailUiState(isLoading = true)
            
            try {
                val response = apiService.scanBarcode(mapOf("barcode" to barcode))
                
                if (response.isSuccessful && response.body()?.success == true) {
                    _uiState.value = DetailUiState(scanResult = response.body()!!.data)
                } else {
                    _uiState.value = DetailUiState(
                        error = response.body()?.error?.message ?: "Barcode not found"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = DetailUiState(
                    error = e.message ?: "Failed to scan barcode"
                )
            }
        }
    }
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
}

