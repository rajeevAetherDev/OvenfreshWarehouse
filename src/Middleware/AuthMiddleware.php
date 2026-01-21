<?php
/**
 * OvenFresh MMS - JWT Authentication Middleware
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Middleware;

use OvenFresh\AuthenticationException;
use OvenFresh\Db\Database;

require_once __DIR__ . '/../Router.php';
require_once __DIR__ . '/../Db/Database.php';

class AuthMiddleware
{
    private const HMAC_ALGO = 'sha256';
    
    /**
     * Handle the middleware
     */
    public function handle(callable $next): void
    {
        $token = $this->extractToken();
        
        if (!$token) {
            throw new AuthenticationException('Missing or invalid Authorization header');
        }

        $payload = $this->verifyToken($token);
        
        if (!$payload) {
            throw new AuthenticationException('Invalid or expired token');
        }

        // Verify user is still active
        $user = $this->validateUser($payload['sub']);
        
        if (!$user) {
            throw new AuthenticationException('User account is inactive or not found');
        }

        // Store authenticated user in global context
        $GLOBALS['auth_user'] = $user;
        $GLOBALS['auth_token'] = $token;

        $next();
    }

    /**
     * Extract token from Authorization header
     */
    private function extractToken(): ?string
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        
        // Check for Bearer token
        if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Verify JWT token
     */
    private function verifyToken(string $token): ?array
    {
        $parts = explode('.', $token);
        
        if (count($parts) !== 3) {
            return null;
        }

        list($headerB64, $payloadB64, $signatureB64) = $parts;

        // Verify signature
        $jwtConfig = \Config::jwt();
        $expectedSignature = $this->sign($headerB64 . '.' . $payloadB64, $jwtConfig['secret']);
        
        if (!hash_equals($expectedSignature, $signatureB64)) {
            return null;
        }

        // Decode payload
        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        
        if (!$payload) {
            return null;
        }

        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        // Check not before
        if (isset($payload['nbf']) && $payload['nbf'] > time()) {
            return null;
        }

        return $payload;
    }

    /**
     * Validate user exists and is active
     */
    private function validateUser(int $userId): ?array
    {
        $user = Database::queryOne(
            'SELECT id, username, name, role, is_active FROM users WHERE id = ?',
            [$userId]
        );

        if (!$user || !$user['is_active']) {
            return null;
        }

        return $user;
    }

    /**
     * Create JWT token for user
     */
    public static function createToken(array $user): array
    {
        $jwtConfig = \Config::jwt();
        $now = time();
        $expiresIn = (int) $jwtConfig['expires_in'];
        
        $header = [
            'typ' => 'JWT',
            'alg' => $jwtConfig['algorithm'],
        ];

        $payload = [
            'iss' => 'ovenfresh-mms',
            'sub' => (int) $user['id'],
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $expiresIn,
            'data' => [
                'username' => $user['username'],
                'name' => $user['name'],
                'role' => $user['role'],
            ],
        ];

        $headerB64 = self::base64UrlEncode(json_encode($header));
        $payloadB64 = self::base64UrlEncode(json_encode($payload));
        $signature = self::sign($headerB64 . '.' . $payloadB64, $jwtConfig['secret']);

        $token = $headerB64 . '.' . $payloadB64 . '.' . $signature;

        return [
            'token' => $token,
            'expires_in' => $expiresIn,
            'expires_at' => date('c', $now + $expiresIn),
        ];
    }

    /**
     * Sign data with HMAC
     */
    private static function sign(string $data, string $secret): string
    {
        $signature = hash_hmac(self::HMAC_ALGO, $data, $secret, true);
        return self::base64UrlEncode($signature);
    }

    /**
     * Base64 URL encode
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64 URL decode
     */
    private function base64UrlDecode(string $data): string
    {
        $padding = 4 - (strlen($data) % 4);
        if ($padding !== 4) {
            $data .= str_repeat('=', $padding);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Get current authenticated user
     */
    public static function user(): ?array
    {
        return $GLOBALS['auth_user'] ?? null;
    }

    /**
     * Get current user ID
     */
    public static function userId(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    /**
     * Check if user has specific role
     */
    public static function hasRole(string $role): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }

        // Role hierarchy: admin > supervisor > operator > viewer
        $roleHierarchy = ['viewer' => 1, 'operator' => 2, 'supervisor' => 3, 'admin' => 4];
        
        $userLevel = $roleHierarchy[$user['role']] ?? 0;
        $requiredLevel = $roleHierarchy[$role] ?? 0;

        return $userLevel >= $requiredLevel;
    }

    /**
     * Require specific role or throw exception
     */
    public static function requireRole(string $role): void
    {
        if (!self::hasRole($role)) {
            throw new \OvenFresh\AuthorizationException(
                "This action requires {$role} role or higher"
            );
        }
    }
}

