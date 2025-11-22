<?php
// FILE: /app/core/Router.php

/**
 * SplashInventory - Router Class
 * Handles URL routing and dispatches requests to appropriate controllers
 */

class Router {
    private $controller = 'DashboardController';
    private $method = 'index';
    private $params = [];

    /**
     * Constructor - Parse URL and route request
     */
    public function __construct() {
        $url = $this->parseUrl();

        // Check for API requests
        if (isset($url[0]) && $url[0] === 'api') {
            $this->handleApiRequest(array_slice($url, 1));
            return;
        }

        // Handle regular web requests
        if (isset($url[0]) && !empty($url[0])) {
            $controllerName = ucfirst($url[0]) . 'Controller';
            $controllerPath = APP_PATH . '/controllers/' . $controllerName . '.php';

            if (file_exists($controllerPath)) {
                $this->controller = $controllerName;
                unset($url[0]);
            }
        }

        require_once APP_PATH . '/controllers/' . $this->controller . '.php';
        $this->controller = new $this->controller;

        // Check for method
        if (isset($url[1])) {
            if (method_exists($this->controller, $url[1])) {
                $this->method = $url[1];
                unset($url[1]);
            }
        }

        // Get parameters
        $this->params = $url ? array_values($url) : [];

        // Call controller method with parameters
        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    /**
     * Parse URL from query string
     */
    private function parseUrl() {
        if (isset($_GET['url'])) {
            return explode('/', filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL));
        }
        return [];
    }

    /**
     * Handle API requests
     */
    private function handleApiRequest($url) {
        $controllerName = 'ApiController';
        $controllerPath = APP_PATH . '/controllers/' . $controllerName . '.php';

        if (file_exists($controllerPath)) {
            require_once $controllerPath;
            $controller = new $controllerName;

            // Determine API endpoint
            $endpoint = $url[0] ?? 'index';
            $method = $_SERVER['REQUEST_METHOD'];

            if (method_exists($controller, $endpoint)) {
                call_user_func_array([$controller, $endpoint], array_slice($url, 1));
            } else {
                http_response_code(404);
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Endpoint not found']);
            }
        } else {
            http_response_code(404);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'API not available']);
        }
        exit;
    }
}
