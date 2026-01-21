package com.ovenfresh.mms.ui.production

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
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
import com.ovenfresh.mms.ui.theme.*

/**
 * Production Screen - Batch dispensing with scale integration
 * Shows list of production orders, then step-by-step dispensing with weight capture
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ProductionScreen(
    orderId: Int? = null,
    onBack: () -> Unit,
    onSelectBatch: (Int) -> Unit,
    viewModel: ProductionViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(false) }
    
    LaunchedEffect(orderId) {
        if (orderId != null) {
            viewModel.loadDispenseSequence(orderId)
        } else {
            viewModel.loadOrders()
        }
    }
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.scanIngredient(barcode)
            },
            onClose = { showScanner = false },
            title = "Scan Ingredient",
            hint = "Scan the ingredient lot barcode"
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { 
                        Text(
                            if (uiState.selectedOrder != null) 
                                "Batch ${uiState.selectedOrder?.batchId}" 
                            else 
                                "Production"
                        ) 
                    },
                    navigationIcon = {
                        IconButton(onClick = {
                            if (uiState.selectedOrder != null) {
                                viewModel.backToList()
                            } else {
                                onBack()
                            }
                        }) {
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
            Box(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(paddingValues)
            ) {
                when {
                    uiState.isLoading -> {
                        CircularProgressIndicator(
                            modifier = Modifier.align(Alignment.Center)
                        )
                    }
                    uiState.dispenseSequence != null -> {
                        // Dispensing mode
                        DispenseView(
                            uiState = uiState,
                            onScanIngredient = { showScanner = true },
                            onRecordWeight = { viewModel.recordWeight() },
                            onComplete = { viewModel.completeBatch() },
                            viewModel = viewModel
                        )
                    }
                    else -> {
                        // Order list
                        OrderListView(
                            orders = uiState.orders,
                            onSelectOrder = { onSelectBatch(it.orderId) }
                        )
                    }
                }
                
                ErrorMessage(
                    message = uiState.error,
                    onDismiss = { viewModel.clearError() },
                    modifier = Modifier.align(Alignment.TopCenter)
                )
                
                SuccessMessage(
                    message = uiState.successMessage,
                    onDismiss = { viewModel.clearSuccess() },
                    modifier = Modifier.align(Alignment.TopCenter)
                )
            }
            
            LoadingOverlay(isLoading = uiState.isProcessing, message = "Processing...")
        }
    }
}

@Composable
private fun OrderListView(
    orders: List<com.ovenfresh.mms.data.model.ProductionOrder>,
    onSelectOrder: (com.ovenfresh.mms.data.model.ProductionOrder) -> Unit
) {
    if (orders.isEmpty()) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(32.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Icon(
                imageVector = Icons.Default.Blender,
                contentDescription = null,
                modifier = Modifier.size(96.dp),
                tint = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Spacer(modifier = Modifier.height(24.dp))
            Text(
                "No production orders",
                style = MaterialTheme.typography.titleLarge
            )
            Text(
                "Ready orders will appear here",
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    } else {
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(12.dp)
        ) {
            items(orders) { order ->
                Card(
                    onClick = { onSelectOrder(order) },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(
                        modifier = Modifier.padding(16.dp)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween
                        ) {
                            Text(
                                order.batchId,
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold
                            )
                            AssistChip(
                                onClick = {},
                                label = { Text(order.status) },
                                colors = AssistChipDefaults.assistChipColors(
                                    containerColor = when (order.status) {
                                        "READY" -> Success.copy(alpha = 0.2f)
                                        "IN_PROGRESS" -> Warning.copy(alpha = 0.2f)
                                        else -> MaterialTheme.colorScheme.surfaceVariant
                                    }
                                )
                            )
                        }
                        Spacer(modifier = Modifier.height(8.dp))
                        Text(
                            order.recipeName,
                            style = MaterialTheme.typography.bodyLarge
                        )
                        Text(
                            "${order.plannedQty} ${order.uom} of ${order.outputItemName}",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun DispenseView(
    uiState: ProductionUiState,
    onScanIngredient: () -> Unit,
    onRecordWeight: () -> Unit,
    onComplete: () -> Unit,
    viewModel: ProductionViewModel
) {
    val sequence = uiState.dispenseSequence ?: return
    val currentStep = sequence.sequence.find { it.isNext }
    
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        // Progress
        StepIndicator(
            currentStep = sequence.completedSteps,
            totalSteps = sequence.totalSteps
        )
        
        Text(
            "Step ${sequence.completedSteps + 1} of ${sequence.totalSteps}",
            style = MaterialTheme.typography.titleMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        
        if (currentStep != null) {
            // Current ingredient
            InfoCard(title = "Add Ingredient") {
                Text(
                    currentStep.ingredientName,
                    style = MaterialTheme.typography.headlineSmall,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(8.dp))
                InfoRow("Target", "${currentStep.targetQty} ${currentStep.uom}")
                InfoRow(
                    "Tolerance", 
                    "${currentStep.toleranceMin} - ${currentStep.toleranceMax} ${currentStep.uom}"
                )
                if (currentStep.isCritical) {
                    Spacer(modifier = Modifier.height(8.dp))
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        Icon(
                            Icons.Default.Warning,
                            contentDescription = null,
                            tint = Warning,
                            modifier = Modifier.size(20.dp)
                        )
                        Spacer(modifier = Modifier.width(8.dp))
                        Text(
                            "Critical ingredient - must be within tolerance",
                            style = MaterialTheme.typography.bodySmall,
                            color = Warning
                        )
                    }
                }
                currentStep.instructions?.let { instr ->
                    Spacer(modifier = Modifier.height(8.dp))
                    Text(
                        instr,
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
            
            // Scanned lot
            if (uiState.scannedLot != null) {
                InfoCard(title = "Scanned Lot") {
                    InfoRow("Barcode", uiState.scannedLot.barcode)
                    InfoRow("Lot", uiState.scannedLot.vendorLot ?: "-")
                    InfoRow("Available", "${uiState.scannedLot.availableQty}")
                }
            }
            
            // Weight display
            WeightDisplay(
                weight = uiState.currentWeight,
                uom = currentStep.uom,
                isStable = uiState.weightStable,
                targetMin = currentStep.toleranceMin,
                targetMax = currentStep.toleranceMax
            )
            
            Spacer(modifier = Modifier.weight(1f))
            
            // Actions
            when {
                uiState.scannedLot == null -> {
                    BigActionButton(
                        text = "Scan Ingredient",
                        onClick = onScanIngredient,
                        icon = Icons.Default.QrCodeScanner
                    )
                }
                uiState.currentWeight == null -> {
                    BigActionButton(
                        text = "Place on Scale",
                        onClick = { viewModel.readScale() },
                        icon = Icons.Default.Scale
                    )
                }
                else -> {
                    BigActionButton(
                        text = "Confirm Weight",
                        onClick = onRecordWeight,
                        icon = Icons.Default.CheckCircle,
                        color = if (uiState.withinTolerance) Success else Warning
                    )
                }
            }
        } else if (sequence.completedSteps >= sequence.totalSteps) {
            // All steps complete
            Column(
                modifier = Modifier.fillMaxSize(),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Icon(
                    imageVector = Icons.Default.CheckCircle,
                    contentDescription = null,
                    modifier = Modifier.size(96.dp),
                    tint = Success
                )
                Spacer(modifier = Modifier.height(24.dp))
                Text(
                    "All ingredients added!",
                    style = MaterialTheme.typography.headlineMedium,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(32.dp))
                BigActionButton(
                    text = "Complete Batch",
                    onClick = onComplete,
                    icon = Icons.Default.Done
                )
            }
        }
    }
}

