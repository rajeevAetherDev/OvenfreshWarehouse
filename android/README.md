# OvenFresh MMS - Android App

A factory-grade mobile app for bakery/restaurant warehouse and production management.

## Features

### 🔐 Login
- JWT-based authentication
- Role-based access (Admin, Supervisor, Operator, Viewer)
- Secure token storage

### 📦 Receive Goods (GRN)
- Create Goods Received Notes
- Scan items to receive
- Enter quantities
- Putaway to storage locations

### ✅ Quality Check
- Scan lot barcodes
- Set QC status: PASS / FAIL / HOLD
- Add notes

### 🛒 Picking
- View assigned picking tasks
- Step-by-step guided picking
- Scan to confirm picks
- FEFO (First Expiry First Out) suggestions

### 🔄 Move Stock
- Scan item to move
- Enter quantity
- Scan destination location
- Automatic inventory update

### 🔍 View Details
- Scan any barcode
- View item info, lot details, inventory
- Check QC status and expiry

### 📋 Chef's Prep List
- View today's production orders
- Priority-sorted list
- Quick access to production

### 🏭 Production
- Select production batch
- Step-by-step ingredient dispensing
- Scale integration for weight capture
- Tolerance validation
- Complete batch and create output lots

### ⚠️ Report Damage
- Scan damaged items
- Enter quantity and reason
- Automatic inventory adjustment

### ⚙️ Settings
- Configure API server URL
- Configure printer IP (ZPL/Zebra compatible)
- Configure scale IP
- Test connections

## Design Philosophy

### Scanner-First
- Scanner opens automatically when entering screens
- Tap anywhere on home to quick-scan

### Minimum Buttons
- Large, clear action buttons
- Step-by-step workflows
- Role-based menu hiding

### Factory-Ready
- Large fonts for visibility
- High contrast colors
- Works with gloves

## Hardware Integration

### Barcode Scanners
- Uses device camera with ML Kit
- Auto-focus and flash support
- Works with 1D and 2D barcodes

### Label Printers (TCP/IP)
- Supports ZPL-compatible printers (Zebra, TSC, etc.)
- Default port: 9100
- Auto-prints lot labels, batch labels

### Weighing Scales (TCP/IP)
- Supports standard industrial scale protocols
- Default port: 4001
- Real-time weight display
- Tolerance validation

## Tech Stack

- **Language**: Kotlin
- **UI**: Jetpack Compose + Material 3
- **Architecture**: MVVM + Clean Architecture
- **DI**: Hilt
- **Networking**: Retrofit + OkHttp
- **Barcode**: CameraX + ML Kit
- **Min SDK**: 26 (Android 8.0)
- **Target SDK**: 34 (Android 14)

## Project Structure

```
app/src/main/java/com/ovenfresh/mms/
├── OvenFreshApp.kt           # Application class
├── MainActivity.kt           # Single activity
├── data/
│   ├── api/ApiService.kt     # Retrofit API interface
│   ├── local/SessionManager.kt # Secure preferences
│   └── model/Models.kt       # Data classes
├── di/
│   ├── NetworkModule.kt      # Retrofit DI
│   └── AppModule.kt          # App DI
├── hardware/
│   ├── HardwareManager.kt    # Central hardware manager
│   ├── ScaleClient.kt        # TCP scale client
│   └── PrinterClient.kt      # TCP printer client
└── ui/
    ├── navigation/Navigation.kt
    ├── theme/Theme.kt
    ├── common/               # Shared components
    ├── login/
    ├── home/
    ├── grn/
    ├── quality/
    ├── picking/
    ├── move/
    ├── detail/
    ├── preplist/
    ├── production/
    └── damage/
```

## Building

### Requirements
- Android Studio Hedgehog or later
- JDK 17
- Android SDK 34

### Steps

1. Clone the repository
2. Open `android/` folder in Android Studio
3. Wait for Gradle sync
4. Update API URL in `app/build.gradle.kts`:
   ```kotlin
   buildConfigField("String", "API_BASE_URL", "\"http://YOUR_SERVER:8080/v1/\"")
   ```
5. Build and run

### Debug APK
```bash
cd android
./gradlew assembleDebug
# APK at: app/build/outputs/apk/debug/app-debug.apk
```

### Release APK
```bash
cd android
./gradlew assembleRelease
```

## Configuration

### First Run
1. Open app
2. Go to Settings (gear icon)
3. Enter server URL: `http://YOUR_SERVER:8080/v1/`
4. Enter printer IP if using label printer
5. Enter scale IP if using digital scale
6. Save settings
7. Login with your credentials

### Default Login (from seed data)
- Username: `admin`
- Password: `admin123`

## Permissions

The app requires:
- **Camera**: For barcode scanning
- **Internet**: For API communication
- **Vibrate**: For scan feedback

## Troubleshooting

### Scanner not working
- Grant camera permission in device settings
- Ensure adequate lighting
- Clean camera lens

### Can't connect to server
- Check server URL in settings
- Ensure device is on same network
- Check firewall settings

### Printer not printing
- Verify printer IP is correct
- Ensure printer is powered on
- Check printer is on same network
- Try "Test Print" in settings

### Scale not reading
- Verify scale IP is correct
- Ensure scale is powered on and in remote mode
- Check scale protocol compatibility

## API Requirements

This app requires the OvenFresh MMS PHP API backend. See the main project README for setup instructions.

## License

Proprietary - OvenFresh MMS

