<?php
namespace App\Core;

class Router {
    private $routes = [];
    private $middleware = [];
    private $prefix = '';
    
    /**
     * Add a GET route
     */
    public function get($path, $handler, $middleware = []) {
        return $this->addRoute('GET', $path, $handler, $middleware);
    }
    
    /**
     * Add a POST route
     */
    public function post($path, $handler, $middleware = []) {
        return $this->addRoute('POST', $path, $handler, $middleware);
    }
    
    /**
     * Add a route for any method
     */
    public function any($path, $handler, $middleware = []) {
        return $this->addRoute('ANY', $path, $handler, $middleware);
    }
    
    /**
     * Set route prefix
     */
    public function prefix($prefix) {
        $this->prefix = $prefix;
        return $this;
    }
    
    /**
     * Add a route group with shared prefix/middleware
     */
    public function group($prefix, $callback, $middleware = []) {
        $previousPrefix = $this->prefix;
        $this->prefix = $previousPrefix . $prefix;
        $callback($this);
        $this->prefix = $previousPrefix;
    }
    
    /**
     * Register a route
     */
    private function addRoute($method, $path, $handler, $middleware = []) {
        $path = $this->prefix . '/' . trim($path, '/');
        $path = '/' . trim($path, '/');
        
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middleware
        ];
        
        return $this;
    }
    
    /**
     * Dispatch the current request
     */
    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $uri = '/' . trim($uri, '/');
        
        foreach ($this->routes as $route) {
            $pattern = $this->convertToRegex($route['path']);
            
            if (preg_match($pattern, $uri, $matches)) {
                // Check method
                if ($route['method'] !== 'ANY' && $route['method'] !== $method) {
                    continue;
                }
                
                // Run middleware
                foreach ($route['middleware'] as $mw) {
                    $this->runMiddleware($mw);
                }
                
                // Extract route parameters
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                
                // Call handler
                return $this->callHandler($route['handler'], $params);
            }
        }
        
        // 404 Not Found
        http_response_code(404);
        if (file_exists(__DIR__ . '/../../public/404.php')) {
            require __DIR__ . '/../../public/404.php';
        } else {
            echo '404 - Page Not Found';
        }
    }
    
    /**
     * Convert route path to regex pattern
     */
    private function convertToRegex($path) {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '/?$#';
    }
    
    /**
     * Run middleware
     */
    private function runMiddleware($middleware) {
        if (is_string($middleware)) {
            $middlewareClass = "App\\Middleware\\{$middleware}";
            if (class_exists($middlewareClass)) {
                $mw = new $middlewareClass();
                $mw->handle();
            }
        } elseif (is_callable($middleware)) {
            $middleware();
        }
    }
    
    /**
     * Call the route handler
     */
    private function callHandler($handler, $params) {
        if (is_array($handler)) {
            [$className, $method] = $handler;
            $class = new $className();
            return call_user_func_array([$class, $method], $params);
        } elseif (is_string($handler)) {
            if (strpos($handler, '@') !== false) {
                [$className, $method] = explode('@', $handler);
                $class = new $className();
                return call_user_func_array([$class, $method], $params);
            } else {
                return call_user_func_array($handler, $params);
            }
        } elseif (is_callable($handler)) {
            return call_user_func_array($handler, $params);
        }
    }
}
