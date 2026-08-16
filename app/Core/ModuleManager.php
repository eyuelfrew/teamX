<?php
namespace App\Core;

class ModuleManager {
    private $pdo;
    private $modulesPath;
    private $installedModules = [];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->modulesPath = __DIR__ . '/../../modules/';
        
        // Ensure modules table exists
        $this->createModulesTable();
        
        // Load installed modules
        $this->loadInstalledModules();
    }
    
    /**
     * Create modules tracking table
     */
    private function createModulesTable() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS modules (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE,
                version VARCHAR(20) NOT NULL,
                description TEXT,
                author VARCHAR(100),
                status ENUM('active','inactive','error') DEFAULT 'active',
                installed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                settings JSON
            )
        ");
    }
    
    /**
     * Load installed modules from database
     */
    private function loadInstalledModules() {
        try {
            $rows = $this->pdo->query("SELECT * FROM modules")->fetchAll(\PDO::FETCH_ASSOC);
            $this->installedModules = [];
            foreach ($rows as $row) {
                $this->installedModules[$row['name']] = $row;
            }
        } catch (\PDOException $e) {
            $this->installedModules = [];
        }
    }
    
    /**
     * Get all available modules (from filesystem)
     */
    public function getAvailableModules() {
        $modules = [];
        
        if (!is_dir($this->modulesPath)) {
            return $modules;
        }
        
        $dirs = scandir($this->modulesPath);
        foreach ($dirs as $dir) {
            if ($dir === '.' || $dir === '..') continue;
            
            $moduleFile = $this->modulesPath . $dir . '/Module.php';
            if (file_exists($moduleFile)) {
                require_once $moduleFile;
                $className = "App\\Modules\\{$dir}\\Module";
                if (class_exists($className)) {
                    $module = new $className();
                    $modules[$dir] = [
                        'info' => $module->getInfo(),
                        'installed' => isset($this->installedModules[$dir]),
                        'status' => $this->installedModules[$dir]['status'] ?? null,
                    ];
                }
            }
        }
        
        return $modules;
    }
    
    /**
     * Get installed modules
     */
    public function getInstalledModules() {
        return $this->installedModules;
    }
    
    /**
     * Check if a module is installed
     */
    public function isInstalled($name) {
        return isset($this->installedModules[$name]);
    }
    
    /**
     * Install a module
     */
    public function install($name) {
        $moduleFile = $this->modulesPath . $name . '/Module.php';
        if (!file_exists($moduleFile)) {
            throw new \Exception("Module '{$name}' not found.");
        }
        
        require_once $moduleFile;
        $className = "App\\Modules\\{$name}\\Module";
        if (!class_exists($className)) {
            throw new \Exception("Module class not found: {$className}");
        }
        
        $module = new $className();
        
        // Check dependencies
        foreach ($module->getDependencies() as $dep) {
            if (!$this->isInstalled($dep)) {
                throw new \Exception("Dependency '{$dep}' is not installed.");
            }
        }
        
        // Run installation
        $module->install($this->pdo);
        
        // Register in database
        $this->pdo->prepare("
            INSERT INTO modules (name, version, description, author, status) 
            VALUES (?, ?, ?, ?, 'active')
            ON DUPLICATE KEY UPDATE version = VALUES(version), status = 'active'
        ")->execute([
            $module->getName(),
            $module->getVersion(),
            $module->getDescription(),
            $module->getAuthor()
        ]);
        
        // Add permissions
        $this->addModulePermissions($module);
        
        // Reload installed modules
        $this->loadInstalledModules();
        
        return true;
    }
    
    /**
     * Uninstall a module
     */
    public function uninstall($name) {
        if (!$this->isInstalled($name)) {
            throw new \Exception("Module '{$name}' is not installed.");
        }
        
        $moduleFile = $this->modulesPath . $name . '/Module.php';
        require_once $moduleFile;
        $className = "App\\Modules\\{$name}\\Module";
        
        if (class_exists($className)) {
            $module = new $className();
            $module->uninstall($this->pdo);
            
            // Remove permissions
            $this->removeModulePermissions($module);
        }
        
        // Remove from database
        $this->pdo->prepare("DELETE FROM modules WHERE name = ?")->execute([$name]);
        
        // Reload installed modules
        $this->loadInstalledModules();
        
        return true;
    }
    
    /**
     * Enable a module
     */
    public function enable($name) {
        if (!$this->isInstalled($name)) {
            throw new \Exception("Module '{$name}' is not installed.");
        }
        
        $this->pdo->prepare("UPDATE modules SET status = 'active' WHERE name = ?")->execute([$name]);
        $this->loadInstalledModules();
        
        return true;
    }
    
    /**
     * Disable a module
     */
    public function disable($name) {
        if (!$this->isInstalled($name)) {
            throw new \Exception("Module '{$name}' is not installed.");
        }
        
        $this->pdo->prepare("UPDATE modules SET status = 'inactive' WHERE name = ?")->execute([$name]);
        $this->loadInstalledModules();
        
        return true;
    }
    
    /**
     * Add module permissions to the system
     */
    private function addModulePermissions($module) {
        foreach ($module->getPermissions() as $perm) {
            $this->pdo->prepare("
                INSERT IGNORE INTO permissions (name, description, category) 
                VALUES (?, ?, ?)
            ")->execute([$perm['name'], $perm['description'], $module->getName()]);
        }
    }
    
    /**
     * Remove module permissions
     */
    private function removeModulePermissions($module) {
        foreach ($module->getPermissions() as $perm) {
            $this->pdo->prepare("DELETE FROM permissions WHERE name = ?")->execute([$perm['name']]);
        }
    }
    
    /**
     * Get module settings
     */
    public function getSettings($name) {
        if (!$this->isInstalled($name)) {
            return [];
        }
        
        $settings = $this->installedModules[$name]['settings'] ?? null;
        return $settings ? json_decode($settings, true) : [];
    }
    
    /**
     * Update module settings
     */
    public function updateSettings($name, $settings) {
        if (!$this->isInstalled($name)) {
            throw new \Exception("Module '{$name}' is not installed.");
        }
        
        $this->pdo->prepare("UPDATE modules SET settings = ? WHERE name = ?")
            ->execute([json_encode($settings), $name]);
        
        $this->loadInstalledModules();
        
        return true;
    }
}
