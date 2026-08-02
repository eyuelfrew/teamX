<?php
namespace App\Core;

class App {
    private static $instance = null;
    private $services = [];
    private $singletons = [];
    private $modules = [];
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {}
    
    /**
     * Bind a service to the container
     */
    public function bind($name, $callback, $singleton = false) {
        $this->services[$name] = $callback;
        if ($singleton) {
            $this->singletons[$name] = true;
        }
        return $this;
    }
    
    /**
     * Resolve a service from the container
     */
    public function make($name) {
        if (isset($this->singletons[$name]) && isset($this->services[$name . '_instance'])) {
            return $this->services[$name . '_instance'];
        }
        
        if (!isset($this->services[$name])) {
            throw new \Exception("Service '{$name}' not found in container.");
        }
        
        $instance = $this->services[$name]();
        
        if (isset($this->singletons[$name])) {
            $this->services[$name . '_instance'] = $instance;
        }
        
        return $instance;
    }
    
    /**
     * Check if a service is bound
     */
    public function has($name) {
        return isset($this->services[$name]);
    }
    
    /**
     * Register a module
     */
    public function registerModule($name, $module) {
        $this->modules[$name] = $module;
        if (method_exists($module, 'register')) {
            $module->register($this);
        }
    }
    
    /**
     * Get all registered modules
     */
    public function getModules() {
        return $this->modules;
    }
    
    /**
     * Get a specific module
     */
    public function getModule($name) {
        return $this->modules[$name] ?? null;
    }
    
    /**
     * Run the application
     */
    public function run() {
        // Load configuration
        $this->loadConfig();
        
        // Initialize database
        $this->bind('database', function() {
            return new Database();
        }, true);
        
        // Initialize session
        $this->bind('session', function() {
            return new Session();
        }, true);
        
        // Load modules
        $this->loadModules();
        
        // Route the request
        $router = $this->make('router');
        $router->dispatch();
    }
    
    /**
     * Load application configuration
     */
    private function loadConfig() {
        $configPath = __DIR__ . '/../../config/app.php';
        if (file_exists($configPath)) {
            $config = require $configPath;
            foreach ($config as $key => $value) {
                $this->bind("config.{$key}", function() use ($value) {
                    return $value;
                });
            }
        }
    }
    
    /**
     * Load all registered modules
     */
    private function loadModules() {
        $modulesConfig = __DIR__ . '/../../config/modules.php';
        if (file_exists($modulesConfig)) {
            $modules = require $modulesConfig;
            foreach ($modules as $name => $enabled) {
                if ($enabled) {
                    $this->loadModule($name);
                }
            }
        }
    }
    
    /**
     * Load a specific module
     */
    public function loadModule($name) {
        $moduleFile = __DIR__ . "/../../modules/{$name}/Module.php";
        if (file_exists($moduleFile)) {
            require_once $moduleFile;
            $className = "App\\Modules\\{$name}\\Module";
            if (class_exists($className)) {
                $module = new $className();
                $this->registerModule($name, $module);
                return true;
            }
        }
        return false;
    }
}
