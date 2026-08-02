<?php
/**
 * Email helper for ProjectTracker
 * Supports PHP mail() and SMTP
 */

// Load email settings from database
function getEmailSetting($key, $default = '') {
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

/**
 * Send an email using configured method (mail() or SMTP)
 */
function sendEmail($to, $subject, $htmlBody, $textBody = null) {
    $fromEmail = getEmailSetting('email_from', 'noreply@projecttracker.com');
    $fromName = getEmailSetting('email_from_name', 'ProjectTracker');
    $mailer = getEmailSetting('email_mailer', 'mail'); // 'mail' or 'smtp'
    
    // Fallback to text body if not provided
    if (!$textBody) {
        $textBody = strip_tags($htmlBody);
    }
    
    $headers = [];
    $headers[] = "From: " . $fromName . " <" . $fromEmail . ">";
    $headers[] = "Reply-To: " . $fromEmail;
    $headers[] = "MIME-Version: 1.0";
    $headers[] = "Content-Type: text/html; charset=UTF-8";
    $headers[] = "X-Mailer: ProjectTracker/" . (defined('APP_VERSION') ? APP_VERSION : '1.0.0');
    
    $headerStr = implode("\r\n", $headers);
    
    if ($mailer === 'smtp') {
        return sendEmailSMTP($to, $subject, $htmlBody, $fromEmail, $fromName, $headers);
    }
    
    // Default: PHP mail()
    return @mail($to, $subject, $htmlBody, $headerStr);
}

/**
 * Send email via SMTP
 */
function sendEmailSMTP($to, $subject, $htmlBody, $fromEmail, $fromName, $headers) {
    $host = getEmailSetting('smtp_host', 'smtp.gmail.com');
    $port = intval(getEmailSetting('smtp_port', '587'));
    $username = getEmailSetting('smtp_username', '');
    $password = getEmailSetting('smtp_password', '');
    $encryption = getEmailSetting('smtp_encryption', 'tls'); // tls or ssl
    
    if (empty($username) || empty($password)) {
        error_log("ProjectTracker: SMTP credentials not configured");
        return false;
    }
    
    $errno = 0;
    $errstr = '';
    
    // Open connection
    $proto = ($encryption === 'ssl') ? 'ssl://' : 'tcp://';
    $fp = @fsockopen($proto . $host, $port, $errno, $errstr, 30);
    
    if (!$fp) {
        error_log("ProjectTracker: SMTP connection failed: $errstr ($errno)");
        return false;
    }
    
    // Read server greeting
    $response = fgets($fp, 512);
    
    // EHLO
    fputs($fp, "EHLO projecttracker\r\n");
    $response = fread($fp, 512);
    while (substr($response, 3, 1) == '-') {
        $response = fgets($fp, 512);
    }
    
    // Start TLS if needed
    if ($encryption === 'tls') {
        fputs($fp, "STARTTLS\r\n");
        $response = fgets($fp, 512);
        if (substr($response, 0, 3) == '220') {
            stream_context_set_option($fp, 'ssl', 'verify_peer', false);
            stream_context_set_option($fp, 'ssl', 'verify_peer_name', false);
            stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            // Re-EHLO after TLS
            fputs($fp, "EHLO projecttracker\r\n");
            $response = fread($fp, 512);
            while (substr($response, 3, 1) == '-') {
                $response = fgets($fp, 512);
            }
        }
    }
    
    // AUTH LOGIN
    fputs($fp, "AUTH LOGIN\r\n");
    $response = fgets($fp, 512);
    
    fputs($fp, base64_encode($username) . "\r\n");
    $response = fgets($fp, 512);
    
    fputs($fp, base64_encode($password) . "\r\n");
    $response = fgets($fp, 512);
    
    if (substr($response, 0, 3) != '235') {
        error_log("ProjectTracker: SMTP auth failed: $response");
        fclose($fp);
        return false;
    }
    
    // MAIL FROM
    fputs($fp, "MAIL FROM:<" . $fromEmail . ">\r\n");
    $response = fgets($fp, 512);
    
    // RCPT TO
    fputs($fp, "RCPT TO:<" . $to . ">\r\n");
    $response = fgets($fp, 512);
    
    // DATA
    fputs($fp, "DATA\r\n");
    $response = fgets($fp, 512);
    
    // Build message
    $message = "From: " . $fromName . " <" . $fromEmail . ">\r\n";
    $message .= "To: " . $to . "\r\n";
    $message .= "Subject: " . $subject . "\r\n";
    $message .= "MIME-Version: 1.0\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "X-Mailer: ProjectTracker\r\n";
    $message .= "\r\n";
    $message .= $htmlBody . "\r\n";
    $message .= ".\r\n";
    
    fputs($fp, $message);
    $response = fgets($fp, 512);
    
    // QUIT
    fputs($fp, "QUIT\r\n");
    $response = fgets($fp, 512);
    
    fclose($fp);
    return true;
}

/**
 * Build HTML email template
 */
function buildEmailTemplate($title, $content, $actionUrl = null, $actionText = null) {
    $appName = defined('APP_NAME') ? APP_NAME : 'ProjectTracker';
    $companyName = defined('COMPANY_NAME') ? COMPANY_NAME : '';
    
    $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin:0; padding:0; background-color:#0f172a; font-family:\'Segoe UI\',Tahoma,Geneva,Verdana,sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#0f172a; padding:40px 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color:#1e293b; border-radius:12px; border:1px solid #334155; overflow:hidden;">
                    <!-- Header -->
                    <tr>
                        <td style="background:linear-gradient(135deg, #6c5ce7, #a29bfe); padding:30px; text-align:center;">
                            <h1 style="color:white; margin:0; font-size:22px; font-weight:700;">📋 ' . htmlspecialchars($appName) . '</h1>
                        </td>
                    </tr>
                    <!-- Content -->
                    <tr>
                        <td style="padding:30px;">
                            <h2 style="color:#f1f5f9; margin:0 0 16px; font-size:18px;">' . htmlspecialchars($title) . '</h2>
                            <div style="color:#94a3b8; font-size:14px; line-height:1.7;">' . $content . '</div>';
    
    if ($actionUrl && $actionText) {
        $html .= '<div style="text-align:center; margin:28px 0 12px;">
                            <a href="' . htmlspecialchars($actionUrl) . '" style="display:inline-block; background:#6c5ce7; color:white; text-decoration:none; padding:12px 28px; border-radius:8px; font-weight:600; font-size:14px;">' . htmlspecialchars($actionText) . '</a>
                        </div>';
    }
    
    $html .= '</td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="background:#0f172a; padding:20px; text-align:center; border-top:1px solid #334155;">
                            <p style="color:#64748b; margin:0; font-size:12px;">';
    
    if ($companyName) {
        $html .= htmlspecialchars($companyName) . ' &middot; ';
    }
    
    $html .= 'Powered by ' . htmlspecialchars($appName) . '</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    
    return $html;
}

/**
 * Send email notification for task assignment
 */
function sendTaskAssignmentEmail($userId, $taskTitle, $projectName, $assignedBy) {
    $user = getUserById($userId);
    if (!$user || !$user['email']) return false;
    if (getEmailSetting('email_notifications', '1') !== '1') return false;
    if (!getNotificationPreference($userId, 'email_task_assigned')) return false;
    
    $baseUrl = getBaseUrl();
    $subject = "You've been assigned a task: $taskTitle";
    $content = '<p style="color:#e2e8f0; margin:0 0 12px;">Hi <strong>' . htmlspecialchars($user['name']) . '</strong>,</p>'
        . '<p style="color:#94a3b8; margin:0 0 8px;"><strong>' . htmlspecialchars($assignedBy) . '</strong> assigned you a task in project <strong>' . htmlspecialchars($projectName) . '</strong>.</p>'
        . '<div style="background:#1e293b; border:1px solid #334155; border-radius:8px; padding:16px; margin:16px 0;">'
        . '<p style="color:#f1f5f9; margin:0; font-weight:600;">' . htmlspecialchars($taskTitle) . '</p>'
        . '</div>';
    
    return sendEmail($user['email'], $subject, buildEmailTemplate("New Task Assigned", $content, $baseUrl . '/tasks.php', 'View Task'));
}

/**
 * Send email notification for project creation
 */
function sendProjectCreatedEmail($userId, $projectName, $createdBy) {
    $user = getUserById($userId);
    if (!$user || !$user['email']) return false;
    if (getEmailSetting('email_notifications', '1') !== '1') return false;
    if (!getNotificationPreference($userId, 'email_project_created')) return false;
    
    $baseUrl = getBaseUrl();
    $subject = "New project created: $projectName";
    $content = '<p style="color:#e2e8f0; margin:0 0 12px;">Hi <strong>' . htmlspecialchars($user['name']) . '</strong>,</p>'
        . '<p style="color:#94a3b8; margin:0 0 8px;"><strong>' . htmlspecialchars($createdBy) . '</strong> created a new project.</p>'
        . '<div style="background:#1e293b; border:1px solid #334155; border-radius:8px; padding:16px; margin:16px 0;">'
        . '<p style="color:#f1f5f9; margin:0; font-weight:600;">' . htmlspecialchars($projectName) . '</p>'
        . '</div>';
    
    return sendEmail($user['email'], $subject, buildEmailTemplate("New Project Created", $content, $baseUrl . '/projects.php', 'View Projects'));
}

/**
 * Send email notification for task completion
 */
function sendTaskCompletedEmail($userId, $taskTitle, $projectName, $completedBy) {
    $user = getUserById($userId);
    if (!$user || !$user['email']) return false;
    if (getEmailSetting('email_notifications', '1') !== '1') return false;
    if (!getNotificationPreference($userId, 'email_task_completed')) return false;
    
    $baseUrl = getBaseUrl();
    $subject = "Task completed: $taskTitle";
    $content = '<p style="color:#e2e8f0; margin:0 0 12px;">Hi <strong>' . htmlspecialchars($user['name']) . '</strong>,</p>'
        . '<p style="color:#94a3b8; margin:0 0 8px;">The task <strong>' . htmlspecialchars($taskTitle) . '</strong> in project <strong>' . htmlspecialchars($projectName) . '</strong> has been completed.</p>'
        . '<div style="background:#1e293b; border:1px solid #334155; border-radius:8px; padding:16px; margin:16px 0;">'
        . '<p style="color:#6c5ce7; margin:0; font-weight:600;">✅ Completed by ' . htmlspecialchars($completedBy) . '</p>'
        . '</div>';
    
    return sendEmail($user['email'], $subject, buildEmailTemplate("Task Completed", $content, $baseUrl . '/tasks.php', 'View Tasks'));
}

/**
 * Send email notification for project status change
 */
function sendProjectStatusEmail($userId, $projectName, $newStatus, $changedBy) {
    $user = getUserById($userId);
    if (!$user || !$user['email']) return false;
    if (getEmailSetting('email_notifications', '1') !== '1') return false;
    if (!getNotificationPreference($userId, 'email_project_updated')) return false;
    
    $baseUrl = getBaseUrl();
    $statusLabels = ['planning' => 'Planning', 'active' => 'Active', 'on_hold' => 'On Hold', 'completed' => 'Completed'];
    $statusLabel = $statusLabels[$newStatus] ?? $newStatus;
    
    $subject = "Project status updated: $projectName";
    $content = '<p style="color:#e2e8f0; margin:0 0 12px;">Hi <strong>' . htmlspecialchars($user['name']) . '</strong>,</p>'
        . '<p style="color:#94a3b8; margin:0 0 8px;">The status of project <strong>' . htmlspecialchars($projectName) . '</strong> has been changed to <strong>' . htmlspecialchars($statusLabel) . '</strong> by <strong>' . htmlspecialchars($changedBy) . '</strong>.</p>';
    
    return sendEmail($user['email'], $subject, buildEmailTemplate("Project Status Updated", $content, $baseUrl . '/projects.php', 'View Projects'));
}

/**
 * Get user by ID
 */
function getUserById($userId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Get base URL for email links
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    return $protocol . '://' . $host . $path;
}
