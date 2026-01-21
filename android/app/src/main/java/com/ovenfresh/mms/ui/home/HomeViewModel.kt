package com.ovenfresh.mms.ui.home

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.api.ApiService
import com.ovenfresh.mms.data.local.SessionManager
import com.ovenfresh.mms.data.model.User
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class HomeUiState(
    val user: User? = null,
    val pendingPicks: Int = 0,
    val pendingBatches: Int = 0,
    val isLoading: Boolean = false,
    val error: String? = null
)

@HiltViewModel
class HomeViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(HomeUiState())
    val uiState: StateFlow<HomeUiState> = _uiState.asStateFlow()
    
    init {
        loadUserData()
        loadCounts()
    }
    
    private fun loadUserData() {
        _uiState.value = _uiState.value.copy(user = sessionManager.getUser())
    }
    
    private fun loadCounts() {
        viewModelScope.launch {
            try {
                val user = sessionManager.getUser() ?: return@launch
                
                // Load pending picking assignments
                val pickingResponse = apiService.getPickingAssignments(
                    userId = user.id,
                    status = "ASSIGNED"
                )
                if (pickingResponse.isSuccessful) {
                    val count = pickingResponse.body()?.data?.size ?: 0
                    _uiState.value = _uiState.value.copy(pendingPicks = count)
                }
                
                // Load pending production orders
                val productionResponse = apiService.getProductionOrders(status = "READY")
                if (productionResponse.isSuccessful) {
                    val count = productionResponse.body()?.data?.size ?: 0
                    _uiState.value = _uiState.value.copy(pendingBatches = count)
                }
            } catch (e: Exception) {
                // Silently fail - counts are optional
            }
        }
    }
    
    fun logout() {
        sessionManager.logout()
    }
    
    fun refresh() {
        loadCounts()
    }
}

