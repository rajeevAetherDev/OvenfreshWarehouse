<?php
/**
 * PHPUnit Bootstrap
 * Loads only the autoloader, not the actual application
 */

// Autoload
require_once __DIR__ . '/../vendor/autoload.php';

// Set testing environment
define('TESTING', true);
