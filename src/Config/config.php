<?php
/**
 * OvenFresh MMS - Configuration Loader
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

class Config
{
    private static ?array $config = null;
    private static string $envPath = '';

    /**
     * Load configuration from .env file
     */
    public static function load(string $envPath = null): void
    {
        self::$envPath = $envPath ?? dirname(__DIR__, 2) . '/.env';
        self::$config = [];

        if (file_exists(self::$envPath)) {
            $lines = file(self::$envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                // Skip comments
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }

                // Parse key=value
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);

                    // Remove quotes
                    if (preg_match('/^(["\'])(.*)\\1$/', $value, $matches)) {
                        $value = $matches[2];
                    }

                    self::$config[$key] = $value;
                    
                    // Also set in environment
                    if (!getenv($key)) {
                        putenv("$key=$value");
                    }
                }
            }
        }

        // Set defaults if not specified
        self::setDefaults();
    }

    /**
     * Set default values for missing config
     */
    private static function setDefaults(): void
    {
        $defaults = [
            'APP_ENV' => 'development',
            'APP_DEBUG' => 'true',
            'APP_TIMEZONE' => 'UTC',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '3306',
            'DB_CHARSET' => 'utf8mb4',
            'JWT_ALGORITHM' => 'HS256',
            'JWT_EXPIRES_IN' => '86400',
            'BARCODE_PREFIX' => 'OF',
            'BARCODE_DATE_FORMAT' => 'Ymd',
            'API_RATE_LIMIT' => '100',
            'API_RATE_WINDOW' => '60',
            'LOG_LEVEL' => 'debug',
        ];

        foreach ($defaults as $key => $value) {
            if (!isset(self::$config[$key])) {
                self::$config[$key] = $value;
            }
        }
    }

    /**
     * Get a configuration value
     */
    public static function get(string $key, $default = null)
    {
        if (self::$config === null) {
            self::load();
        }

        return self::$config[$key] ?? $default;
    }

    /**
     * Get database configuration array
     */
    public static function database(): array
    {
        return [
            'host' => self::get('DB_HOST', '127.0.0.1'),
            'port' => (int) self::get('DB_PORT', '3306'),
            'database' => self::get('DB_DATABASE', 'ovenfresh_mms'),
            'username' => self::get('DB_USERNAME', 'root'),
            'password' => self::get('DB_PASSWORD', ''),
            'charset' => self::get('DB_CHARSET', 'utf8mb4'),
        ];
    }

    /**
     * Get JWT configuration array
     */
    public static function jwt(): array
    {
        return [
            'secret' => self::get('JWT_SECRET', ''),
            'algorithm' => self::get('JWT_ALGORITHM', 'HS256'),
            'expires_in' => (int) self::get('JWT_EXPIRES_IN', '86400'),
        ];
    }

    /**
     * Get barcode configuration array
     */
    public static function barcode(): array
    {
        return [
            'prefix' => self::get('BARCODE_PREFIX', 'OF'),
            'date_format' => self::get('BARCODE_DATE_FORMAT', 'Ymd'),
        ];
    }

    /**
     * Check if debug mode is enabled
     */
    public static function isDebug(): bool
    {
        return self::get('APP_DEBUG', 'false') === 'true';
    }

    /**
     * Get application environment
     */
    public static function environment(): string
    {
        return self::get('APP_ENV', 'development');
    }
}

