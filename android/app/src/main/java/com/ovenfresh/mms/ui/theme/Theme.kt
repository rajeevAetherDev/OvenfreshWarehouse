package com.ovenfresh.mms.ui.theme

import android.app.Activity
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.*
import androidx.compose.runtime.Composable
import androidx.compose.runtime.SideEffect
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.toArgb
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

// Warm Bakery Theme Colors
val Primary = Color(0xFFD84315)
val PrimaryDark = Color(0xFFBF360C)
val PrimaryLight = Color(0xFFFF6E40)
val OnPrimary = Color.White

val Secondary = Color(0xFFFFA726)
val SecondaryDark = Color(0xFFFB8C00)
val OnSecondary = Color.Black

val Background = Color(0xFFFFF8E1)
val Surface = Color.White
val OnBackground = Color(0xFF1B1B1B)
val OnSurface = Color(0xFF1B1B1B)

val Success = Color(0xFF4CAF50)
val Warning = Color(0xFFFF9800)
val Error = Color(0xFFF44336)
val Info = Color(0xFF2196F3)

// QC Status Colors
val QcPass = Color(0xFF4CAF50)
val QcFail = Color(0xFFF44336)
val QcHold = Color(0xFFFF9800)
val QcPending = Color(0xFF9E9E9E)

// Card Colors
val CardGrn = Color(0xFFE3F2FD)
val CardQuality = Color(0xFFF3E5F5)
val CardPicking = Color(0xFFE8F5E9)
val CardMove = Color(0xFFFFF3E0)
val CardDetail = Color(0xFFE0F7FA)
val CardPrepList = Color(0xFFFCE4EC)
val CardProduction = Color(0xFFFFF8E1)
val CardDamage = Color(0xFFFFEBEE)

private val LightColorScheme = lightColorScheme(
    primary = Primary,
    onPrimary = OnPrimary,
    primaryContainer = PrimaryLight,
    onPrimaryContainer = OnBackground,
    secondary = Secondary,
    onSecondary = OnSecondary,
    secondaryContainer = SecondaryDark,
    onSecondaryContainer = OnPrimary,
    background = Background,
    onBackground = OnBackground,
    surface = Surface,
    onSurface = OnSurface,
    error = Error,
    onError = OnPrimary,
)

@Composable
fun OvenFreshTheme(
    darkTheme: Boolean = false, // Always light for factory environment
    content: @Composable () -> Unit
) {
    val colorScheme = LightColorScheme
    
    val view = LocalView.current
    if (!view.isInEditMode) {
        SideEffect {
            val window = (view.context as Activity).window
            window.statusBarColor = PrimaryDark.toArgb()
            WindowCompat.getInsetsController(window, view).isAppearanceLightStatusBars = false
        }
    }

    MaterialTheme(
        colorScheme = colorScheme,
        typography = Typography,
        content = content
    )
}

