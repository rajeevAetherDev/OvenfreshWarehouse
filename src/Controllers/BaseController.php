<?php
/**
 * OvenFresh MMS - Base Controller
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Controllers;

use OvenFresh\ValidationException;
use OvenFresh\Middleware\AuthMiddleware;

abstract class BaseController
{
    /**
     * Validate required fields in request body
     */
    protected function validateRequired(array $body, array $fields): void
    {
        $missing = [];
        
        foreach ($fields as $field) {
            if (!isset($body[$field]) || (is_string($body[$field]) && trim($body[$field]) === '')) {
                $missing[] = $field;
            }
        }

        if (!empty($missing)) {
            throw new ValidationException(
                'Missing required fields: ' . implode(', ', $missing)
            );
        }
    }

    /**
     * Get authenticated user
     */
    protected function user(): ?array
    {
        return AuthMiddleware::user();
    }

    /**
     * Get authenticated user ID
     */
    protected function userId(): ?int
    {
        return AuthMiddleware::userId();
    }

    /**
     * Check if user has role
     */
    protected function hasRole(string $role): bool
    {
        return AuthMiddleware::hasRole($role);
    }

    /**
     * Require specific role
     */
    protected function requireRole(string $role): void
    {
        AuthMiddleware::requireRole($role);
    }

    /**
     * Get integer from input with default
     */
    protected function getInt(array $input, string $key, ?int $default = null): ?int
    {
        if (!isset($input[$key])) {
            return $default;
        }
        return (int) $input[$key];
    }

    /**
     * Get float from input with default
     */
    protected function getFloat(array $input, string $key, ?float $default = null): ?float
    {
        if (!isset($input[$key])) {
            return $default;
        }
        return (float) $input[$key];
    }

    /**
     * Get string from input with default
     */
    protected function getString(array $input, string $key, ?string $default = null): ?string
    {
        if (!isset($input[$key])) {
            return $default;
        }
        return trim((string) $input[$key]);
    }

    /**
     * Get boolean from input with default
     */
    protected function getBool(array $input, string $key, bool $default = false): bool
    {
        if (!isset($input[$key])) {
            return $default;
        }
        
        $value = $input[$key];
        
        if (is_bool($value)) {
            return $value;
        }
        
        if (is_string($value)) {
            return in_array(strtolower($value), ['true', '1', 'yes', 'on']);
        }
        
        return (bool) $value;
    }

    /**
     * Get array from input with default
     */
    protected function getArray(array $input, string $key, array $default = []): array
    {
        if (!isset($input[$key]) || !is_array($input[$key])) {
            return $default;
        }
        return $input[$key];
    }

    /**
     * Format success response
     */
    protected function success($data = null, string $message = null): array
    {
        $response = ['success' => true];
        
        if ($message !== null) {
            $response['message'] = $message;
        }
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        return $response;
    }

    /**
     * Format pagination response
     */
    protected function paginate(array $items, int $total, int $page, int $perPage): array
    {
        return [
            'success' => true,
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ];
    }
}

