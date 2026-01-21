package com.ovenfresh.mms.ui.preplist

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.api.ApiService
import com.ovenfresh.mms.data.model.ProductionOrder
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class PrepListUiState(
    val isLoading: Boolean = false,
    val error: String? = null,
    val orders: List<ProductionOrder> = emptyList()
)

@HiltViewModel
class PrepListViewModel @Inject constructor(
    private val apiService: ApiService
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(PrepListUiState())
    val uiState: StateFlow<PrepListUiState> = _uiState.asStateFlow()
    
    fun loadOrders() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, error = null)
            
            try {
                // Load both READY and IN_PROGRESS orders
                val readyResponse = apiService.getProductionOrders(status = "READY")
                val inProgressResponse = apiService.getProductionOrders(status = "IN_PROGRESS")
                
                val orders = mutableListOf<ProductionOrder>()
                
                if (readyResponse.isSuccessful && readyResponse.body()?.success == true) {
                    orders.addAll(readyResponse.body()!!.data ?: emptyList())
                }
                
                if (inProgressResponse.isSuccessful && inProgressResponse.body()?.success == true) {
                    orders.addAll(inProgressResponse.body()!!.data ?: emptyList())
                }
                
                // Sort by priority (higher first), then by status (IN_PROGRESS first)
                orders.sortWith(compareByDescending<ProductionOrder> { it.status == "IN_PROGRESS" }
                    .thenByDescending { it.priority })
                
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    orders = orders
                )
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    error = e.message ?: "Failed to load orders"
                )
            }
        }
    }
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
}

