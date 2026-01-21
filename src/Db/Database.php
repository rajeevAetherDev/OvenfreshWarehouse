<?php
/**
 * OvenFresh MMS - Database Connection (PDO Singleton)
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Db;

use PDO;
use PDOException;
use Exception;

require_once __DIR__ . '/../Config/config.php';

class Database
{
    private static ?PDO $instance = null;
    private static int $transactionLevel = 0;

    /**
     * Get PDO instance (singleton)
     */
    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    /**
     * Establish database connection
     */
    private static function connect(): void
    {
        $config = \Config::database();

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$config['charset']} COLLATE {$config['charset']}_unicode_ci",
        ];

        try {
            self::$instance = new PDO(
                $dsn,
                $config['username'],
                $config['password'],
                $options
            );
        } catch (PDOException $e) {
            throw new Exception('Database connection failed: ' . $e->getMessage());
        }
    }

    /**
     * Begin a transaction (supports nested transactions via savepoints)
     */
    public static function beginTransaction(): bool
    {
        $pdo = self::getInstance();
        
        if (self::$transactionLevel === 0) {
            $result = $pdo->beginTransaction();
        } else {
            $pdo->exec('SAVEPOINT trans_' . self::$transactionLevel);
            $result = true;
        }
        
        self::$transactionLevel++;
        return $result;
    }

    /**
     * Commit transaction
     */
    public static function commit(): bool
    {
        $pdo = self::getInstance();
        self::$transactionLevel--;

        if (self::$transactionLevel === 0) {
            return $pdo->commit();
        }
        
        return true;
    }

    /**
     * Rollback transaction
     */
    public static function rollback(): bool
    {
        $pdo = self::getInstance();
        self::$transactionLevel--;

        if (self::$transactionLevel === 0) {
            return $pdo->rollBack();
        }
        
        $pdo->exec('ROLLBACK TO SAVEPOINT trans_' . self::$transactionLevel);
        return true;
    }

    /**
     * Execute a query and return all results
     */
    public static function query(string $sql, array $params = []): array
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Execute a query and return single row
     */
    public static function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Execute a query and return single value
     */
    public static function queryScalar(string $sql, array $params = [])
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * Execute an INSERT/UPDATE/DELETE and return affected rows
     */
    public static function execute(string $sql, array $params = []): int
    {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Get last inserted ID
     */
    public static function lastInsertId(): string
    {
        return self::getInstance()->lastInsertId();
    }

    /**
     * Check if currently in a transaction
     */
    public static function inTransaction(): bool
    {
        return self::$transactionLevel > 0;
    }

    /**
     * Reset connection (for testing)
     */
    public static function reset(): void
    {
        self::$instance = null;
        self::$transactionLevel = 0;
    }
}

