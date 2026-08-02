<?php
/**
 * ProjectTracker Autoloader
 * 
 * PSR-4 compliant autoloader for the application.
 */

spl_autoload_register(function ($class) {
    // Define base namespace and path
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';
    
    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // Not our namespace, check for modules
        $modulePrefix = 'App\\Modules\\';
        $modulesDir = __DIR__ . '/../modules/';
        $moduleLen = strlen($modulePrefix);
        
        if (strncmp($modulePrefix, $class, $moduleLen) === 0) {
            $relativeClass = substr($class, $moduleLen);
            $parts = explode('\\', $relativeClass);
            
            if (count($parts) >= 2) {
                $moduleName = strtolower($parts[0]);
                $fileName = $parts[1];
                
                // Check for Controller suffix
                if (substr($fileName, -10) === 'Controller') {
                    $file = $modulesDir . $moduleName . '/Controllers/' . $fileName . '.php';
                } else {
                    $file = $modulesDir . $moduleName . '/' . $fileName . '.php';
                }
                
                if (file_exists($file)) {
                    require $file;
                    return;
                }
            }
        }
        
        return;
    }
    
    // Remove the prefix and convert namespace separator to directory separator
    $relativeClass = substr($class, $len);
    $parts = explode('\\', $relativeClass);
    
    // Convert to file path
    $fileName = $baseDir . implode('/', $parts) . '.php';
    
    // Require the file if it exists
    if (file_exists($fileName)) {
        require $fileName;
    }
});

// Also load helper functions
require_once __DIR__ . '/../includes/helpers.php';
