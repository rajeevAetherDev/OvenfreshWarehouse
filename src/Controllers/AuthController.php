<?php
/**
 * OvenFresh MMS - Authentication Controller
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Controllers;

use OvenFresh\Db\Database;
use OvenFresh\ValidationException;
use OvenFresh\AuthenticationException;
use OvenFresh\Middleware\AuthMiddleware;

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Db/Database.php';
require_once __DIR__ . '/../Middleware/AuthMiddleware.php';

class AuthController extends BaseController
{
    /**
     * POST /v1/auth/login
     * Authenticate user and return JWT token
     */
    public function login(array $params, array $body): array
    {
        $this->validateRequired($body, ['username', 'password']);

        $username = $this->getString($body, 'username');
        $password = $this->getString($body, 'password');

        // Find user
        $user = Database::queryOne(
            "SELECT id, username, name, email, role, password_hash, is_active 
             FROM users WHERE username = ?",
            [$username]
        );

        if (!$user) {
            throw new AuthenticationException('Invalid username or password');
        }

        if (!$user['is_active']) {
            throw new AuthenticationException('User account is inactive');
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            throw new AuthenticationException('Invalid username or password');
        }

        // Generate JWT token
        $tokenData = AuthMiddleware::createToken($user);

        // Remove sensitive data
        unset($user['password_hash']);

        return [
            'success' => true,
            'token' => $tokenData['token'],
            'expires_in' => $tokenData['expires_in'],
            'expires_at' => $tokenData['expires_at'],
            'user' => [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ],
        ];
    }

    /**
     * GET /v1/auth/me
     * Get current authenticated user info
     */
    public function me(array $params, array $body): array
    {
        $user = $this->user();
        
        if (!$user) {
            throw new AuthenticationException('Not authenticated');
        }

        // Get full user details
        $userDetails = Database::queryOne(
            "SELECT id, username, name, email, role, is_active, created_at 
             FROM users WHERE id = ?",
            [$user['id']]
        );

        return $this->success([
            'id' => (int) $userDetails['id'],
            'username' => $userDetails['username'],
            'name' => $userDetails['name'],
            'email' => $userDetails['email'],
            'role' => $userDetails['role'],
            'created_at' => $userDetails['created_at'],
        ]);
    }

    /**
     * POST /v1/auth/logout
     * Logout (for session-based auth, or token blacklisting)
     */
    public function logout(array $params, array $body): array
    {
        // With JWT, logout is typically handled client-side by removing the token
        // For audit purposes, we could log the logout event
        
        $userId = $this->userId();
        
        if ($userId) {
            // Optional: Log logout event
            // Database::execute("INSERT INTO auth_logs ...");
        }

        return $this->success(null, 'Logged out successfully');
    }

    /**
     * POST /v1/auth/change-password
     * Change password for authenticated user
     */
    public function changePassword(array $params, array $body): array
    {
        $this->validateRequired($body, ['current_password', 'new_password']);

        $userId = $this->userId();
        $currentPassword = $this->getString($body, 'current_password');
        $newPassword = $this->getString($body, 'new_password');

        if (strlen($newPassword) < 8) {
            throw new ValidationException('New password must be at least 8 characters');
        }

        // Get current user
        $user = Database::queryOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [$userId]
        );

        // Verify current password
        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new AuthenticationException('Current password is incorrect');
        }

        // Update password
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        
        Database::execute(
            "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?",
            [$newHash, $userId]
        );

        return $this->success(null, 'Password changed successfully');
    }

    /**
     * GET /v1/users
     * List users (admin only)
     */
    public function listUsers(array $params, array $body): array
    {
        $this->requireRole('admin');

        $users = Database::query(
            "SELECT id, username, name, email, role, is_active, created_at, updated_at 
             FROM users 
             ORDER BY name ASC"
        );

        return $this->success($users);
    }

    /**
     * POST /v1/users
     * Create new user (admin only)
     */
    public function createUser(array $params, array $body): array
    {
        $this->requireRole('admin');
        $this->validateRequired($body, ['username', 'name', 'password', 'role']);

        $username = $this->getString($body, 'username');
        $name = $this->getString($body, 'name');
        $email = $this->getString($body, 'email');
        $password = $this->getString($body, 'password');
        $role = $this->getString($body, 'role');

        // Validate role
        $validRoles = ['admin', 'supervisor', 'operator', 'viewer'];
        if (!in_array($role, $validRoles)) {
            throw new ValidationException("Invalid role. Must be one of: " . implode(', ', $validRoles));
        }

        // Check username uniqueness
        $existing = Database::queryScalar(
            "SELECT COUNT(*) FROM users WHERE username = ?",
            [$username]
        );

        if ($existing > 0) {
            throw new ValidationException("Username '{$username}' already exists");
        }

        // Create user
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        Database::execute(
            "INSERT INTO users (username, name, email, role, password_hash, is_active) 
             VALUES (?, ?, ?, ?, ?, 1)",
            [$username, $name, $email, $role, $passwordHash]
        );

        $userId = (int) Database::lastInsertId();

        return $this->success([
            'id' => $userId,
            'username' => $username,
            'name' => $name,
            'email' => $email,
            'role' => $role,
        ], 'User created successfully');
    }
}

