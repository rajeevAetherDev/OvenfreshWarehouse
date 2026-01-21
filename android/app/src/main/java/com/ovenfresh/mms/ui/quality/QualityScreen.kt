package com.ovenfresh.mms.ui.quality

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
import com.ovenfresh.mms.ui.common.*
import com.ovenfresh.mms.ui.theme.*

/**
 * Quality Check Screen
 * Scan lot -> Set QC status (PASS/FAIL/HOLD) -> Submit
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun QualityScreen(
    onBack: () -> Unit,
    viewModel: QualityViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(true) }
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.scanLot(barcode)
            },
            onClose = {
                showScanner = false
                if (uiState.scannedLot == null) onBack()
            },
            title = "QC Scan",
            hint = "Scan lot barcode for quality check"
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { Text("Quality Check") },
                    navigationIcon = {
                        IconButton(onClick = onBack) {
                            Icon(Icons.Default.ArrowBack, contentDescription = "Back")
                        }
                    },
                    actions = {
                        IconButton(onClick = { showScanner = true }) {
                            Icon(Icons.Default.QrCodeScanner, contentDescription = "Scan")
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = MaterialTheme.colorScheme.primary,
                        titleContentColor = Color.White,
                        navigationIconContentColor = Color.White,
                        actionIconContentColor = Color.White
                    )
                )
            }
        ) { paddingValues ->
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(paddingValues)
                    .padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(16.dp)
            ) {
                if (uiState.scannedLot != null) {
                    val scan = uiState.scannedLot!!
                    
                    InfoCard(title = "Lot Details") {
                        InfoRow("Item", scan.item.name)
                        InfoRow("Barcode", scan.lot.barcode)
                        InfoRow("Vendor Lot", scan.lot.vendorLot ?: "-")
                        InfoRow("Expiry", scan.lot.expiryDate ?: "-")
                        Spacer(modifier = Modifier.height(8.dp))
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Text("Current Status", style = MaterialTheme.typography.bodyLarge)
                            QcStatusBadge(status = scan.lot.qcStatus)
                        }
                    }
                    
                    Text(
                        "Set QC Result",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold
                    )
                    
                    // QC Buttons - Large and clear
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Button(
                            onClick = { viewModel.setQcStatus("PASS") },
                            modifier = Modifier
                                .weight(1f)
                                .height(80.dp),
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (uiState.selectedStatus == "PASS") 
                                    QcPass else QcPass.copy(alpha = 0.3f)
                            )
                        ) {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(Icons.Default.CheckCircle, contentDescription = null)
                                Text("PASS", fontWeight = FontWeight.Bold)
                            }
                        }
                        
                        Button(
                            onClick = { viewModel.setQcStatus("FAIL") },
                            modifier = Modifier
                                .weight(1f)
                                .height(80.dp),
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (uiState.selectedStatus == "FAIL") 
                                    QcFail else QcFail.copy(alpha = 0.3f)
                            )
                        ) {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(Icons.Default.Cancel, contentDescription = null)
                                Text("FAIL", fontWeight = FontWeight.Bold)
                            }
                        }
                        
                        Button(
                            onClick = { viewModel.setQcStatus("HOLD") },
                            modifier = Modifier
                                .weight(1f)
                                .height(80.dp),
                            colors = ButtonDefaults.buttonColors(
                                containerColor = if (uiState.selectedStatus == "HOLD") 
                                    QcHold else QcHold.copy(alpha = 0.3f)
                            )
                        ) {
                            Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                Icon(Icons.Default.Pause, contentDescription = null)
                                Text("HOLD", fontWeight = FontWeight.Bold)
                            }
                        }
                    }
                    
                    OutlinedTextField(
                        value = uiState.notes,
                        onValueChange = { viewModel.updateNotes(it) },
                        modifier = Modifier.fillMaxWidth(),
                        label = { Text("Notes (optional)") },
                        minLines = 3,
                        maxLines = 5
                    )
                    
                    Spacer(modifier = Modifier.weight(1f))
                    
                    BigActionButton(
                        text = "Submit QC Result",
                        onClick = { viewModel.submitQc() },
                        icon = Icons.Default.Send,
                        enabled = uiState.selectedStatus != null && !uiState.isLoading
                    )
                    
                    if (uiState.success) {
                        Card(
                            colors = CardDefaults.cardColors(containerColor = Success.copy(alpha = 0.2f))
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .padding(16.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Icon(Icons.Default.CheckCircle, contentDescription = null, tint = Success)
                                Spacer(modifier = Modifier.width(12.dp))
                                Text("QC submitted successfully!", fontWeight = FontWeight.SemiBold)
                            }
                        }
                    }
                } else {
                    // Empty state
                    Column(
                        modifier = Modifier.fillMaxSize(),
                        verticalArrangement = Arrangement.Center,
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Icon(
                            Icons.Default.VerifiedUser,
                            contentDescription = null,
                            modifier = Modifier.size(96.dp),
                            tint = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Spacer(modifier = Modifier.height(24.dp))
                        Text("Scan a lot for QC", style = MaterialTheme.typography.titleLarge)
                        Spacer(modifier = Modifier.height(24.dp))
                        BigActionButton(
                            text = "Open Scanner",
                            onClick = { showScanner = true },
                            icon = Icons.Default.QrCodeScanner
                        )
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

