package com.ovenfresh.mms.ui.common

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ovenfresh.mms.data.local.SessionManager
import com.ovenfresh.mms.hardware.HardwareManager
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class SettingsUiState(
    val serverUrl: String = "",
    val printerIp: String = "",
    val scaleIp: String = "",
    val printerConnected: Boolean = false,
    val scaleConnected: Boolean = false,
    val isTestingPrinter: Boolean = false,
    val isTestingScale: Boolean = false,
    val error: String? = null,
    val message: String? = null
)

@HiltViewModel
class SettingsViewModel @Inject constructor(
    private val sessionManager: SessionManager,
    private val hardwareManager: HardwareManager
) : ViewModel() {
    
    private val _uiState = MutableStateFlow(SettingsUiState())
    val uiState: StateFlow<SettingsUiState> = _uiState.asStateFlow()
    
    init {
        loadSettings()
    }
    
    private fun loadSettings() {
        _uiState.value = SettingsUiState(
            serverUrl = sessionManager.getServerUrl() ?: "",
            printerIp = sessionManager.getPrinterIp() ?: "",
            scaleIp = sessionManager.getScaleIp() ?: ""
        )
    }
    
    fun updateServerUrl(url: String) {
        _uiState.value = _uiState.value.copy(serverUrl = url)
    }
    
    fun updatePrinterIp(ip: String) {
        _uiState.value = _uiState.value.copy(printerIp = ip, printerConnected = false)
    }
    
    fun updateScaleIp(ip: String) {
        _uiState.value = _uiState.value.copy(scaleIp = ip, scaleConnected = false)
    }
    
    fun testPrinter() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(
                isTestingPrinter = true, 
                error = null, 
                message = null
            )
            
            try {
                val ip = _uiState.value.printerIp
                if (ip.isBlank()) {
                    _uiState.value = _uiState.value.copy(
                        isTestingPrinter = false,
                        error = "Enter printer IP address"
                    )
                    return@launch
                }
                
                val connected = hardwareManager.connectPrinter(ip)
                
                if (connected) {
                    val printed = hardwareManager.printTestLabel()
                    _uiState.value = _uiState.value.copy(
                        isTestingPrinter = false,
                        printerConnected = printed,
                        message = if (printed) "Test label printed!" else "Connected but print failed",
                        error = if (!printed) "Print failed" else null
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isTestingPrinter = false,
                        printerConnected = false,
                        error = "Could not connect to printer"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isTestingPrinter = false,
                    error = "Printer error: ${e.message}"
                )
            }
        }
    }
    
    fun testScale() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(
                isTestingScale = true, 
                error = null, 
                message = null
            )
            
            try {
                val ip = _uiState.value.scaleIp
                if (ip.isBlank()) {
                    _uiState.value = _uiState.value.copy(
                        isTestingScale = false,
                        error = "Enter scale IP address"
                    )
                    return@launch
                }
                
                val connected = hardwareManager.connectScale(ip)
                
                if (connected) {
                    val reading = hardwareManager.requestStableWeight()
                    _uiState.value = _uiState.value.copy(
                        isTestingScale = false,
                        scaleConnected = true,
                        message = if (reading != null) 
                            "Scale connected! Reading: ${reading.formatDisplay()}" 
                        else 
                            "Scale connected!"
                    )
                } else {
                    _uiState.value = _uiState.value.copy(
                        isTestingScale = false,
                        scaleConnected = false,
                        error = "Could not connect to scale"
                    )
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(
                    isTestingScale = false,
                    error = "Scale error: ${e.message}"
                )
            }
        }
    }
    
    fun saveSettings() {
        val state = _uiState.value
        
        if (state.serverUrl.isNotBlank()) {
            sessionManager.saveServerUrl(state.serverUrl)
        }
        if (state.printerIp.isNotBlank()) {
            sessionManager.savePrinterIp(state.printerIp)
        }
        if (state.scaleIp.isNotBlank()) {
            sessionManager.saveScaleIp(state.scaleIp)
        }
        
        _uiState.value = _uiState.value.copy(message = "Settings saved!")
    }
}

