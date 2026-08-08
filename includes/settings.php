<?php
// Settings helper functions

if (!function_exists('getSetting')) {
function getSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (PDOException $e) {
        return $default;
    }
}
}

function getSettingsByCategory($category) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM app_settings WHERE category = ? ORDER BY id");
        $stmt->execute([$category]);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function getAllSettings() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT * FROM app_settings ORDER BY category, id");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        return [];
    }
}

function updateSetting($key, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE app_settings SET setting_value = ? WHERE setting_key = ?");
        return $stmt->execute([$value, $key]);
    } catch (PDOException $e) {
        return false;
    }
}

function updateSettings($settings) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE app_settings SET setting_value = ? WHERE setting_key = ?");
        foreach ($settings as $key => $value) {
            $stmt->execute([$value, $key]);
        }
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
