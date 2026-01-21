package com.ovenfresh.mms.ui.detail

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
import com.ovenfresh.mms.ui.theme.*

/**
 * Detail Screen - View item/lot/location details
 * Scanner-first: automatically opens scanner if no initial barcode
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun DetailScreen(
    initialBarcode: String? = null,
    onBack: () -> Unit,
    viewModel: DetailViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(initialBarcode == null) }
    
    LaunchedEffect(initialBarcode) {
        if (initialBarcode != null) {
            viewModel.scanBarcode(initialBarcode)
        }
    }
    
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                viewModel.scanBarcode(barcode)
            },
            onClose = {
                showScanner = false
                if (uiState.scanResult == null) {
                    onBack()
                }
            },
            title = "Scan Item",
            hint = "Scan barcode to view details"
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = { Text("Item Details") },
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
                    uiState.scanResult != null -> {
                        val result = uiState.scanResult!!
                        
                        Column(
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(16.dp)
                                .verticalScroll(rememberScrollState()),
                            verticalArrangement = Arrangement.spacedBy(16.dp)
                        ) {
                            // Barcode Header
                            Card(
                                modifier = Modifier.fillMaxWidth(),
                                colors = CardDefaults.cardColors(
                                    containerColor = MaterialTheme.colorScheme.primaryContainer
                                )
                            ) {
                                Column(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .padding(20.dp),
                                    horizontalAlignment = Alignment.CenterHorizontally
                                ) {
                                    Icon(
                                        imageVector = Icons.Default.QrCode2,
                                        contentDescription = null,
                                        modifier = Modifier.size(48.dp),
                                        tint = MaterialTheme.colorScheme.primary
                                    )
                                    Spacer(modifier = Modifier.height(8.dp))
                                    Text(
                                        text = result.lot.barcode,
                                        style = MaterialTheme.typography.headlineSmall,
                                        fontWeight = FontWeight.Bold
                                    )
                                }
                            }
                            
                            // Item Info
                            InfoCard(title = "Item") {
                                InfoRow("Name", result.item.name)
                                InfoRow("SKU", result.item.sku)
                                InfoRow("Type", result.item.itemType)
                                InfoRow("UOM", result.item.uomBase)
                            }
                            
                            // Lot Info
                            InfoCard(title = "Lot") {
                                InfoRow("Vendor Lot", result.lot.vendorLot ?: "-")
                                InfoRow("Mfg Date", result.lot.mfgDate ?: "-")
                                InfoRow("Expiry", result.lot.expiryDate ?: "-")
                                
                                Spacer(modifier = Modifier.height(8.dp))
                                
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Text("QC Status", style = MaterialTheme.typography.bodyLarge)
                                    QcStatusBadge(status = result.lot.qcStatus)
                                }
                            }
                            
                            // Inventory
                            InfoCard(title = "Inventory") {
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    Text(
                                        "Total Available",
                                        style = MaterialTheme.typography.titleMedium
                                    )
                                    Text(
                                        "${result.inventory.totalAvailable} ${result.inventory.uom}",
                                        style = MaterialTheme.typography.headlineSmall,
                                        fontWeight = FontWeight.Bold,
                                        color = MaterialTheme.colorScheme.primary
                                    )
                                }
                                
                                if (result.inventory.locations.isNotEmpty()) {
                                    Spacer(modifier = Modifier.height(12.dp))
                                    Divider()
                                    Spacer(modifier = Modifier.height(12.dp))
                                    
                                    Text(
                                        "By Location",
                                        style = MaterialTheme.typography.titleSmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant
                                    )
                                    
                                    result.inventory.locations.forEach { loc ->
                                        Row(
                                            modifier = Modifier
                                                .fillMaxWidth()
                                                .padding(vertical = 8.dp),
                                            horizontalArrangement = Arrangement.SpaceBetween
                                        ) {
                                            Column {
                                                Text(
                                                    loc.locationName,
                                                    style = MaterialTheme.typography.bodyLarge,
                                                    fontWeight = FontWeight.Medium
                                                )
                                                Text(
                                                    loc.locationCode,
                                                    style = MaterialTheme.typography.bodySmall,
                                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                                )
                                            }
                                            Text(
                                                "${loc.qtyAvailable} ${result.inventory.uom}",
                                                style = MaterialTheme.typography.bodyLarge,
                                                fontWeight = FontWeight.SemiBold
                                            )
                                        }
                                    }
                                }
                            }
                            
                            // Warnings
                            if (result.flags.isExpired) {
                                Card(
                                    colors = CardDefaults.cardColors(
                                        containerColor = Error.copy(alpha = 0.1f)
                                    )
                                ) {
                                    Row(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .padding(16.dp),
                                        verticalAlignment = Alignment.CenterVertically
                                    ) {
                                        Icon(
                                            Icons.Default.Warning,
                                            contentDescription = null,
                                            tint = Error
                                        )
                                        Spacer(modifier = Modifier.width(12.dp))
                                        Text(
                                            "This lot has EXPIRED",
                                            color = Error,
                                            fontWeight = FontWeight.Bold
                                        )
                                    }
                                }
                            } else if (result.flags.daysToExpiry != null && result.flags.daysToExpiry <= 7) {
                                Card(
                                    colors = CardDefaults.cardColors(
                                        containerColor = Warning.copy(alpha = 0.1f)
                                    )
                                ) {
                                    Row(
                                        modifier = Modifier
                                            .fillMaxWidth()
                                            .padding(16.dp),
                                        verticalAlignment = Alignment.CenterVertically
                                    ) {
                                        Icon(
                                            Icons.Default.Schedule,
                                            contentDescription = null,
                                            tint = Warning
                                        )
                                        Spacer(modifier = Modifier.width(12.dp))
                                        Text(
                                            "Expires in ${result.flags.daysToExpiry} days",
                                            color = Warning,
                                            fontWeight = FontWeight.SemiBold
                                        )
                                    }
                                }
                            }
                            
                            Spacer(modifier = Modifier.height(16.dp))
                        }
                    }
                    else -> {
                        // Empty state
                        Column(
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(32.dp),
                            verticalArrangement = Arrangement.Center,
                            horizontalAlignment = Alignment.CenterHorizontally
                        ) {
                            Icon(
                                imageVector = Icons.Default.QrCodeScanner,
                                contentDescription = null,
                                modifier = Modifier.size(96.dp),
                                tint = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                            Spacer(modifier = Modifier.height(24.dp))
                            Text(
                                "Scan a barcode to view details",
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
                
                // Error
                ErrorMessage(
                    message = uiState.error,
                    onDismiss = { viewModel.clearError() },
                    modifier = Modifier.align(Alignment.TopCenter)
                )
            }
        }
    }
}

