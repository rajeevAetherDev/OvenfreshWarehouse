package com.ovenfresh.mms.ui.picking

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

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun PickingScreen(
    assignmentId: Int? = null,
    onBack: () -> Unit,
    onSelectAssignment: (Int) -> Unit,
    viewModel: PickingViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(false) }
    
    LaunchedEffect(assignmentId) {
        if (assignmentId != null) {
            viewModel.loadAssignment(assignmentId)
        } else {
            viewModel.loadAssignments()
        }
    }
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.scanItem(barcode)
            },
            onClose = { showScanner = false },
            title = "Scan Item",
            hint = "Scan item to pick"
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { 
                        Text(
                            if (uiState.selectedAssignment != null) 
                                "Pick ${uiState.selectedAssignment?.assignmentNo}" 
                            else 
                                "Picking"
                        ) 
                    },
                    navigationIcon = {
                        IconButton(onClick = {
                            if (uiState.selectedAssignment != null) {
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
                        CircularProgressIndicator(modifier = Modifier.align(Alignment.Center))
                    }
                    uiState.selectedAssignment != null -> {
                        // Picking detail view
                        PickingDetailView(
                            uiState = uiState,
                            onScan = { showScanner = true },
                            onConfirm = { viewModel.confirmPick() }
                        )
                    }
                    else -> {
                        // Assignment list
                        AssignmentListView(
                            assignments = uiState.assignments,
                            onSelect = onSelectAssignment
                        )
                    }
                }
                
                ErrorMessage(
                    message = uiState.error,
                    onDismiss = { viewModel.clearError() },
                    modifier = Modifier.align(Alignment.TopCenter)
                )
            }
            
            LoadingOverlay(isLoading = uiState.isProcessing)
        }
    }
}

@Composable
private fun AssignmentListView(
    assignments: List<com.ovenfresh.mms.data.model.PickingAssignment>,
    onSelect: (Int) -> Unit
) {
    if (assignments.isEmpty()) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(32.dp),
            verticalArrangement = Arrangement.Center,
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Icon(
                Icons.Default.ShoppingCart,
                contentDescription = null,
                modifier = Modifier.size(96.dp),
                tint = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Spacer(modifier = Modifier.height(24.dp))
            Text("No picking assignments", style = MaterialTheme.typography.titleLarge)
            Text(
                "Assigned tasks will appear here",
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
            items(assignments) { assignment ->
                Card(onClick = { onSelect(assignment.assignmentId) }) {
                    Column(modifier = Modifier.padding(16.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween
                        ) {
                            Text(
                                assignment.assignmentNo,
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.Bold
                            )
                            AssistChip(
                                onClick = {},
                                label = { Text("${assignment.completedLines}/${assignment.totalLines}") }
                            )
                        }
                        Spacer(modifier = Modifier.height(8.dp))
                        Text(
                            "${assignment.totalLines - assignment.completedLines} items remaining",
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        assignment.dueAt?.let {
                            Text(
                                "Due: $it",
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun PickingDetailView(
    uiState: PickingUiState,
    onScan: () -> Unit,
    onConfirm: () -> Unit
) {
    val assignment = uiState.selectedAssignment ?: return
    val lines = uiState.lines
    val currentLine = lines.find { it.status == "PENDING" }
    
    Column(
        modifier = Modifier
            .fillMaxSize()
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        // Progress
        StepIndicator(
            currentStep = lines.count { it.status == "COMPLETED" },
            totalSteps = lines.size
        )
        
        if (currentLine != null) {
            // Current item to pick
            InfoCard(title = "Pick Item") {
                Text(
                    currentLine.itemName,
                    style = MaterialTheme.typography.headlineSmall,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(8.dp))
                InfoRow("Quantity", "${currentLine.requestedQty} ${currentLine.uom}")
                InfoRow("From", currentLine.fromLocationName)
                InfoRow("To", currentLine.toLocationName)
                currentLine.suggestedLotBarcode?.let {
                    Spacer(modifier = Modifier.height(8.dp))
                    Text(
                        "Suggested: $it",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
            
            if (uiState.scannedItem != null) {
                InfoCard(title = "Scanned") {
                    InfoRow("Barcode", uiState.scannedItem.lot.barcode)
                    InfoRow("Available", "${uiState.scannedItem.inventory.totalAvailable} ${uiState.scannedItem.item.uomBase}")
                }
                
                QuantityInput(
                    value = uiState.pickQuantity,
                    onValueChange = { /* viewModel.updatePickQty(it) */ },
                    uom = currentLine.uom,
                    label = "Pick Quantity"
                )
            }
            
            Spacer(modifier = Modifier.weight(1f))
            
            if (uiState.scannedItem == null) {
                BigActionButton(
                    text = "Scan Item",
                    onClick = onScan,
                    icon = Icons.Default.QrCodeScanner
                )
            } else {
                BigActionButton(
                    text = "Confirm Pick",
                    onClick = onConfirm,
                    icon = Icons.Default.CheckCircle
                )
            }
        } else {
            // All done
            Column(
                modifier = Modifier.fillMaxSize(),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Icon(
                    Icons.Default.CheckCircle,
                    contentDescription = null,
                    modifier = Modifier.size(96.dp),
                    tint = Success
                )
                Spacer(modifier = Modifier.height(24.dp))
                Text(
                    "All items picked!",
                    style = MaterialTheme.typography.headlineMedium,
                    fontWeight = FontWeight.Bold
                )
            }
        }
    }
}

