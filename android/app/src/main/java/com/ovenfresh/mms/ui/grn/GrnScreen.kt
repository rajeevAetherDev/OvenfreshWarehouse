package com.ovenfresh.mms.ui.grn

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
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
import com.ovenfresh.mms.ui.common.*

/**
 * GRN Screen - Receive goods workflow
 * Step 1: Scan invoice/vehicle
 * Step 2: Scan items
 * Step 3: Enter quantities
 * Step 4: Select putaway location
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun GrnScreen(
    onBack: () -> Unit,
    onComplete: () -> Unit,
    viewModel: GrnViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(false) }
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.handleScan(barcode)
            },
            onClose = { showScanner = false },
            title = when (uiState.step) {
                GrnStep.SCAN_ITEM -> "Scan Item"
                GrnStep.SCAN_LOCATION -> "Scan Location"
                else -> "Scan"
            },
            hint = when (uiState.step) {
                GrnStep.SCAN_ITEM -> "Scan item barcode"
                GrnStep.SCAN_LOCATION -> "Scan storage location"
                else -> "Scan barcode"
            }
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { Text("Receive Goods") },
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
                    .padding(16.dp)
                    .verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                // Step indicator
                StepIndicator(
                    currentStep = uiState.step.ordinal,
                    totalSteps = GrnStep.values().size
                )
                
                Spacer(modifier = Modifier.height(8.dp))
                
                when (uiState.step) {
                    GrnStep.CREATE_GRN -> {
                        // Create GRN form
                        Text(
                            "Create Receipt",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        
                        OutlinedTextField(
                            value = uiState.vehicleNo,
                            onValueChange = { viewModel.updateVehicleNo(it) },
                            label = { Text("Vehicle No (optional)") },
                            modifier = Modifier.fillMaxWidth(),
                            singleLine = true
                        )
                        
                        OutlinedTextField(
                            value = uiState.invoiceNo,
                            onValueChange = { viewModel.updateInvoiceNo(it) },
                            label = { Text("Invoice No (optional)") },
                            modifier = Modifier.fillMaxWidth(),
                            singleLine = true
                        )
                        
                        Spacer(modifier = Modifier.weight(1f))
                        
                        BigActionButton(
                            text = "Start Receiving",
                            onClick = { viewModel.createGrn() },
                            icon = Icons.Default.PlayArrow
                        )
                    }
                    
                    GrnStep.SCAN_ITEM -> {
                        Text(
                            "Scan Items",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        
                        Text(
                            "GRN: ${uiState.grnNumber}",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        
                        // Received items list
                        if (uiState.receivedItems.isNotEmpty()) {
                            InfoCard(title = "Received Items") {
                                uiState.receivedItems.forEach { item ->
                                    InfoRow(item.itemName, "${item.qty} ${item.uom}")
                                }
                            }
                        }
                        
                        Spacer(modifier = Modifier.weight(1f))
                        
                        BigActionButton(
                            text = "Scan Next Item",
                            onClick = { showScanner = true },
                            icon = Icons.Default.QrCodeScanner
                        )
                        
                        if (uiState.receivedItems.isNotEmpty()) {
                            Spacer(modifier = Modifier.height(12.dp))
                            BigActionButton(
                                text = "Proceed to Putaway",
                                onClick = { viewModel.proceedToPutaway() },
                                icon = Icons.Default.ArrowForward,
                                color = MaterialTheme.colorScheme.secondary
                            )
                        }
                    }
                    
                    GrnStep.SCAN_LOCATION -> {
                        Text(
                            "Select Location",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        
                        Text(
                            "Scan storage location for putaway",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        
                        Spacer(modifier = Modifier.weight(1f))
                        
                        BigActionButton(
                            text = "Scan Location",
                            onClick = { showScanner = true },
                            icon = Icons.Default.QrCodeScanner
                        )
                    }
                    
                    GrnStep.CONFIRM -> {
                        Text(
                            "Confirm Putaway",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        
                        InfoCard(title = "Summary") {
                            InfoRow("GRN", uiState.grnNumber ?: "-")
                            InfoRow("Items", "${uiState.receivedItems.size}")
                            InfoRow("Location", uiState.selectedLocation?.name ?: "-")
                        }
                        
                        Spacer(modifier = Modifier.weight(1f))
                        
                        BigActionButton(
                            text = "Complete Putaway",
                            onClick = {
                                viewModel.completePutaway()
                                onComplete()
                            },
                            icon = Icons.Default.CheckCircle
                        )
                    }
                }
                
                // Error message
                ErrorMessage(
                    message = uiState.error,
                    onDismiss = { viewModel.clearError() }
                )
            }
            
            // Loading
            LoadingOverlay(isLoading = uiState.isLoading)
        }
    }
}

enum class GrnStep {
    CREATE_GRN,
    SCAN_ITEM,
    SCAN_LOCATION,
    CONFIRM
}

