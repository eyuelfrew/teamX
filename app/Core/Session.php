<?php
namespace App\Core;

class Session {
    public function __construct() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Get a session value
     */
    public function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Set a session value
     */
    public function set($key, $value) {
        $_SESSION[$key] = $value;
        return $this;
    }
    
    /**
     * Check if a session value exists
     */
    public function has($key) {
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove a session value
     */
    public function remove($key) {
        unset($_SESSION[$key]);
        return $this;
    }
    
    /**
     * Clear all session data
     */
    public function clear() {
        session_unset();
        session_destroy();
        return $this;
    }
    
    /**
     * Flash a message for one request
     */
    public function flash($key, $value) {
        $_SESSION['_flash'][$key] = $value;
        return $this;
    }
    
    /**
     * Get and clear a flash message
     */
    public function getFlash($key, $default = null) {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }
    
    /**
     * Regenerate session ID
     */
    public function regenerate() {
        session_regenerate_id(true);
        return $this;
    }
}
