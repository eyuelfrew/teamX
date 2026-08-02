<?php
require_once __DIR__ . '/../includes/auth.php';
requireLogin();
requireAdmin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    // Ensure backup directory exists
    $backupDir = __DIR__ . '/../uploads/backups';
    if (!is_dir($backupDir)) {
        mkdir($backupDir, 0755, true);
    }
    
    switch ($action) {
        case 'create_backup':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            
            $type = $_POST['type'] ?? 'full';
            $timestamp = date('Y-m-d_H-i-s');
            $filename = "backup_{$type}_{$timestamp}.sql";
            $filepath = $backupDir . '/' . $filename;
            
            // Get database config
            $dbHost = DB_HOST ?? 'localhost';
            $dbName = DB_NAME ?? 'projecttracker';
            $dbUser = DB_USER ?? 'root';
            $dbPass = DB_PASS ?? '';
            
            // Create backup using mysqldump or PDO
            $backupContent = "-- ProjectTracker Backup\n";
            $backupContent .= "-- Type: $type\n";
            $backupContent .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
            
            // Get all tables
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            
            foreach ($tables as $table) {
                // Skip backup logs
                if ($table === 'backup_logs') continue;
                
                $backupContent .= "-- Table: $table\n";
                $backupContent .= "DROP TABLE IF EXISTS `$table`;\n";
                
                // Get create table statement
                $createTable = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
                $backupContent .= $createTable['Create Table'] . ";\n\n";
                
                // Get data if full backup
                if ($type === 'full') {
                    $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($rows as $row) {
                        $values = array_map(function($v) use ($pdo) {
                            return $v === null ? 'NULL' : $pdo->quote($v);
                        }, $row);
                        $backupContent .= "INSERT INTO `$table` VALUES (" . implode(', ', $values) . ");\n";
                    }
                    $backupContent .= "\n";
                }
            }
            
            // Write backup file
            file_put_contents($filepath, $backupContent);
            
            // Log backup creation
            $logStmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, description, created_at) VALUES (?, 'created', 'backup', ?, NOW())");
            $logStmt->execute([$_SESSION['user_id'], "Created $type backup: $filename"]);
            
            echo json_encode([
                'success' => true,
                'message' => ucfirst($type) . ' backup created successfully',
                'filename' => $filename,
                'size' => formatFileSize(filesize($filepath))
            ]);
            break;
            
        case 'list':
            $backups = [];
            $files = glob($backupDir . '/backup_*.sql');
            
            foreach ($files as $file) {
                $name = basename($file);
                $size = filesize($file);
                $created = filemtime($file);
                $parts = explode('_', $name);
                $type = $parts[1] ?? 'unknown';
                
                $backups[] = [
                    'name' => $name,
                    'type' => $type,
                    'size' => formatFileSize($size),
                    'size_bytes' => $size,
                    'created' => date('Y-m-d H:i:s', $created),
                    'created_timestamp' => $created
                ];
            }
            
            // Sort by creation time descending
            usort($backups, function($a, $b) {
                return $b['created_timestamp'] - $a['created_timestamp'];
            });
            
            echo json_encode(['success' => true, 'backups' => $backups]);
            break;
            
        case 'delete':
            if (!verifyCsrfToken()) throw new Exception('Invalid token');
            
            $filename = basename($_POST['filename'] ?? '');
            if (empty($filename)) throw new Exception('No filename provided');
            
            $filepath = $backupDir . '/' . $filename;
            if (!file_exists($filepath)) throw new Exception('Backup file not found');
            
            // Security check - only allow deleting backup files
            if (strpos($filename, 'backup_') !== 0 || substr($filename, -4) !== '.sql') {
                throw new Exception('Invalid backup filename');
            }
            
            unlink($filepath);
            
            echo json_encode(['success' => true, 'message' => 'Backup deleted successfully']);
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function formatFileSize($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}
