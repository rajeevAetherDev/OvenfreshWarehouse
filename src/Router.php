<?php
/**
 * OvenFresh MMS - Lightweight Router
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh;

class Router
{
    private array $routes = [];
    private array $middleware = [];
    private array $globalMiddleware = [];
    private ?string $prefix = null;

    /**
     * Add a GET route
     */
    public function get(string $path, $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }

    /**
     * Add a POST route
     */
    public function post(string $path, $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }

    /**
     * Add a PUT route
     */
    public function put(string $path, $handler, array $middleware = []): self
    {
        return $this->addRoute('PUT', $path, $handler, $middleware);
    }

    /**
     * Add a DELETE route
     */
    public function delete(string $path, $handler, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $path, $handler, $middleware);
    }

    /**
     * Add a PATCH route
     */
    public function patch(string $path, $handler, array $middleware = []): self
    {
        return $this->addRoute('PATCH', $path, $handler, $middleware);
    }

    /**
     * Group routes with common prefix and middleware
     */
    public function group(string $prefix, callable $callback, array $middleware = []): void
    {
        $previousPrefix = $this->prefix;
        $previousMiddleware = $this->middleware;

        $this->prefix = ($previousPrefix ?? '') . $prefix;
        $this->middleware = array_merge($previousMiddleware, $middleware);

        $callback($this);

        $this->prefix = $previousPrefix;
        $this->middleware = $previousMiddleware;
    }

    /**
     * Add global middleware
     */
    public function addGlobalMiddleware($middleware): self
    {
        $this->globalMiddleware[] = $middleware;
        return $this;
    }

    /**
     * Add a route
     */
    private function addRoute(string $method, string $path, $handler, array $middleware): self
    {
        $fullPath = ($this->prefix ?? '') . $path;
        
        // Convert path parameters to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $fullPath);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => array_merge($this->middleware, $middleware),
        ];

        return $this;
    }

    /**
     * Dispatch the request
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Handle OPTIONS for CORS
        if ($method === 'OPTIONS') {
            $this->handleCors();
            http_response_code(204);
            return;
        }

        // Find matching route
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extract parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Execute middleware chain
                $middlewareStack = array_merge($this->globalMiddleware, $route['middleware']);
                
                try {
                    $this->executeMiddleware($middlewareStack, function() use ($route, $params) {
                        $this->executeHandler($route['handler'], $params);
                    });
                } catch (\Exception $e) {
                    $this->handleException($e);
                }
                
                return;
            }
        }

        // No route found
        $this->notFound();
    }

    /**
     * Execute middleware stack
     */
    private function executeMiddleware(array $middleware, callable $final): void
    {
        if (empty($middleware)) {
            $final();
            return;
        }

        $current = array_shift($middleware);
        $next = function() use ($middleware, $final) {
            $this->executeMiddleware($middleware, $final);
        };

        if (is_string($current) && class_exists($current)) {
            $instance = new $current();
            $instance->handle($next);
        } elseif (is_callable($current)) {
            $current($next);
        } else {
            $next();
        }
    }

    /**
     * Execute route handler
     */
    private function executeHandler($handler, array $params): void
    {
        $this->handleCors();

        // Parse JSON body for POST/PUT/PATCH
        $body = [];
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $rawBody = file_get_contents('php://input');
            if ($rawBody) {
                $body = json_decode($rawBody, true) ?? [];
            }
        }

        // Handler format: 'Controller@method' or callable
        if (is_string($handler) && strpos($handler, '@') !== false) {
            list($controllerClass, $method) = explode('@', $handler);
            
            if (!class_exists($controllerClass)) {
                throw new \Exception("Controller not found: {$controllerClass}");
            }

            $controller = new $controllerClass();
            $response = $controller->$method($params, $body);
        } elseif (is_callable($handler)) {
            $response = $handler($params, $body);
        } else {
            throw new \Exception('Invalid route handler');
        }

        // Output response
        if ($response !== null) {
            $this->jsonResponse($response);
        }
    }

    /**
     * Handle CORS headers
     */
    private function handleCors(): void
    {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
        header('Access-Control-Max-Age: 86400');
    }

    /**
     * Send JSON response
     */
    public function jsonResponse($data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Handle 404 Not Found
     */
    private function notFound(): void
    {
        $this->handleCors();
        $this->jsonResponse([
            'error' => [
                'code' => 'NOT_FOUND',
                'message' => 'The requested endpoint was not found',
            ]
        ], 404);
    }

    /**
     * Handle exceptions
     */
    private function handleException(\Exception $e): void
    {
        $this->handleCors();
        
        $statusCode = 500;
        $errorCode = 'INTERNAL_ERROR';
        
        // Check for specific exception types
        if ($e instanceof ValidationException) {
            $statusCode = 400;
            $errorCode = 'VALIDATION_ERROR';
        } elseif ($e instanceof AuthenticationException) {
            $statusCode = 401;
            $errorCode = 'AUTHENTICATION_ERROR';
        } elseif ($e instanceof AuthorizationException) {
            $statusCode = 403;
            $errorCode = 'AUTHORIZATION_ERROR';
        } elseif ($e instanceof NotFoundException) {
            $statusCode = 404;
            $errorCode = 'NOT_FOUND';
        } elseif ($e instanceof ConflictException) {
            $statusCode = 409;
            $errorCode = 'CONFLICT';
        }

        $response = [
            'error' => [
                'code' => $errorCode,
                'message' => $e->getMessage(),
            ]
        ];

        // Add debug info in development
        if (\Config::isDebug()) {
            $response['error']['file'] = $e->getFile();
            $response['error']['line'] = $e->getLine();
            $response['error']['trace'] = explode("\n", $e->getTraceAsString());
        }

        $this->jsonResponse($response, $statusCode);
    }
}

// Custom Exception Classes
class ValidationException extends \Exception {}
class AuthenticationException extends \Exception {}
class AuthorizationException extends \Exception {}
class NotFoundException extends \Exception {}
class ConflictException extends \Exception {}

