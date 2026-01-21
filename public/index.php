<?php
/**
 * OvenFresh MMS - API Entry Point
 * Factory-grade Bakery/Restaurant ERP (WMS + Production)
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Set timezone
date_default_timezone_set('UTC');

// Define base path
define('BASE_PATH', dirname(__DIR__));

// Load configuration
require_once BASE_PATH . '/src/Config/config.php';
Config::load();

// Set timezone from config
date_default_timezone_set(Config::get('APP_TIMEZONE', 'UTC'));

// Autoload classes (simple autoloader)
spl_autoload_register(function ($class) {
    $prefix = 'OvenFresh\\';
    $baseDir = BASE_PATH . '/src/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Load core files
require_once BASE_PATH . '/src/Router.php';
require_once BASE_PATH . '/src/Db/Database.php';
require_once BASE_PATH . '/src/Middleware/AuthMiddleware.php';

// Load services
require_once BASE_PATH . '/src/Services/BarcodeGenerator.php';
require_once BASE_PATH . '/src/Services/InventoryService.php';
require_once BASE_PATH . '/src/Services/ProductionService.php';

// Load controllers
require_once BASE_PATH . '/src/Controllers/BaseController.php';
require_once BASE_PATH . '/src/Controllers/AuthController.php';
require_once BASE_PATH . '/src/Controllers/MastersController.php';
require_once BASE_PATH . '/src/Controllers/InboundController.php';
require_once BASE_PATH . '/src/Controllers/InventoryController.php';
require_once BASE_PATH . '/src/Controllers/PickingController.php';
require_once BASE_PATH . '/src/Controllers/ProductionController.php';

use OvenFresh\Router;
use OvenFresh\Middleware\AuthMiddleware;
use OvenFresh\Controllers\AuthController;
use OvenFresh\Controllers\MastersController;
use OvenFresh\Controllers\InboundController;
use OvenFresh\Controllers\InventoryController;
use OvenFresh\Controllers\PickingController;
use OvenFresh\Controllers\ProductionController;

// Create router
$router = new Router();

// ============================================================================
// PUBLIC ROUTES (No Authentication)
// ============================================================================

// Health check
$router->get('/health', function() {
    return [
        'status' => 'ok',
        'timestamp' => date('c'),
        'version' => '1.0.0',
    ];
});

// API Info
$router->get('/', function() {
    return [
        'name' => 'OvenFresh MMS API',
        'version' => '1.0.0',
        'description' => 'Factory-grade Bakery/Restaurant ERP (WMS + Production)',
    ];
});

// ============================================================================
// AUTH ROUTES
// ============================================================================

$router->group('/v1/auth', function(Router $router) {
    // Login (public)
    $router->post('/login', AuthController::class . '@login');
});

// ============================================================================
// PROTECTED ROUTES (Require Authentication)
// ============================================================================

$router->group('/v1', function(Router $router) {
    
    // --------------------------------------------------------------------
    // AUTH (authenticated)
    // --------------------------------------------------------------------
    $router->get('/auth/me', AuthController::class . '@me');
    $router->post('/auth/logout', AuthController::class . '@logout');
    $router->post('/auth/change-password', AuthController::class . '@changePassword');
    
    // --------------------------------------------------------------------
    // USERS (admin only routes in controller)
    // --------------------------------------------------------------------
    $router->get('/users', AuthController::class . '@listUsers');
    $router->post('/users', AuthController::class . '@createUser');
    
    // --------------------------------------------------------------------
    // MASTERS
    // --------------------------------------------------------------------
    $router->get('/locations/tree', MastersController::class . '@locationsTree');
    $router->get('/locations', MastersController::class . '@locations');
    $router->get('/locations/{location_id}', MastersController::class . '@location');
    
    $router->get('/items', MastersController::class . '@items');
    $router->get('/items/{item_id}', MastersController::class . '@item');
    
    $router->get('/categories', MastersController::class . '@categories');
    
    $router->get('/stations', MastersController::class . '@stations');
    $router->get('/scales', MastersController::class . '@scales');
    
    $router->get('/recipes', MastersController::class . '@recipes');
    $router->get('/recipes/{recipe_id}', MastersController::class . '@recipe');
    
    // --------------------------------------------------------------------
    // INBOUND (GRN, QC, Putaway)
    // --------------------------------------------------------------------
    $router->post('/inbound/gate-receive', InboundController::class . '@gateReceive');
    $router->get('/inbound/grn', InboundController::class . '@listGrn');
    $router->get('/inbound/grn/{grn_id}', InboundController::class . '@getGrnDetails');
    $router->post('/inbound/grn/{grn_id}/lines', InboundController::class . '@addGrnLines');
    $router->post('/inbound/qc/submit', InboundController::class . '@submitQc');
    $router->post('/inbound/putaway', InboundController::class . '@putaway');
    
    // --------------------------------------------------------------------
    // INVENTORY
    // --------------------------------------------------------------------
    $router->post('/inventory/movements', InventoryController::class . '@movements');
    $router->get('/inventory/balance', InventoryController::class . '@balance');
    $router->get('/inventory/ledger', InventoryController::class . '@ledger');
    $router->get('/inventory/lot/{lot_id}', InventoryController::class . '@lotDetails');
    
    // --------------------------------------------------------------------
    // SCAN
    // --------------------------------------------------------------------
    $router->post('/scan/barcode', InventoryController::class . '@scanBarcode');
    
    // --------------------------------------------------------------------
    // TRACE
    // --------------------------------------------------------------------
    $router->get('/trace/lot/{lot_id}', InventoryController::class . '@traceLot');
    
    // --------------------------------------------------------------------
    // PICKING
    // --------------------------------------------------------------------
    $router->get('/picking/assignments', PickingController::class . '@assignments');
    $router->get('/picking/assignments/{assignment_id}', PickingController::class . '@assignmentDetails');
    $router->post('/picking/assignments', PickingController::class . '@createAssignment');
    $router->post('/picking/confirm', PickingController::class . '@confirm');
    
    // --------------------------------------------------------------------
    // PRODUCTION
    // --------------------------------------------------------------------
    $router->get('/production/orders', ProductionController::class . '@orders');
    $router->get('/production/orders/{order_id}', ProductionController::class . '@orderDetails');
    $router->get('/production/orders/{order_id}/dispense-sequence', ProductionController::class . '@dispenseSequence');
    $router->post('/production/orders', ProductionController::class . '@createOrder');
    
    $router->post('/production/dispense/start', ProductionController::class . '@dispenseStart');
    $router->post('/production/dispense/scan-ingredient', ProductionController::class . '@dispenseScanIngredient');
    $router->post('/production/dispense/record-weight', ProductionController::class . '@dispenseRecordWeight');
    
    $router->post('/production/complete', ProductionController::class . '@complete');
    
    $router->get('/production/scale-readings', ProductionController::class . '@scaleReadings');
    $router->get('/production/batch/{batch_id}/consumption', ProductionController::class . '@batchConsumption');
    $router->get('/production/batch/{batch_id}/outputs', ProductionController::class . '@batchOutputs');

}, [AuthMiddleware::class]);

// ============================================================================
// DISPATCH REQUEST
// ============================================================================

try {
    $router->dispatch();
} catch (\Exception $e) {
    // Final catch-all error handler
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    
    $response = [
        'error' => [
            'code' => 'INTERNAL_ERROR',
            'message' => $e->getMessage(),
        ]
    ];
    
    if (Config::isDebug()) {
        $response['error']['file'] = $e->getFile();
        $response['error']['line'] = $e->getLine();
        $response['error']['trace'] = explode("\n", $e->getTraceAsString());
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
}

