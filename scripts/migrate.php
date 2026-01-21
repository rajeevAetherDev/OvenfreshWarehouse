<?php
/**
 * OvenFresh MMS - Migration Helper Script
 * Run: php scripts/migrate.php
 */

declare(strict_types=1);

$basePath = dirname(__DIR__);
$migrationsPath = $basePath . '/migrations';

// Load config
require_once $basePath . '/src/Config/config.php';
Config::load();

$dbConfig = Config::database();

echo "OvenFresh MMS - Database Migration\n";
echo "===================================\n\n";

// Connect to MySQL (without database for initial creation)
try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;charset=%s',
        $dbConfig['host'],
        $dbConfig['port'],
        $dbConfig['charset']
    );
    
    $pdo = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    
    echo "✓ Connected to MySQL server\n";
    
} catch (PDOException $e) {
    echo "✗ Failed to connect to MySQL: " . $e->getMessage() . "\n";
    exit(1);
}

// Create database if not exists
$dbName = $dbConfig['database'];

try {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "✓ Database '{$dbName}' ready\n";
} catch (PDOException $e) {
    echo "✗ Failed to create database: " . $e->getMessage() . "\n";
    exit(1);
}

// Select database
$pdo->exec("USE `{$dbName}`");
echo "✓ Using database '{$dbName}'\n\n";

// Get migration files
$migrations = glob($migrationsPath . '/*.sql');
sort($migrations);

if (empty($migrations)) {
    echo "No migration files found in {$migrationsPath}\n";
    exit(0);
}

echo "Found " . count($migrations) . " migration file(s)\n\n";

// Run each migration
foreach ($migrations as $migrationFile) {
    $filename = basename($migrationFile);
    echo "Running: {$filename}... ";
    
    try {
        $sql = file_get_contents($migrationFile);
        
        // Split by semicolon but not within quotes
        // For simplicity, we'll just execute the whole file
        $pdo->exec($sql);
        
        echo "✓ Done\n";
        
    } catch (PDOException $e) {
        echo "✗ Failed\n";
        echo "  Error: " . $e->getMessage() . "\n";
        
        // Ask whether to continue
        echo "  Continue with remaining migrations? (y/n): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        
        if (trim($line) !== 'y') {
            echo "\nMigration aborted.\n";
            exit(1);
        }
    }
}

echo "\n===================================\n";
echo "Migration completed!\n\n";

// Show table counts
echo "Table summary:\n";
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    $count = $pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
    printf("  %-30s %d rows\n", $table, $count);
}

echo "\nDone!\n";

