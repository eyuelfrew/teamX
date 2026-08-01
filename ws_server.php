<?php
/**
 * Lightweight WebSocket Server for ProjectTracker
 * 
 * Usage: php ws_server.php
 * 
 * Features:
 * - Real-time notifications
 * - Team chat (general channel + direct messages)
 * - User presence (online/away/offline)
 * - Automatic heartbeat/ping-pong
 */

// Load configuration
$configFile = __DIR__ . '/config/installed.php';
if (file_exists($configFile)) {
    require $configFile;
}

// Database connection
try {
    $pdo = new PDO("mysql:host=" . (DB_HOST ?? 'localhost'), DB_USER ?? 'root', DB_PASS ?? '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("USE `" . (DB_NAME ?? 'project_tracker') . "`");
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage() . "\n");
}

$WS_HOST = WS_HOST ?? '0.0.0.0';
$WS_PORT = WS_PORT ?? 8080;

// Create socket
$server = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
socket_set_option($server, SOL_SOCKET, SO_REUSEADDR, 1);

if (!socket_bind($server, $WS_HOST, $WS_PORT)) {
    die("Failed to bind to $WS_HOST:$WS_PORT - " . socket_strerror(socket_last_error($server)) . "\n");
}

socket_listen($server);
socket_set_nonblock($server);

echo "╔══════════════════════════════════════════╗\n";
echo "║   ProjectTracker WebSocket Server        ║\n";
echo "║   Listening on $WS_HOST:$WS_PORT             ║\n";
echo "╚══════════════════════════════════════════╝\n\n";

// Connected clients: resourceId => ['socket' => resource, 'user_id' => int, 'user_name' => string, 'last_ping' => int]
$clients = [];
$resourceIdCounter = 0;

// Clean up stale presence on startup
$pdo->exec("UPDATE user_presence SET status = 'offline' WHERE status != 'offline'");

function performHandshake($clientSocket) {
    $headers = fread($clientSocket, 65535);
    if ($headers === false || $headers === '') return false;
    
    if (preg_match('/Sec-WebSocket-Key:\s(.+)\r\n/i', $headers, $key)) {
        $key = trim($key[1]);
        $acceptKey = base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-5AB9DC11B56A', true));
        
        $response = "HTTP/1.1 101 Switching Protocols\r\n" .
                    "Upgrade: websocket\r\n" .
                    "Connection: Upgrade\r\n" .
                    "Sec-WebSocket-Accept: $acceptKey\r\n\r\n";
        
        fwrite($clientSocket, $response);
        return true;
    }
    return false;
}

function encodeMessage($message) {
    $length = strlen($message);
    $frame = chr(0x81); // FIN + text frame
    
    if ($length <= 125) {
        $frame .= chr($length);
    } elseif ($length <= 65535) {
        $frame .= chr(126) . pack('n', $length);
    } else {
        $frame .= chr(127) . pack('NN', 0, $length);
    }
    
    return $frame . $message;
}

function decodeMessage($data) {
    if (strlen($data) < 2) return null;
    
    $firstByte = ord($data[0]);
    $secondByte = ord($data[1]);
    
    $opcode = $firstByte & 0x0F;
    $masked = ($secondByte & 0x80) != 0;
    $payloadLength = $secondByte & 0x7F;
    
    $offset = 2;
    
    if ($payloadLength == 126) {
        $payloadLength = unpack('n', substr($data, 2, 2))[1];
        $offset = 4;
    } elseif ($payloadLength == 127) {
        $payloadLength = unpack('N', substr($data, 2, 4))[1] << 32 | unpack('N', substr($data, 6, 4))[1];
        $offset = 10;
    }
    
    if ($masked) {
        $mask = substr($data, $offset, 4);
        $offset += 4;
        $payload = '';
        for ($i = 0; $i < $payloadLength; $i++) {
            $payload .= $data[$offset + $i] ^ $mask[$i % 4];
        }
    } else {
        $payload = substr($data, $offset, $payloadLength);
    }
    
    return ['opcode' => $opcode, 'payload' => $payload];
}

function broadcast($message, $excludeId = null) {
    global $clients;
    $encoded = encodeMessage($message);
    foreach ($clients as $id => $client) {
        if ($id !== $excludeId && isset($client['socket'])) {
            @fwrite($client['socket'], $encoded);
        }
    }
}

function sendTo($resourceId, $message) {
    global $clients;
    if (isset($clients[$resourceId]['socket'])) {
        @fwrite($clients[$resourceId]['socket'], encodeMessage($message));
    }
}

