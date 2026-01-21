package com.ovenfresh.mms.ui.login

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.api.ApiService
import com.ovenfresh.mms.data.local.SessionManager
import com.ovenfresh.mms.data.model.LoginRequest
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class LoginUiState(
    val isLoading: Boolean = false,
    val isLoggedIn: Boolean = false,
    val error: String? = null
)

@HiltViewModel
class LoginViewModel @Inject constructor(
    private val apiService: ApiService,
    private val sessionManager: SessionManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(LoginUiState())
    val uiState: StateFlow<LoginUiState> = _uiState.asStateFlow()
    
    private val _isLoggedIn = MutableStateFlow(sessionManager.isLoggedIn())
    val isLoggedIn: StateFlow<Boolean> = _isLoggedIn.asStateFlow()
    
    fun login(username: String, password: String) {
        viewModelScope.launch {
            _uiState.value = LoginUiState(isLoading = true)
            
            try {
                val response = apiService.login(LoginRequest(username, password))
                
                if (response.isSuccessful && response.body()?.success == true) {
                    val loginResponse = response.body()!!
                    
                    // Save session
                    sessionManager.saveToken(loginResponse.token, loginResponse.expiresAt)
                    sessionManager.saveUser(loginResponse.user)
                    
                    _uiState.value = LoginUiState(isLoggedIn = true)
                    _isLoggedIn.value = true
                } else {
                    val errorMessage = response.body()?.error?.message 
                        ?: response.errorBody()?.string()
                        ?: "Login failed"
                    _uiState.value = LoginUiState(error = errorMessage)
                }
            } catch (e: Exception) {
                _uiState.value = LoginUiState(
                    error = e.message ?: "Network error. Please check your connection."
                )
            }
        }
    }
    
    fun logout() {
        sessionManager.logout()
        _isLoggedIn.value = false
        _uiState.value = LoginUiState()
    }
    
    fun clearError() {
        _uiState.value = _uiState.value.copy(error = null)
    }
}

