package com.ovenfresh.mms.ui.home

import androidx.compose.animation.*
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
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
import com.ovenfresh.mms.ui.common.BarcodeScanner
import com.ovenfresh.mms.ui.common.MenuCard
import com.ovenfresh.mms.ui.navigation.Screen
import com.ovenfresh.mms.ui.theme.*

/**
 * Home Screen - Role-based dashboard with scanner-first design
 * Tap anywhere to open scanner, or select a task
 */
@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(
    onNavigate: (Screen) -> Unit,
    onLogout: () -> Unit,
    onScanResult: (String) -> Unit,
    viewModel: HomeViewModel = hiltViewModel()
) {
    val uiState by viewModel.uiState.collectAsState()
    var showScanner by remember { mutableStateOf(false) }
    var showLogoutDialog by remember { mutableStateOf(false) }
    
    // Full-screen scanner overlay
    if (showScanner) {
        BarcodeScanner(
            onBarcodeScanned = { barcode ->
                showScanner = false
                onScanResult(barcode)
            },
            onClose = { showScanner = false },
            title = "Quick Scan",
            hint = "Scan any barcode to view details"
        )
    } else {
        Scaffold(
            topBar = {
                TopAppBar(
                    title = {
                        Column {
                            Text(
                                text = "Hello, ${uiState.user?.name?.split(" ")?.firstOrNull() ?: ""}",
                                style = MaterialTheme.typography.titleLarge,
                                fontWeight = FontWeight.Bold
                            )
                            Text(
                                text = uiState.user?.role?.replaceFirstChar { it.uppercase() } ?: "",
                                style = MaterialTheme.typography.bodyMedium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    },
                    actions = {
                        IconButton(onClick = { onNavigate(Screen.Settings) }) {
                            Icon(Icons.Default.Settings, contentDescription = "Settings")
                        }
                        IconButton(onClick = { showLogoutDialog = true }) {
                            Icon(Icons.Default.Logout, contentDescription = "Logout")
                        }
                    },
                    colors = TopAppBarDefaults.topAppBarColors(
                        containerColor = MaterialTheme.colorScheme.primary,
                        titleContentColor = Color.White,
                        actionIconContentColor = Color.White
                    )
                )
            }
        ) { paddingValues ->
            LazyColumn(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(paddingValues)
                    .padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                // Quick Scan Card - Prominent at top
                item {
                    Card(
                        modifier = Modifier
                            .fillMaxWidth()
                            .height(140.dp)
                            .clickable { showScanner = true },
                        shape = RoundedCornerShape(24.dp),
                        colors = CardDefaults.cardColors(
                            containerColor = MaterialTheme.colorScheme.primary
                        )
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(24.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Box(
                                modifier = Modifier
                                    .size(80.dp)
                                    .background(
                                        Color.White.copy(alpha = 0.2f),
                                        CircleShape
                                    ),
                                contentAlignment = Alignment.Center
                            ) {
                                Icon(
                                    imageVector = Icons.Default.QrCodeScanner,
                                    contentDescription = null,
                                    modifier = Modifier.size(48.dp),
                                    tint = Color.White
                                )
                            }
                            Spacer(modifier = Modifier.width(24.dp))
                            Column {
                                Text(
                                    text = "Tap to Scan",
                                    style = MaterialTheme.typography.headlineSmall,
                                    fontWeight = FontWeight.Bold,
                                    color = Color.White
                                )
                                Text(
                                    text = "Scan any barcode to start",
                                    style = MaterialTheme.typography.bodyLarge,
                                    color = Color.White.copy(alpha = 0.8f)
                                )
                            }
                        }
                    }
                }
                
                item {
                    Spacer(modifier = Modifier.height(8.dp))
                    Text(
                        text = "Quick Actions",
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                
                // Menu Cards based on user role
                val user = uiState.user
                
                // GRN - Receive Goods (all operators)
                if (user?.isOperator == true) {
                    item {
                        MenuCard(
                            title = "Receive Goods",
                            icon = Icons.Default.LocalShipping,
                            backgroundColor = CardGrn,
                            onClick = { onNavigate(Screen.Grn) }
                        )
                    }
                }
                
                // Quality Check (supervisors+)
                if (user?.isSupervisor == true) {
                    item {
                        MenuCard(
                            title = "Quality Check",
                            icon = Icons.Default.VerifiedUser,
                            backgroundColor = CardQuality,
                            onClick = { onNavigate(Screen.Quality) }
                        )
                    }
                }
                
                // Picking (all operators)
                if (user?.isOperator == true) {
                    item {
                        MenuCard(
                            title = "Pick Items",
                            icon = Icons.Default.ShoppingCart,
                            backgroundColor = CardPicking,
                            onClick = { onNavigate(Screen.Picking) },
                            badge = if (uiState.pendingPicks > 0) uiState.pendingPicks.toString() else null
                        )
                    }
                }
                
                // Move Stock (all operators)
                if (user?.isOperator == true) {
                    item {
                        MenuCard(
                            title = "Move Stock",
                            icon = Icons.Default.SwapHoriz,
                            backgroundColor = CardMove,
                            onClick = { onNavigate(Screen.Move) }
                        )
                    }
                }
                
                // View Details (all users)
                item {
                    MenuCard(
                        title = "View Details",
                        icon = Icons.Default.Search,
                        backgroundColor = CardDetail,
                        onClick = { onNavigate(Screen.Detail) }
                    )
                }
                
                // Prep List (kitchen/production)
                if (user?.isOperator == true) {
                    item {
                        MenuCard(
                            title = "Prep List",
                            icon = Icons.Default.RestaurantMenu,
                            backgroundColor = CardPrepList,
                            onClick = { onNavigate(Screen.PrepList) }
                        )
                    }
                }
                
                // Production (operators+)
                if (user?.isOperator == true) {
                    item {
                        MenuCard(
                            title = "Production",
                            icon = Icons.Default.Blender,
                            backgroundColor = CardProduction,
                            onClick = { onNavigate(Screen.Production) },
                            badge = if (uiState.pendingBatches > 0) uiState.pendingBatches.toString() else null
                        )
                    }
                }
                
                // Report Damage (all operators)
                if (user?.isOperator == true) {
                    item {
                        MenuCard(
                            title = "Report Damage",
                            icon = Icons.Default.ReportProblem,
                            backgroundColor = CardDamage,
                            onClick = { onNavigate(Screen.Damage) }
                        )
                    }
                }
                
                item {
                    Spacer(modifier = Modifier.height(24.dp))
                }
            }
        }
    }
    
    // Logout confirmation dialog
    if (showLogoutDialog) {
        AlertDialog(
            onDismissRequest = { showLogoutDialog = false },
            title = { Text("Logout") },
            text = { Text("Are you sure you want to logout?") },
            confirmButton = {
                TextButton(
                    onClick = {
                        showLogoutDialog = false
                        viewModel.logout()
                        onLogout()
                    }
                ) {
                    Text("Logout")
                }
            },
            dismissButton = {
                TextButton(onClick = { showLogoutDialog = false }) {
                    Text("Cancel")
                }
            }
        )
    }
}

