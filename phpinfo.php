<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: text/plain');
echo "Loaded extensions:\n";
echo implode("\n", get_loaded_extensions());
echo "\n\nPDO drivers:\n";
echo implode("\n", PDO::getAvailableDrivers());
