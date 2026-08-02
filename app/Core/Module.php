<?php
namespace App\Core;

abstract class Module {
    protected $name;
    protected $version;
    protected $description;
    protected $author;
    protected $dependencies = [];
    protected $permissions = [];
    protected $routes = [];
    
    /**
     * Get module name
     */
    public function getName() {
        return $this->name;
    }
    
    /**
     * Get module version
     */
    public function getVersion() {
        return $this->version;
    }
    
    /**
     * Get module description
     */
    public function getDescription() {
        return $this->description;
    }
    
    /**
     * Get module author
     */
    public function getAuthor() {
        return $this->author;
    }
    
    /**
     * Get module dependencies
     */
    public function getDependencies() {
        return $this->dependencies;
    }
    
    /**
     * Get module permissions
     */
    public function getPermissions() {
        return $this->permissions;
    }
    
    /**
     * Register the module with the application
     */
    public function register(App $app) {
        // Override in child class
    }
    
    /**
     * Boot the module (called after all modules are registered)
     */
    public function boot(App $app) {
        // Override in child class
    }
    
    /**
     * Install the module (run migrations, etc.)
     */
    public function install($pdo) {
        // Override in child class
    }
    
    /**
     * Uninstall the module
     */
    public function uninstall($pdo) {
        // Override in child class
    }
    
    /**
     * Check if module is installed
     */
    public function isInstalled() {
        $moduleFile = __DIR__ . "/../../modules/{$this->name}/Module.php";
        return file_exists($moduleFile);
    }
    
    /**
     * Get module info as array
     */
    public function getInfo() {
        return [
            'name' => $this->name,
            'version' => $this->version,
            'description' => $this->description,
            'author' => $this->author,
            'dependencies' => $this->dependencies,
            'permissions' => $this->permissions,
        ];
    }
}
