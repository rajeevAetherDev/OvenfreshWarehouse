package com.ovenfresh.mms.ui.common

import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.hilt.navigation.compose.hiltViewModel
import com.ovenfresh.mms.ui.theme.*

/**
 * Settings Screen - Configure server, printer, scale
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SettingsScreen(
    onBack: () -> Unit,
    viewModel: SettingsViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    
    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Settings") },
                navigationIcon = {
                    IconButton(onClick = onBack) {
                        Icon(Icons.Default.ArrowBack, contentDescription = "Back")
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.primary,
                    titleContentColor = Color.White,
                    navigationIconContentColor = Color.White
                )
            )
        }
    ) { paddingValues ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(paddingValues)
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(24.dp)
        ) {
            // Server Settings
            Text(
                "Server",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold
            )
            
            OutlinedTextField(
                value = uiState.serverUrl,
                onValueChange = { viewModel.updateServerUrl(it) },
                modifier = Modifier.fillMaxWidth(),
                label = { Text("API Server URL") },
                placeholder = { Text("http://192.168.1.100:8080/v1/") },
                singleLine = true,
                leadingIcon = { Icon(Icons.Default.Dns, contentDescription = null) }
            )
            
            // Printer Settings
            Text(
                "Label Printer",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold
            )
            
            OutlinedTextField(
                value = uiState.printerIp,
                onValueChange = { viewModel.updatePrinterIp(it) },
                modifier = Modifier.fillMaxWidth(),
                label = { Text("Printer IP Address") },
                placeholder = { Text("192.168.1.50") },
                singleLine = true,
                leadingIcon = { Icon(Icons.Default.Print, contentDescription = null) }
            )
            
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                OutlinedButton(
                    onClick = { viewModel.testPrinter() },
                    modifier = Modifier.weight(1f),
                    enabled = uiState.printerIp.isNotBlank() && !uiState.isTestingPrinter
                ) {
                    if (uiState.isTestingPrinter) {
                        CircularProgressIndicator(modifier = Modifier.size(20.dp))
                    } else {
                        Icon(Icons.Default.Print, contentDescription = null)
                        Spacer(modifier = Modifier.width(8.dp))
                        Text("Test Print")
                    }
                }
                
                if (uiState.printerConnected) {
                    Icon(
                        Icons.Default.CheckCircle,
                        contentDescription = "Connected",
                        tint = Success,
                        modifier = Modifier
                            .size(32.dp)
                            .align(Alignment.CenterVertically)
                    )
                }
            }
            
            // Scale Settings
            Text(
                "Weighing Scale",
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold
            )
            
            OutlinedTextField(
                value = uiState.scaleIp,
                onValueChange = { viewModel.updateScaleIp(it) },
                modifier = Modifier.fillMaxWidth(),
                label = { Text("Scale IP Address") },
                placeholder = { Text("192.168.1.60") },
                singleLine = true,
                leadingIcon = { Icon(Icons.Default.Scale, contentDescription = null) }
            )
            
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                OutlinedButton(
                    onClick = { viewModel.testScale() },
                    modifier = Modifier.weight(1f),
                    enabled = uiState.scaleIp.isNotBlank() && !uiState.isTestingScale
                ) {
                    if (uiState.isTestingScale) {
                        CircularProgressIndicator(modifier = Modifier.size(20.dp))
                    } else {
                        Icon(Icons.Default.Scale, contentDescription = null)
                        Spacer(modifier = Modifier.width(8.dp))
                        Text("Test Scale")
                    }
                }
                
                if (uiState.scaleConnected) {
                    Icon(
                        Icons.Default.CheckCircle,
                        contentDescription = "Connected",
                        tint = Success,
                        modifier = Modifier
                            .size(32.dp)
                            .align(Alignment.CenterVertically)
                    )
                }
            }
            
            Spacer(modifier = Modifier.weight(1f))
            
            // Save Button
            BigActionButton(
                text = "Save Settings",
                onClick = { 
                    viewModel.saveSettings()
                    onBack()
                },
                icon = Icons.Default.Save
            )
            
            // Messages
            uiState.error?.let { error ->
                Card(
                    colors = CardDefaults.cardColors(containerColor = Error.copy(alpha = 0.2f))
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Icon(Icons.Default.Error, contentDescription = null, tint = Error)
                        Spacer(modifier = Modifier.width(8.dp))
                        Text(error, color = Error)
                    }
                }
            }
            
            uiState.message?.let { message ->
                Card(
                    colors = CardDefaults.cardColors(containerColor = Success.copy(alpha = 0.2f))
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(12.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Icon(Icons.Default.CheckCircle, contentDescription = null, tint = Success)
                        Spacer(modifier = Modifier.width(8.dp))
                        Text(message, color = Success)
                    }
                }
            }
        }
    }
}

