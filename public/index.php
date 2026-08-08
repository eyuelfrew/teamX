<?php
/**
 * ProjectTracker - Front Controller
 * 
 * All requests are routed through this file.
 */

// Define application path
define('APP_PATH', __DIR__ . '/../');
define('PUBLIC_PATH', __DIR__);

// Load autoloader (handles session start via includes/helpers.php)
require_once APP_PATH . 'vendor/autoload.php';

// Load legacy config for backward compatibility
// (config/database.php also configures production-safe error reporting)
require_once APP_PATH . 'config/database.php';
require_once APP_PATH . 'includes/auth.php';

// Error reporting is configured in config/database.php (APP_DEBUG aware).
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', false);
}
if (!APP_DEBUG) {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
}

// Initialize the application
use App\Core\App;
use App\Core\Router;

$app = App::getInstance();

// Register router
$app->bind('router', function() {
    return new Router();
}, true);

// Register legacy functions
$app->bind('functions', function() {
    // Load helper functions
    require_once APP_PATH . 'includes/helpers.php';
});

// Load the functions
$app->make('functions');

// Register core routes (legacy compatibility)
$router = $app->make('router');

// Dashboard
$router->get('/dashboard', function() {
    require APP_PATH . 'dashboard.php';
});

// Projects (legacy compatibility)
$router->get('/projects', function() {
    require APP_PATH . 'projects.php';
});
$router->get('/project/create', function() {
    require APP_PATH . 'project_create.php';
});
$router->post('/project/store', function() {
    require APP_PATH . 'project_create.php';
});
$router->get('/project/{id}', function($id) {
    $_GET['id'] = $id;
    require APP_PATH . 'project_view.php';
});
$router->get('/project/{id}/edit', function($id) {
    $_GET['id'] = $id;
    require APP_PATH . 'project_edit.php';
});
$router->post('/project/{id}/update', function($id) {
    $_GET['id'] = $id;
    require APP_PATH . 'project_edit.php';
});

// Tasks
$router->get('/tasks', function() {
    require APP_PATH . 'tasks.php';
});
$router->get('/task/create', function() {
    require APP_PATH . 'task_create.php';
});
$router->get('/task/{id}/edit', function($id) {
    $_GET['id'] = $id;
    require APP_PATH . 'task_edit.php';
});

// Team
$router->get('/team', function() {
    require APP_PATH . 'team.php';
});

// Departments
$router->get('/departments', function() {
    require APP_PATH . 'departments.php';
});

// Finance
$router->get('/finance', function() {
    require APP_PATH . 'finance.php';
});
$router->get('/finance/transactions', function() {
    require APP_PATH . 'finance_transactions.php';
});

// Sprints
$router->get('/sprints', function() {
    require APP_PATH . 'sprints.php';
});

// Reports
$router->get('/reports', function() {
    require APP_PATH . 'reports.php';
});

// Settings
$router->get('/settings', function() {
    require APP_PATH . 'settings.php';
});

// Users
$router->get('/users', function() {
    require APP_PATH . 'users.php';
});

// Permissions
$router->get('/permissions', function() {
    require APP_PATH . 'permissions.php';
});

// Profile
$router->get('/profile', function() {
    require APP_PATH . 'user_profile.php';
});

// API endpoints
$router->get('/api/{endpoint}', function($endpoint) {
    $apiFile = APP_PATH . "api/{$endpoint}.php";
    if (file_exists($apiFile)) {
        require $apiFile;
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'API endpoint not found']);
    }
});
$router->post('/api/{endpoint}', function($endpoint) {
    $apiFile = APP_PATH . "api/{$endpoint}.php";
    if (file_exists($apiFile)) {
        require $apiFile;
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'API endpoint not found']);
    }
});

// Load modules and their routes
$modules = glob(APP_PATH . 'modules/*/Module.php');
foreach ($modules as $moduleFile) {
    $moduleName = basename(dirname($moduleFile));
    $app->loadModule($moduleName);
}

// Dispatch the request
$router->dispatch();
