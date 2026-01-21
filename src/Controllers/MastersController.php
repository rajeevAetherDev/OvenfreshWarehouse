<?php
/**
 * OvenFresh MMS - Masters Controller
 * Handles locations, items, categories, stations, etc.
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Controllers;

use OvenFresh\Db\Database;

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Db/Database.php';

class MastersController extends BaseController
{
    /**
     * GET /v1/locations/tree
     * Get locations as hierarchical tree
     */
    public function locationsTree(array $params, array $body): array
    {
        $locations = Database::query(
            "SELECT location_id, code, name, location_type, parent_id, path, is_active 
             FROM locations 
             WHERE is_active = 1 
             ORDER BY path, name"
        );

        // Build tree structure
        $tree = $this->buildTree($locations, null, 'location_id', 'parent_id');

        return $this->success([
            'tree' => $tree,
            'flat' => $locations,
        ]);
    }

    /**
     * GET /v1/locations
     * Get flat list of locations
     */
    public function locations(array $params, array $body): array
    {
        $type = $_GET['type'] ?? null;
        $activeOnly = ($_GET['active'] ?? '1') === '1';

        $where = [];
        $queryParams = [];

        if ($activeOnly) {
            $where[] = 'is_active = 1';
        }

        if ($type) {
            $where[] = 'location_type = ?';
            $queryParams[] = strtoupper($type);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $locations = Database::query(
            "SELECT location_id, code, name, location_type, parent_id, path, is_active 
             FROM locations {$whereClause}
             ORDER BY path, name",
            $queryParams
        );

        return $this->success($locations);
    }

    /**
     * GET /v1/locations/{location_id}
     * Get single location details
     */
    public function location(array $params, array $body): array
    {
        $locationId = (int) $params['location_id'];

        $location = Database::queryOne(
            "SELECT * FROM locations WHERE location_id = ?",
            [$locationId]
        );

        if (!$location) {
            throw new \OvenFresh\NotFoundException("Location {$locationId} not found");
        }

        // Get rules for this location
        $rules = Database::query(
            "SELECT lr.*, c.name as category_name, i.name as item_name, i.sku
             FROM location_rules lr
             LEFT JOIN categories c ON lr.category_id = c.category_id
             LEFT JOIN items i ON lr.item_id = i.item_id
             WHERE lr.location_id = ?",
            [$locationId]
        );

        $location['rules'] = $rules;

        return $this->success($location);
    }

    /**
     * GET /v1/items
     * Get list of items
     */
    public function items(array $params, array $body): array
    {
        $type = $_GET['type'] ?? null;
        $categoryId = $_GET['category_id'] ?? null;
        $activeOnly = ($_GET['active'] ?? '1') === '1';
        $search = $_GET['search'] ?? null;

        $where = [];
        $queryParams = [];

        if ($activeOnly) {
            $where[] = 'i.is_active = 1';
        }

        if ($type) {
            $where[] = 'i.item_type = ?';
            $queryParams[] = strtoupper($type);
        }

        if ($categoryId) {
            $where[] = 'i.category_id = ?';
            $queryParams[] = (int) $categoryId;
        }

        if ($search) {
            $where[] = '(i.name LIKE ? OR i.sku LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $queryParams[] = $searchTerm;
            $queryParams[] = $searchTerm;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $items = Database::query(
            "SELECT i.*, c.name as category_name 
             FROM items i
             LEFT JOIN categories c ON i.category_id = c.category_id
             {$whereClause}
             ORDER BY i.name",
            $queryParams
        );

        return $this->success($items);
    }

    /**
     * GET /v1/items/{item_id}
     * Get single item details
     */
    public function item(array $params, array $body): array
    {
        $itemId = (int) $params['item_id'];

        $item = Database::queryOne(
            "SELECT i.*, c.name as category_name 
             FROM items i
             LEFT JOIN categories c ON i.category_id = c.category_id
             WHERE i.item_id = ?",
            [$itemId]
        );

        if (!$item) {
            throw new \OvenFresh\NotFoundException("Item {$itemId} not found");
        }

        return $this->success($item);
    }

    /**
     * GET /v1/categories
     * Get list of categories
     */
    public function categories(array $params, array $body): array
    {
        $activeOnly = ($_GET['active'] ?? '1') === '1';

        $where = $activeOnly ? 'WHERE is_active = 1' : '';

        $categories = Database::query(
            "SELECT * FROM categories {$where} ORDER BY name"
        );

        return $this->success($categories);
    }

    /**
     * GET /v1/stations
     * Get list of stations
     */
    public function stations(array $params, array $body): array
    {
        $type = $_GET['type'] ?? null;
        $activeOnly = ($_GET['active'] ?? '1') === '1';

        $where = [];
        $queryParams = [];

        if ($activeOnly) {
            $where[] = 's.is_active = 1';
        }

        if ($type) {
            $where[] = 's.station_type = ?';
            $queryParams[] = strtoupper($type);
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $stations = Database::query(
            "SELECT s.*, l.name as location_name, l.code as location_code
             FROM stations s
             LEFT JOIN locations l ON s.location_id = l.location_id
             {$whereClause}
             ORDER BY s.name",
            $queryParams
        );

        return $this->success($stations);
    }

    /**
     * GET /v1/scales
     * Get list of scales
     */
    public function scales(array $params, array $body): array
    {
        $stationId = $_GET['station_id'] ?? null;
        $activeOnly = ($_GET['active'] ?? '1') === '1';

        $where = [];
        $queryParams = [];

        if ($activeOnly) {
            $where[] = 'sc.is_active = 1';
        }

        if ($stationId) {
            $where[] = 'sc.station_id = ?';
            $queryParams[] = (int) $stationId;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

        $scales = Database::query(
            "SELECT sc.*, s.name as station_name, s.code as station_code
             FROM scales sc
             LEFT JOIN stations s ON sc.station_id = s.station_id
             {$whereClause}
             ORDER BY sc.name",
            $queryParams
        );

        return $this->success($scales);
    }

    /**
     * GET /v1/recipes
     * Get list of recipes
     */
    public function recipes(array $params, array $body): array
    {
        $activeOnly = ($_GET['active'] ?? '1') === '1';

        $where = $activeOnly ? 'WHERE r.is_active = 1' : '';

        $recipes = Database::query(
            "SELECT r.*, i.name as output_item_name, i.sku as output_item_sku,
                    (SELECT COUNT(*) FROM recipe_versions WHERE recipe_id = r.recipe_id) as version_count,
                    (SELECT MAX(version_no) FROM recipe_versions WHERE recipe_id = r.recipe_id AND is_active = 1) as current_version
             FROM recipes r
             JOIN items i ON r.output_item_id = i.item_id
             {$where}
             ORDER BY r.name"
        );

        return $this->success($recipes);
    }

    /**
     * GET /v1/recipes/{recipe_id}
     * Get recipe with versions and ingredients
     */
    public function recipe(array $params, array $body): array
    {
        $recipeId = (int) $params['recipe_id'];

        $recipe = Database::queryOne(
            "SELECT r.*, i.name as output_item_name, i.sku as output_item_sku, i.uom_base as output_uom
             FROM recipes r
             JOIN items i ON r.output_item_id = i.item_id
             WHERE r.recipe_id = ?",
            [$recipeId]
        );

        if (!$recipe) {
            throw new \OvenFresh\NotFoundException("Recipe {$recipeId} not found");
        }

        // Get versions
        $versions = Database::query(
            "SELECT * FROM recipe_versions WHERE recipe_id = ? ORDER BY version_no DESC",
            [$recipeId]
        );

        // Get ingredients for active version
        $activeVersion = null;
        foreach ($versions as $v) {
            if ($v['is_active']) {
                $activeVersion = $v;
                break;
            }
        }

        $ingredients = [];
        if ($activeVersion) {
            $ingredients = Database::query(
                "SELECT ri.*, i.name as ingredient_name, i.sku as ingredient_sku, i.uom_base
                 FROM recipe_ingredients ri
                 JOIN items i ON ri.ingredient_item_id = i.item_id
                 WHERE ri.recipe_version_id = ?
                 ORDER BY ri.sequence_no",
                [$activeVersion['recipe_version_id']]
            );
        }

        $recipe['versions'] = $versions;
        $recipe['active_version'] = $activeVersion;
        $recipe['ingredients'] = $ingredients;

        return $this->success($recipe);
    }

    /**
     * Build hierarchical tree from flat list
     */
    private function buildTree(array $items, $parentId, string $idField, string $parentField): array
    {
        $tree = [];
        
        foreach ($items as $item) {
            if ($item[$parentField] == $parentId) {
                $children = $this->buildTree($items, $item[$idField], $idField, $parentField);
                if (!empty($children)) {
                    $item['children'] = $children;
                }
                $tree[] = $item;
            }
        }
        
        return $tree;
    }
}

