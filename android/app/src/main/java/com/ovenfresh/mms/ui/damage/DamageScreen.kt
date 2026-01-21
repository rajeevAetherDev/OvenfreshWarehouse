package com.ovenfresh.mms.ui.damage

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
 * Damage Report Screen
 * Scan item -> Enter quantity -> Enter reason -> Submit
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun DamageScreen(
    onBack: () -> Unit,
    viewModel: DamageViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(true) }
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.scanItem(barcode)
            },
            onClose = {
                showScanner = false
                if (uiState.scannedItem == null) onBack()
            },
            title = "Scan Damaged Item",
            hint = "Scan the damaged item barcode"
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { Text("Report Damage") },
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
                        containerColor = Error,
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
                if (uiState.scannedItem != null) {
                    val scan = uiState.scannedItem!!
                    
                    InfoCard(title = "Damaged Item") {
                        InfoRow("Item", scan.item.name)
                        InfoRow("Barcode", scan.lot.barcode)
                        InfoRow("Available", "${scan.inventory.totalAvailable} ${scan.inventory.uom}")
                    }
                    
                    QuantityInput(
                        value = uiState.quantity,
                        onValueChange = { viewModel.updateQuantity(it) },
                        uom = scan.item.uomBase,
                        label = "Damaged Quantity"
                    )
                    
                    OutlinedTextField(
                        value = uiState.reason,
                        onValueChange = { viewModel.updateReason(it) },
                        modifier = Modifier.fillMaxWidth(),
                        label = { Text("Reason for damage *") },
                        placeholder = { Text("e.g., Dropped, Expired, Water damage...") },
                        minLines = 3,
                        maxLines = 5
                    )
                    
                    Spacer(modifier = Modifier.weight(1f))
                    
                    BigActionButton(
                        text = "Report Damage",
                        onClick = { viewModel.submitDamage() },
                        icon = Icons.Default.Warning,
                        color = Error,
                        enabled = uiState.quantity.isNotBlank() && 
                                 uiState.reason.isNotBlank() && 
                                 !uiState.isLoading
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
                                Text("Damage reported successfully!", fontWeight = FontWeight.SemiBold)
                            }
                        }
                    }
                } else {
                    Column(
                        modifier = Modifier.fillMaxSize(),
                        verticalArrangement = Arrangement.Center,
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Icon(
                            Icons.Default.ReportProblem,
                            contentDescription = null,
                            modifier = Modifier.size(96.dp),
                            tint = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                        Spacer(modifier = Modifier.height(24.dp))
                        Text("Scan damaged item", style = MaterialTheme.typography.titleLarge)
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

