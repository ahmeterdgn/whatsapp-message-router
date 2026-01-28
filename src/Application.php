<?php

declare(strict_types=1);

namespace App;

use App\Helpers\Logger;

/**
 * Main Application Class
 * - Simple router
 * - Request handling
 * - Response management
 */
class Application
{
    private Logger $logger;
    private array $routes = [];

    public function __construct()
    {
        $this->logger = new Logger();
        $this->loadRoutes();
    }

    private function loadRoutes(): void
    {
        $this->routes = require __DIR__ . '/../config/routes.php';
    }

    public function run(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Match route and execute controller
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $route['path'] === $uri) {
                $this->executeRoute($route);
                return;
            }
        }

        // 404 Not Found
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Not found']);
    }

    private function executeRoute(array $route): void
    {
        [$controllerClass, $method] = explode('@', $route['handler']);
        $controllerClass = "App\\Controllers\\{$controllerClass}";

        // Execute middleware if defined
        if (!empty($route['middleware'])) {
            foreach ($route['middleware'] as $middlewareClass) {
                $middlewareFullClass = "App\\Middleware\\{$middlewareClass}";
                $middleware = new $middlewareFullClass();
                if (!$middleware->handle()) {
                    return; // Middleware rejected the request
                }
            }
        }

        $controller = new $controllerClass();
        $controller->$method();
    }
}
