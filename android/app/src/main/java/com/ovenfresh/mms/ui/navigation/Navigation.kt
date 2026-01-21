package com.ovenfresh.mms.ui.navigation

import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.hilt.navigation.compose.hiltViewModel
import androidx.navigation.NavHostController
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument
import com.ovenfresh.mms.ui.damage.DamageScreen
import com.ovenfresh.mms.ui.detail.DetailScreen
import com.ovenfresh.mms.ui.grn.GrnScreen
import com.ovenfresh.mms.ui.home.HomeScreen
import com.ovenfresh.mms.ui.login.LoginScreen
import com.ovenfresh.mms.ui.login.LoginViewModel
import com.ovenfresh.mms.ui.move.MoveScreen
import com.ovenfresh.mms.ui.picking.PickingScreen
import com.ovenfresh.mms.ui.preplist.PrepListScreen
import com.ovenfresh.mms.ui.production.ProductionScreen
import com.ovenfresh.mms.ui.quality.QualityScreen
import com.ovenfresh.mms.ui.common.SettingsScreen

/**
 * Navigation routes
 */
sealed class Screen(val route: String) {
    object Login : Screen("login")
    object Home : Screen("home")
    object Grn : Screen("grn")
    object Quality : Screen("quality")
    object Picking : Screen("picking")
    object PickingDetail : Screen("picking/{assignmentId}") {
        fun createRoute(assignmentId: Int) = "picking/$assignmentId"
    }
    object Move : Screen("move")
    object Detail : Screen("detail?barcode={barcode}") {
        fun createRoute(barcode: String? = null) = if (barcode != null) "detail?barcode=$barcode" else "detail"
    }
    object PrepList : Screen("preplist")
    object Production : Screen("production")
    object ProductionBatch : Screen("production/{orderId}") {
        fun createRoute(orderId: Int) = "production/$orderId"
    }
    object Damage : Screen("damage")
    object Settings : Screen("settings")
}

@Composable
fun OvenFreshNavigation(
    navController: NavHostController = rememberNavController()
) {
    val loginViewModel: LoginViewModel = hiltViewModel()
    val isLoggedIn by loginViewModel.isLoggedIn.collectAsState()
    
    val startDestination = if (isLoggedIn) Screen.Home.route else Screen.Login.route
    
    NavHost(
        navController = navController,
        startDestination = startDestination
    ) {
        // Login
        composable(Screen.Login.route) {
            LoginScreen(
                onLoginSuccess = {
                    navController.navigate(Screen.Home.route) {
                        popUpTo(Screen.Login.route) { inclusive = true }
                    }
                }
            )
        }
        
        // Home
        composable(Screen.Home.route) {
            HomeScreen(
                onNavigate = { screen ->
                    navController.navigate(screen.route)
                },
                onLogout = {
                    navController.navigate(Screen.Login.route) {
                        popUpTo(Screen.Home.route) { inclusive = true }
                    }
                },
                onScanResult = { barcode ->
                    navController.navigate(Screen.Detail.createRoute(barcode))
                }
            )
        }
        
        // GRN - Receive Goods
        composable(Screen.Grn.route) {
            GrnScreen(
                onBack = { navController.popBackStack() },
                onComplete = { navController.popBackStack() }
            )
        }
        
        // Quality Check
        composable(Screen.Quality.route) {
            QualityScreen(
                onBack = { navController.popBackStack() }
            )
        }
        
        // Picking
        composable(Screen.Picking.route) {
            PickingScreen(
                onBack = { navController.popBackStack() },
                onSelectAssignment = { assignmentId ->
                    navController.navigate(Screen.PickingDetail.createRoute(assignmentId))
                }
            )
        }
        
        composable(
            route = Screen.PickingDetail.route,
            arguments = listOf(navArgument("assignmentId") { type = NavType.IntType })
        ) { backStackEntry ->
            val assignmentId = backStackEntry.arguments?.getInt("assignmentId") ?: return@composable
            PickingScreen(
                assignmentId = assignmentId,
                onBack = { navController.popBackStack() },
                onSelectAssignment = {}
            )
        }
        
        // Move Stock
        composable(Screen.Move.route) {
            MoveScreen(
                onBack = { navController.popBackStack() }
            )
        }
        
        // Detail / View
        composable(
            route = Screen.Detail.route,
            arguments = listOf(
                navArgument("barcode") { 
                    type = NavType.StringType
                    nullable = true
                    defaultValue = null
                }
            )
        ) { backStackEntry ->
            val barcode = backStackEntry.arguments?.getString("barcode")
            DetailScreen(
                initialBarcode = barcode,
                onBack = { navController.popBackStack() }
            )
        }
        
        // Prep List
        composable(Screen.PrepList.route) {
            PrepListScreen(
                onBack = { navController.popBackStack() },
                onSelectOrder = { orderId ->
                    navController.navigate(Screen.ProductionBatch.createRoute(orderId))
                }
            )
        }
        
        // Production
        composable(Screen.Production.route) {
            ProductionScreen(
                onBack = { navController.popBackStack() },
                onSelectBatch = { orderId ->
                    navController.navigate(Screen.ProductionBatch.createRoute(orderId))
                }
            )
        }
        
        composable(
            route = Screen.ProductionBatch.route,
            arguments = listOf(navArgument("orderId") { type = NavType.IntType })
        ) { backStackEntry ->
            val orderId = backStackEntry.arguments?.getInt("orderId") ?: return@composable
            ProductionScreen(
                orderId = orderId,
                onBack = { navController.popBackStack() },
                onSelectBatch = {}
            )
        }
        
        // Damage Report
        composable(Screen.Damage.route) {
            DamageScreen(
                onBack = { navController.popBackStack() }
            )
        }
        
        // Settings
        composable(Screen.Settings.route) {
            SettingsScreen(
                onBack = { navController.popBackStack() }
            )
        }
    }
}

