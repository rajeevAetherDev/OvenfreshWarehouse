<?php
/**
 * OvenFresh MMS - Base Model Helper
 * Simple active record pattern for common operations
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Models;

use OvenFresh\Db\Database;

abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';

    /**
     * Find a record by primary key
     */
    public static function find(int $id): ?array
    {
        return Database::queryOne(
            "SELECT * FROM " . static::$table . " WHERE " . static::$primaryKey . " = ?",
            [$id]
        );
    }

    /**
     * Find all records
     */
    public static function all(array $orderBy = []): array
    {
        $sql = "SELECT * FROM " . static::$table;
        
        if (!empty($orderBy)) {
            $sql .= " ORDER BY " . implode(', ', $orderBy);
        }
        
        return Database::query($sql);
    }

    /**
     * Find records by conditions
     */
    public static function where(array $conditions, array $orderBy = []): array
    {
        $where = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            if ($value === null) {
                $where[] = "{$field} IS NULL";
            } else {
                $where[] = "{$field} = ?";
                $params[] = $value;
            }
        }
        
        $sql = "SELECT * FROM " . static::$table . " WHERE " . implode(' AND ', $where);
        
        if (!empty($orderBy)) {
            $sql .= " ORDER BY " . implode(', ', $orderBy);
        }
        
        return Database::query($sql, $params);
    }

    /**
     * Find first record by conditions
     */
    public static function whereFirst(array $conditions): ?array
    {
        $results = static::where($conditions);
        return $results[0] ?? null;
    }

    /**
     * Insert a new record
     */
    public static function insert(array $data): int
    {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');
        
        $sql = sprintf(
            "INSERT INTO %s (%s) VALUES (%s)",
            static::$table,
            implode(', ', $fields),
            implode(', ', $placeholders)
        );
        
        Database::execute($sql, array_values($data));
        
        return (int) Database::lastInsertId();
    }

    /**
     * Update a record by primary key
     */
    public static function update(int $id, array $data): int
    {
        $sets = [];
        $params = [];
        
        foreach ($data as $field => $value) {
            $sets[] = "{$field} = ?";
            $params[] = $value;
        }
        
        $params[] = $id;
        
        $sql = sprintf(
            "UPDATE %s SET %s WHERE %s = ?",
            static::$table,
            implode(', ', $sets),
            static::$primaryKey
        );
        
        return Database::execute($sql, $params);
    }

    /**
     * Delete a record by primary key
     */
    public static function delete(int $id): int
    {
        return Database::execute(
            "DELETE FROM " . static::$table . " WHERE " . static::$primaryKey . " = ?",
            [$id]
        );
    }

    /**
     * Count records with optional conditions
     */
    public static function count(array $conditions = []): int
    {
        if (empty($conditions)) {
            return (int) Database::queryScalar("SELECT COUNT(*) FROM " . static::$table);
        }
        
        $where = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            if ($value === null) {
                $where[] = "{$field} IS NULL";
            } else {
                $where[] = "{$field} = ?";
                $params[] = $value;
            }
        }
        
        return (int) Database::queryScalar(
            "SELECT COUNT(*) FROM " . static::$table . " WHERE " . implode(' AND ', $where),
            $params
        );
    }

    /**
     * Check if a record exists
     */
    public static function exists(int $id): bool
    {
        return static::count([static::$primaryKey => $id]) > 0;
    }
}

// Concrete model classes

class User extends Model
{
    protected static string $table = 'users';
    protected static string $primaryKey = 'id';
}

class Item extends Model
{
    protected static string $table = 'items';
    protected static string $primaryKey = 'item_id';
}

class Location extends Model
{
    protected static string $table = 'locations';
    protected static string $primaryKey = 'location_id';
}

class Lot extends Model
{
    protected static string $table = 'lots';
    protected static string $primaryKey = 'lot_id';
}

class Category extends Model
{
    protected static string $table = 'categories';
    protected static string $primaryKey = 'category_id';
}

class Recipe extends Model
{
    protected static string $table = 'recipes';
    protected static string $primaryKey = 'recipe_id';
}

class ProductionOrder extends Model
{
    protected static string $table = 'production_orders';
    protected static string $primaryKey = 'order_id';
}

class GrnHeader extends Model
{
    protected static string $table = 'grn_headers';
    protected static string $primaryKey = 'grn_id';
}

class PickingAssignment extends Model
{
    protected static string $table = 'picking_assignments';
    protected static string $primaryKey = 'assignment_id';
}