function sendToUser($userId, $message) {
    global $clients;
    foreach ($clients as $client) {
        if (isset($client['user_id']) && $client['user_id'] == $userId) {
            @fwrite($client['socket'], encodeMessage($message));
            return true;
        }
    }
    return false;
}

function broadcastPresence() {
    global $clients, $pdo;
    $onlineUsers = [];
    foreach ($clients as $client) {
        if (isset($client['user_id'])) {
            $onlineUsers[] = [
                'user_id' => (int)$client['user_id'],
                'user_name' => $client['user_name'],
                'status' => 'online'
            ];
        }
    }
    broadcast(json_encode(['type' => 'presence_list', 'users' => $onlineUsers]));
}

function handleChatMessage($data, $senderId, $senderName) {
    global $pdo, $clients;
    
    $channel = $data['channel'] ?? 'general';
    $message = htmlspecialchars(trim($data['message'] ?? ''), ENT_QUOTES, 'UTF-8');
    $receiverId = $data['receiver_id'] ?? null;
    
    if (empty($message)) return;
    
    // Store in database
    $stmt = $pdo->prepare("INSERT INTO chat_messages (sender_id, receiver_id, channel, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$senderId, $receiverId, $channel, $message]);
    $msgId = $pdo->lastInsertId();
    
    $chatMsg = json_encode([
        'type' => 'chat_message',
        'id' => (int)$msgId,
        'sender_id' => (int)$senderId,
        'sender_name' => $senderName,
        'channel' => $channel,
        'message' => $message,
        'receiver_id' => $receiverId ? (int)$receiverId : null,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    
    if ($receiverId) {
        // Direct message
        sendToUser($receiverId, $chatMsg);
        // Also send back to sender
        foreach ($clients as $client) {
            if (isset($client['user_id']) && $client['user_id'] == $senderId) {
                @fwrite($client['socket'], encodeMessage($chatMsg));
            }
        }
    } else {
        // Channel message
        broadcast($chatMsg);
    }
}

function handleNotification($data, $pdo) {
    global $clients;
    
    $userId = $data['user_id'] ?? null;
    if (!$userId) return;
    
    $notification = json_encode([
        'type' => 'notification',
        'title' => $data['title'] ?? 'Notification',
        'message' => $data['message'] ?? '',
        'entity_type' => $data['entity_type'] ?? null,
        'entity_id' => $data['entity_id'] ?? null,
        'created_at' => date('Y-m-d H:i:s'),
    ]);
    
    sendToUser($userId, $notification);
}

function updatePresence($userId, $status) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO user_presence (user_id, status) VALUES (?, ?) ON DUPLICATE KEY UPDATE status = ?, last_seen = NOW()");
    $stmt->execute([$userId, $status, $status]);
}

// Main loop
echo "Server running. Press Ctrl+C to stop.\n\n";

$lastPingCheck = time();

while (true) {
    $read = array_merge([$server], array_map(function($c) { return $c['socket']; }, $clients));
    $write = $except = null;
    
    $changed = @socket_select($read, $write, $except, 0, 50000); // 50ms timeout
    
    if ($changed === false) {
        continue;
    }
    
    // Check for new connections
    if (in_array($server, $read)) {
        $newSocket = @socket_accept($server);
        if ($newSocket !== false) {
            socket_set_nonblock($newSocket);
            
            if (performHandshake($newSocket)) {
                $resourceIdCounter++;
                $clients[$resourceIdCounter] = [
                    'socket' => $newSocket,
                    'user_id' => null,
                    'user_name' => 'Anonymous',
                    'last_ping' => time(),
                ];
                echo "[+] Client #$resourceIdCounter connected\n";
                
                sendTo($resourceIdCounter, json_encode(['type' => 'connected', 'resource_id' => $resourceIdCounter]));
            } else {
                socket_close($newSocket);
            }
        }
        
        $key = array_search($server, $read);
        unset($read[$key]);
    }
    
    // Handle messages from existing clients
    foreach ($clients as $id => &$client) {
        if (!isset($client['socket']) || !in_array($client['socket'], $read)) continue;
        
        $data = @fread($client['socket'], 65535);
        
        if ($data === false || $data === '' || strlen($data) < 2) {
            // Check for disconnect
            $error = @socket_last_error($client['socket']);
            if ($error && $error !== SOCKET_EWOULDBLOCK) {
                goto disconnect;
            }
            continue;
        }
        
        $decoded = decodeMessage($data);
        
        if ($decoded === null) {
            goto disconnect;
        }
        
        // Handle close frame
        if ($decoded['opcode'] === 0x08) {
            goto disconnect;
        }
        
        // Handle ping
        if ($decoded['opcode'] === 0x09) {
            $pong = chr(0x8A) . chr(strlen($decoded['payload'])) . $decoded['payload'];
            @fwrite($client['socket'], $pong);
            $client['last_ping'] = time();
            continue;
        }
        
        // Handle text message
        if ($decoded['opcode'] === 0x01) {
            $client['last_ping'] = time();
            
            $message = json_decode($decoded['payload'], true);
            if (!$message) continue;
            
            $type = $message['type'] ?? '';
            
            switch ($type) {
                case 'auth':
                    $userId = intval($message['user_id'] ?? 0);
                    $userName = $message['user_name'] ?? 'Unknown';
                    
                    if ($userId > 0) {
                        // Check for duplicate connections
                        foreach ($clients as $cid => &$c) {
                            if ($cid !== $id && isset($c['user_id']) && $c['user_id'] == $userId) {
                                @fwrite($c['socket'], encodeMessage(json_encode(['type' => 'kicked', 'message' => 'Logged in from another tab'])));
                                @fclose($c['socket']);
                                socket_close($c['socket']);
                                unset($clients[$cid]);
                                echo "[-] Client #$cid (user #$userId) disconnected (duplicate)\n";
                            }
                        }
                        
                        $client['user_id'] = $userId;
                        $client['user_name'] = $userName;
                        
                        updatePresence($userId, 'online');
                        echo "[+] User #$userId ($userName) authenticated on client #$id\n";
                        
                        sendTo($id, json_encode(['type' => 'auth_success', 'user_id' => $userId]));
                        broadcastPresence();
                        
                        // Send unread notification count
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                        $stmt->execute([$userId]);
                        $count = $stmt->fetchColumn();
                        sendTo($id, json_encode(['type' => 'notification_count', 'count' => (int)$count]));
                    }
                    break;
                    
                case 'chat':
                    if ($client['user_id']) {
                        handleChatMessage($message, $client['user_id'], $client['user_name']);
                    }
                    break;
                    
                case 'notification_send':
                    handleNotification($message, $pdo);
                    break;
                    
                case 'typing':
                    if ($client['user_id']) {
                        $typingMsg = json_encode([
                            'type' => 'typing',
                            'user_id' => (int)$client['user_id'],
                            'user_name' => $client['user_name'],
                            'channel' => $message['channel'] ?? 'general',
                        ]);
                        broadcast($typingMsg, $id);
                    }
                    break;
                    
                case 'mark_notification_read':
                    if ($client['user_id'] && isset($message['notification_id'])) {
                        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
                        $stmt->execute([$message['notification_id'], $client['user_id']]);
                    }
                    break;
                    
                case 'mark_all_read':
                    if ($client['user_id']) {
                        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
                        $stmt->execute([$client['user_id']]);
                        sendTo($id, json_encode(['type' => 'notification_count', 'count' => 0]));
                    }
                    break;
                    
                case 'ping':
                    sendTo($id, json_encode(['type' => 'pong']));
                    break;
            }
        }
        
        continue;
        
        disconnect:
        echo "[-] Client #$id disconnected\n";
        if (isset($client['user_id'])) {
            updatePresence($client['user_id'], 'offline');
            broadcastPresence();
        }
        @fclose($client['socket']);
        socket_close($client['socket']);
        unset($clients[$id]);
    }
    unset($client);
    
    // Periodic heartbeat check (every 30 seconds)
    if (time() - $lastPingCheck > 30) {
        $lastPingCheck = time();
        $now = time();
        
        foreach ($clients as $id => $client) {
            if ($now - $client['last_ping'] > 60) {
                echo "[-] Client #$id timed out\n";
                if (isset($client['user_id'])) {
                    updatePresence($client['user_id'], 'offline');
                }
                @fclose($client['socket']);
                socket_close($client['socket']);
                unset($clients[$id]);
            }
        }
        
        broadcastPresence();
    }
    
    // Reset arrays
    $read = $write = $except = null;
}

// Cleanup
foreach ($clients as $client) {
    @fclose($client['socket']);
    socket_close($client['socket']);
}
socket_close($server);
$pdo->exec("UPDATE user_presence SET status = 'offline'");
echo "\nServer stopped.\n";
