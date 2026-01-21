package com.ovenfresh.mms.ui.move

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
 * Move Stock Screen - Simple 3-step workflow
 * 1. Scan item
 * 2. Enter quantity
 * 3. Scan destination
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun MoveScreen(
    onBack: () -> Unit,
    viewModel: MoveViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(true) } // Scanner opens by default
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.handleScan(barcode)
            },
            onClose = {
                showScanner = false
                if (uiState.step == MoveStep.SCAN_ITEM && uiState.scannedItem == null) {
                    onBack()
                }
            },
            title = when (uiState.step) {
                MoveStep.SCAN_ITEM -> "Scan Item"
                MoveStep.SCAN_DESTINATION -> "Scan Destination"
                else -> "Scan"
            },
            hint = when (uiState.step) {
                MoveStep.SCAN_ITEM -> "Scan item to move"
                MoveStep.SCAN_DESTINATION -> "Scan destination location"
                else -> "Scan barcode"
            }
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { Text("Move Stock") },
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
                    totalSteps = MoveStep.values().size
                )
                
                Spacer(modifier = Modifier.height(8.dp))
                
                when (uiState.step) {
                    MoveStep.SCAN_ITEM -> {
                        if (uiState.scannedItem != null) {
                            val item = uiState.scannedItem!!
                            
                            InfoCard(title = "Item Scanned") {
                                InfoRow("Name", item.item.name)
                                InfoRow("Barcode", item.lot.barcode)
                                InfoRow("Available", "${item.inventory.totalAvailable} ${item.inventory.uom}")
                            }
                            
                            if (item.inventory.locations.isNotEmpty()) {
                                InfoCard(title = "Current Location") {
                                    item.inventory.locations.first().let { loc ->
                                        InfoRow("Location", loc.locationName)
                                        InfoRow("Code", loc.locationCode)
                                        InfoRow("Qty Here", "${loc.qtyAvailable} ${item.inventory.uom}")
                                    }
                                }
                            }
                            
                            Spacer(modifier = Modifier.height(8.dp))
                            
                            QuantityInput(
                                value = uiState.quantity,
                                onValueChange = { viewModel.updateQuantity(it) },
                                uom = item.item.uomBase,
                                label = "Quantity to Move"
                            )
                            
                            Spacer(modifier = Modifier.weight(1f))
                            
                            BigActionButton(
                                text = "Scan Destination",
                                onClick = { 
                                    if (viewModel.validateQuantity()) {
                                        showScanner = true
                                    }
                                },
                                icon = Icons.Default.ArrowForward,
                                enabled = uiState.quantity.isNotEmpty()
                            )
                        } else {
                            // Empty - scan first
                            Column(
                                modifier = Modifier.fillMaxSize(),
                                verticalArrangement = Arrangement.Center,
                                horizontalAlignment = Alignment.CenterHorizontally
                            ) {
                                Icon(
                                    imageVector = Icons.Default.SwapHoriz,
                                    contentDescription = null,
                                    modifier = Modifier.size(96.dp),
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                                Spacer(modifier = Modifier.height(24.dp))
                                Text(
                                    "Scan item to move",
                                    style = MaterialTheme.typography.titleLarge
                                )
                                Spacer(modifier = Modifier.height(24.dp))
                                BigActionButton(
                                    text = "Open Scanner",
                                    onClick = { showScanner = true },
                                    icon = Icons.Default.QrCodeScanner
                                )
                            }
                        }
                    }
                    
                    MoveStep.SCAN_DESTINATION -> {
                        Text(
                            "Scan Destination",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        
                        InfoCard(title = "Moving") {
                            InfoRow("Item", uiState.scannedItem?.item?.name ?: "-")
                            InfoRow("Quantity", "${uiState.quantity} ${uiState.scannedItem?.item?.uomBase ?: ""}")
                        }
                        
                        Spacer(modifier = Modifier.weight(1f))
                        
                        BigActionButton(
                            text = "Scan Location",
                            onClick = { showScanner = true },
                            icon = Icons.Default.QrCodeScanner
                        )
                    }
                    
                    MoveStep.CONFIRM -> {
                        Text(
                            "Confirm Move",
                            style = MaterialTheme.typography.headlineSmall,
                            fontWeight = FontWeight.Bold
                        )
                        
                        InfoCard(title = "Summary") {
                            InfoRow("Item", uiState.scannedItem?.item?.name ?: "-")
                            InfoRow("Quantity", "${uiState.quantity} ${uiState.scannedItem?.item?.uomBase ?: ""}")
                            Divider(modifier = Modifier.padding(vertical = 8.dp))
                            InfoRow("From", uiState.fromLocation?.name ?: "-")
                            InfoRow("To", uiState.toLocation?.name ?: "-")
                        }
                        
                        Spacer(modifier = Modifier.weight(1f))
                        
                        BigActionButton(
                            text = "Confirm Move",
                            onClick = { 
                                viewModel.confirmMove()
                            },
                            icon = Icons.Default.CheckCircle,
                            enabled = !uiState.isLoading
                        )
                    }
                    
                    MoveStep.COMPLETE -> {
                        Column(
                            modifier = Modifier.fillMaxSize(),
                            verticalArrangement = Arrangement.Center,
                            horizontalAlignment = Alignment.CenterHorizontally
                        ) {
                            Icon(
                                imageVector = Icons.Default.CheckCircle,
                                contentDescription = null,
                                modifier = Modifier.size(96.dp),
                                tint = MaterialTheme.colorScheme.primary
                            )
                            Spacer(modifier = Modifier.height(24.dp))
                            Text(
                                "Move Complete!",
                                style = MaterialTheme.typography.headlineMedium,
                                fontWeight = FontWeight.Bold
                            )
                            Spacer(modifier = Modifier.height(32.dp))
                            
                            BigActionButton(
                                text = "Move Another",
                                onClick = { viewModel.reset() },
                                icon = Icons.Default.Refresh
                            )
                            Spacer(modifier = Modifier.height(12.dp))
                            OutlinedButton(
                                onClick = onBack,
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .height(56.dp)
                            ) {
                                Text("Back to Home")
                            }
                        }
                    }
                }
                
                ErrorMessage(
                    message = uiState.error,
                    onDismiss = { viewModel.clearError() }
                )
            }
            
            LoadingOverlay(isLoading = uiState.isLoading)
        }
    }
}

enum class MoveStep {
    SCAN_ITEM,
    SCAN_DESTINATION,
    CONFIRM,
    COMPLETE
}

