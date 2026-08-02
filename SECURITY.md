<![CDATA[<div align="center">

# 🔒 ProjectTracker Security Documentation

### Security Architecture & Implementation Guide

---

[![Security](https://img.shields.io/badge/Security-Implemented-green?style=for-the-badge)](SECURITY.md)
[![OWASP](https://img.shields.io/badge/OWASP-Compliant-blue?style=for-the-badge)](https://owasp.org)
[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)

---

</div>

## 📋 Table of Contents

- [Overview](#-overview)
- [Security Architecture](#-security-architecture)
- [Authentication System](#-authentication-system)
- [Authorization & Access Control](#-authorization--access-control)
- [CSRF Protection](#-csrf-protection)
- [SQL Injection Prevention](#-sql-injection-prevention)
- [XSS Prevention](#-xss-prevention)
- [Session Security](#-session-security)
- [Password Security](#-password-security)
- [File Upload Security](#-file-upload-security)
- [Activity Logging & Audit Trail](#-activity-logging--audit-trail)
- [Installation Security](#-installation-security)
- [Security Configuration](#-security-configuration)
- [Best Practices](#-best-practices)
- [Security Checklist](#-security-checklist)

---

## 🔍 Overview

ProjectTracker implements a multi-layered security architecture following industry best practices and OWASP guidelines. This document details all security measures implemented throughout the system.

### Security Principles

| Principle | Implementation |
|-----------|----------------|
| **Defense in Depth** | Multiple security layers protect against various attack vectors |
| **Least Privilege** | Users only have access to resources they need |
| **Secure Defaults** | System ships with secure configurations |
| **Fail Securely** | Errors don't expose sensitive information |
| **Input Validation** | All user input is validated and sanitized |

---

## 🏗️ Security Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    SECURITY LAYERS                          │
├─────────────────────────────────────────────────────────────┤
│  Layer 1: Authentication                                     │
│  ├── Password hashing (bcrypt)                              │
│  ├── Session management                                     │
│  └── Login attempt tracking                                 │
├─────────────────────────────────────────────────────────────┤
│  Layer 2: Authorization                                      │
│  ├── Role-based access control (RBAC)                       │
│  ├── Permission system (32 permissions)                     │
│  └── Resource-level access checks                           │
├─────────────────────────────────────────────────────────────┤
│  Layer 3: Input Validation                                   │
│  ├── CSRF token verification                                │
│  ├── SQL injection prevention (prepared statements)         │
│  ├── XSS prevention (output encoding)                       │
│  └── File upload validation                                 │
├─────────────────────────────────────────────────────────────┤
│  Layer 4: Session Security                                   │
│  ├── Session regeneration                                   │
│  ├── Session timeout                                        │
│  └── Secure session configuration                           │
├─────────────────────────────────────────────────────────────┤
│  Layer 5: Audit & Monitoring                                 │
│  ├── Activity logging                                       │
│  ├── Login tracking                                         │
│  └── Error logging                                          │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔐 Authentication System

### Password Hashing

**Implementation:** `password_hash()` with bcrypt algorithm

```php
// Hashing passwords
$hash = password_hash($password, PASSWORD_DEFAULT);

// Verifying passwords
if (password_verify($password, $user['password'])) {
    // Password is correct
}
```

**Security Features:**
- ✅ Uses bcrypt (one of the strongest hashing algorithms)
- ✅ Automatic salt generation
- ✅ Cost factor of 10 (default)
- ✅ Never stores plaintext passwords

**Files:** `includes/auth.php`, `index.php`, `register.php`, `password_reset.php`, `user_create.php`, `user_edit.php`, `user_profile.php`

### Login Process

```php
// index.php - Login handler
if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true); // Regenerate session ID
    $_SESSION['user_id'] = $user['id'];
    header('Location: dashboard.php');
    exit;
}
```

**Security Features:**
- ✅ Session ID regenerated on login (prevents session fixation)
- ✅ Generic error messages (doesn't reveal if username exists)
- ✅ CSRF protection on login form
- ✅ Configurable login attempt limits

### Password Reset

**Implementation:** Token-based reset system

```php
// Generate reset token
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Store in database
$stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
$stmt->execute([$token, $expires, $user['id']]);

// Reset link format
$resetLink = "password_reset.php?email=$email&token=$token";
```

**Security Features:**
- ✅ Cryptographically secure token generation
- ✅ 1-hour token expiration
- ✅ Token cleared after successful reset
- ✅ Email verification required

---

## 👥 Authorization & Access Control

### Role-Based Access Control (RBAC)

**Database Tables:**
```sql
-- Permissions table
CREATE TABLE permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL
);

-- Role-permission mapping
CREATE TABLE role_permissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role VARCHAR(50) NOT NULL,
    permission_id INT,
    FOREIGN KEY (permission_id) REFERENCES permissions(id)
);
```

### Permission Categories & Permissions

| Category | Permissions |
|----------|-------------|
| **Projects** | `projects.view`, `projects.create`, `projects.edit`, `projects.delete` |
| **Tasks** | `tasks.view`, `tasks.create`, `tasks.edit`, `tasks.delete`, `tasks.assign` |
| **Team** | `team.view`, `team.create`, `team.edit`, `team.delete` |
| **Departments** | `departments.view`, `departments.create`, `departments.edit`, `departments.delete`, `departments.orgchart` |
| **Finance** | `finance.view`, `finance.create`, `finance.edit`, `finance.delete`, `finance.invoices`, `finance.budget`, `finance.reports` |
| **Reports** | `reports.view`, `reports.project`, `reports.task`, `reports.team` |
| **Sprints** | `sprints.view`, `sprints.create`, `sprints.edit`, `sprints.delete` |
| **Settings** | `settings.view`, `settings.edit`, `settings.users` |

### Default Role Assignments

| Role | Access Level |
|------|--------------|
| **Admin** | All 32 permissions |
| **Member** | Basic permissions (view projects/tasks/team, create/edit tasks, view sprints) |

### Permission Check Functions

```php
// Check if user has permission
function hasPermission($permission) {
    $permissions = getUserPermissions();
    return in_array($permission, $permissions);
}

// Require permission (redirects if not authorized)
function requirePermission($permission) {
    if (!hasPermission($permission)) {
        setFlash('error', 'You do not have permission to access this page.');
        header('Location: dashboard.php');
        exit;
    }
}

// Require admin role
function requireAdmin() {
    if (!isAdmin()) {
        setFlash('error', 'You do not have permission to perform this action.');
        header('Location: dashboard.php');
        exit;
    }
}
```

### Permission Caching

Permissions are cached in the session to avoid repeated database queries:

```php
function getUserPermissions($userId = null) {
    // Check session cache first
    if (isset($_SESSION['user_permissions']) && 
        $_SESSION['user_permissions']['user_id'] === $userId) {
        return $_SESSION['user_permissions']['permissions'];
    }
    
    // ... fetch from database ...
    
    // Cache in session
    $_SESSION['user_permissions'] = [
        'user_id' => $userId,
        'permissions' => $permissions
    ];
    
    return $permissions;
}

function clearPermissionCache() {
    unset($_SESSION['user_permissions']);
}
```

**Files:** `includes/auth.php`, `permissions.php`, `includes/header.php`

---

## 🛡️ CSRF Protection

### Token Generation

```php
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
```

### Token Verification

```php
function verifyCsrfToken() {
    if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}
```

### Usage in Forms

```php
// HTML Form
<form method="POST" action="project_create.php">
    <!-- Form fields -->
    <?= csrfField() ?>
    <button type="submit">Create Project</button>
</form>

// PHP Handler
if (!verifyCsrfToken()) {
    setFlash('error', 'Invalid security token. Please try again.');
    header('Location: project_create.php');
    exit;
}
```

### AJAX Requests

```javascript
// Include CSRF token in AJAX requests
formData.append('csrf_token', '<?= generateCsrfToken() ?>');

// Or use header
fetch('/api/endpoint', {
    method: 'POST',
    headers: {
        'X-CSRF-Token': csrfToken
    },
    body: data
});
```

**Coverage:** All POST/PUT/DELETE operations across the entire application

---

## 💉 SQL Injection Prevention

### Prepared Statements

All database queries use PDO prepared statements with parameter binding:

```php
// ❌ VULNERABLE - Never do this
$query = "SELECT * FROM users WHERE email = '$email'";

// ✅ SECURE - Always use prepared statements
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();
```

### Input Validation

```php
// Validate numeric inputs
$id = intval($_GET['id']);

// Validate email
$email = filter_var($_POST['email'], FILTER_VALIDATE_EMAIL);

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$', $date)) {
    $error = 'Invalid date format';
}
```

### Query Examples

```php
// INSERT with prepared statements
$stmt = $pdo->prepare("INSERT INTO projects (name, description, status) VALUES (?, ?, ?)");
$stmt->execute([$name, $description, $status]);

// UPDATE with prepared statements
$stmt = $pdo->prepare("UPDATE tasks SET status = ? WHERE id = ?");
$stmt->execute([$status, $taskId]);

// DELETE with prepared statements
$stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
$stmt->execute([$taskId]);

// SELECT with multiple parameters
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE project_id = ? AND assigned_to = ? AND status = ?");
$stmt->execute([$projectId, $memberId, $status]);
```

### Dynamic Query Building

```php
// Safe dynamic query building with parameter binding
$where = "WHERE 1=1";
$params = [];

if ($projectId) {
    $where .= " AND project_id = ?";
    $params[] = $projectId;
}

if ($status) {
    $where .= " AND status = ?";
    $params[] = $status;
}

$stmt = $pdo->prepare("SELECT * FROM tasks $where ORDER BY created_at DESC");
$stmt->execute($params);
```

---

## 🧹 XSS Prevention

### Output Encoding

All user input is sanitized before output using the `sanitize()` function:

```php
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}
```

### Usage Examples

```php
<!-- Text output -->
<h1><?= sanitize($project['name']) ?></h1>
<p><?= sanitize($task['description']) ?></p>

<!-- Attribute values -->
<input value="<?= sanitize($user['email']) ?>">
<img src="<?= sanitize($avatar_url) ?>" alt="<?= sanitize($user['name']) ?>">

<!-- JavaScript context (escape for JS) -->
<script>
    const userName = '<?= addslashes(sanitize($user['name'])) ?>';
</script>
```

### Protection Against

- ✅ Stored XSS (malicious data stored in database)
- ✅ Reflected XSS (malicious data in URL parameters)
- ✅ DOM-based XSS (client-side JavaScript injection)

---

## 🔑 Session Security

### Session Configuration

```php
// Session started in includes/auth.php
session_start();

// Security settings should be configured in php.ini:
// session.cookie_httponly = 1    (Prevents JavaScript access)
// session.cookie_secure = 1     (HTTPS only)
// session.use_strict_mode = 1   (Rejects uninitialized session IDs)
```

### Session Regeneration

```php
// On login
session_regenerate_id(true); // Delete old session, create new one

// Prevents session fixation attacks
```

### Session Destruction

```php
// On logout
function logout() {
    session_start();
    session_destroy();
    header('Location: index.php');
    exit;
}
```

### Session Timeout

Configurable via Settings > Security:

```php
// Check session timeout
$timeout = getSetting('session_timeout', 30); // minutes
if (isset($_SESSION['last_activity']) && 
    (time() - $_SESSION['last_activity'] > $timeout * 60)) {
    session_unset();
    session_destroy();
    header('Location: index.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();
```

---

## 🔒 Password Security

### Requirements

Configurable via Settings > Security:

| Setting | Default | Description |
|---------|---------|-------------|
| `min_password_length` | 8 | Minimum password length |
| Password complexity | Optional | Uppercase, lowercase, numbers, symbols |

### Hashing Implementation

```php
// Using PASSWORD_DEFAULT (currently bcrypt)
$hash = password_hash($password, PASSWORD_DEFAULT);

// Cost factor is automatically set to 10
// Salt is automatically generated
```

### Password Reset Security

```php
// Generate cryptographically secure token
$token = bin2hex(random_bytes(32)); // 64 character hex string

// Set expiration (1 hour)
$expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

// Clear token after successful reset
$stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?");
```

---

## 📁 File Upload Security

### Validation

```php
function uploadTaskAttachment($taskId, $file, $userId) {
    // Validate file size (10MB max)
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['success' => false, 'error' => 'File too large (max 10MB)'];
    }
    
    // Validate file type
    $allowedTypes = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf', 'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'text/plain', 'text/csv'
    ];
    
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'error' => 'File type not allowed'];
    }
    
    // Generate secure filename
    $storedName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '', basename($file['name']));
    
    // ... save file ...
}
```

### Security Features

- ✅ File type whitelist (only allowed MIME types)
- ✅ File size limits
- ✅ Random filename generation (prevents path traversal)
- ✅ Upload directory outside web root (recommended)
- ✅ No PHP execution in upload directories

### Apache Configuration

```apache
# uploads/.htaccess
<FilesMatch "\.php$">
    Deny from all
</FilesMatch>
```

---

## 📝 Activity Logging & Audit Trail

### Log Structure

```sql
CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(50),
    entity_id INT,
    details TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Logging Function

```php
function logActivity($action, $entityType = null, $entityId = null, $details = null) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([
        $_SESSION['user_id'] ?? null, 
        $action, 
        $entityType, 
        $entityId, 
        $details
    ]);
}
```

### Tracked Activities

| Category | Actions |
|----------|---------|
| **Authentication** | login, logout, password_reset, register |
| **Projects** | create, update, delete, archive |
| **Tasks** | create, update, delete, assign, complete |
| **Team** | add_member, update_member, remove_member |
| **Finance** | create_transaction, update_transaction, create_invoice |
| **Admin** | update_settings, manage_users, manage_permissions |
| **System** | backup, cleanup, module_install, module_uninstall |

---

## 🚀 Installation Security

### Setup Wizard

```php
// setup.php - Secure installation process
1. Database connection test
2. Table creation with proper charset (utf8mb4)
3. Admin account creation with hashed password
4. System settings initialization
5. Installation marker file creation
```

### Installation Marker

```php
// config/installed.php - Prevents reinstallation
<?php return true; ?>

// Check in auth.php
$isInstalled = file_exists(__DIR__ . '/../config/installed.php');
if (!$isInstalled) {
    header('Location: setup.php');
    exit;
}
```

---

## ⚙️ Security Configuration

### Settings > Security Options

| Setting | Description | Default |
|---------|-------------|---------|
| `min_password_length` | Minimum password length | 8 |
| `session_timeout` | Session timeout in minutes | 30 |
| `max_login_attempts` | Max failed login attempts before lockout | 5 |
| `enable_notifications` | Enable system notifications | 1 |

### Recommended php.ini Settings

```ini
; Session security
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
session.use_only_cookies = 1
session.cookie_samesite = Strict

; Error handling (production)
display_errors = 0
log_errors = 1
error_log = /path/to/error.log

; File uploads
upload_max_filesize = 10M
post_max_size = 12M
max_file_uploads = 5
```

### Apache/Nginx Security Headers

```apache
# Apache .htaccess
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always set Content-Security-Policy "default-src 'self'"
    Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
</IfModule>
```

```nginx
# Nginx configuration
add_header X-Content-Type-Options nosniff always;
add_header X-Frame-Options DENY always;
add_header X-XSS-Protection "1; mode=block" always;
add_header Referrer-Policy "strict-origin-when-cross-origin" always;
add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;
```

---

## ✅ Best Practices

### For Developers

1. **Always use prepared statements** for database queries
2. **Sanitize all output** using the `sanitize()` function
3. **Verify CSRF tokens** on all form submissions
4. **Check permissions** before displaying or allowing actions
5. **Validate input** on both client and server side
6. **Log important actions** for audit trail

### For Administrators

1. **Keep PHP updated** to the latest stable version
2. **Use HTTPS** in production
3. **Set secure file permissions** (644 for files, 755 for directories)
4. **Regular backups** of database and files
5. **Monitor activity logs** for suspicious behavior
6. **Strong passwords** for all admin accounts

### For Deployment

1. **Disable debug mode** in production
2. **Set proper file permissions**
3. **Configure security headers**
4. **Enable error logging** (not display)
5. **Use environment variables** for sensitive config
6. **Regular security updates**

---

## 📋 Security Checklist

### Before Deployment

- [ ] PHP version 8.0+ installed
- [ ] MySQL 5.7+ / MariaDB 10.3+ installed
- [ ] PHP extensions: PDO, MySQL, JSON, mbstring
- [ ] HTTPS configured
- [ ] Security headers configured
- [ ] Error display disabled
- [ ] Error logging enabled
- [ ] File permissions set correctly
- [ ] Upload directory protected
- [ ] Database credentials secured

### Application Security

- [ ] All forms use CSRF tokens
- [ ] All database queries use prepared statements
- [ ] All output is sanitized
- [ ] Passwords are hashed with bcrypt
- [ ] Sessions are regenerated on login
- [ ] Session timeout configured
- [ ] Permissions are enforced
- [ ] Activity logging enabled
- [ ] File uploads validated
- [ ] Error messages don't leak info

### Ongoing Security

- [ ] Regular backups
- [ ] Monitor activity logs
- [ ] Update PHP and dependencies
- [ ] Review user permissions
- [ ] Audit admin accounts
- [ ] Test security measures

---

## 🔗 Additional Resources

- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [OWASP PHP Security Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/PHP_Security_Cheat_Sheet.html)
- [PHP Security Best Practices](https://www.php.net/manual/en/security.php)
- [MySQL Security Best Practices](https://dev.mysql.com/doc/refman/8.0/en/security.html)

---

<div align="center">

**🔒 Security is everyone's responsibility!**

For security issues or vulnerabilities, please report responsibly.

</div>
]]>