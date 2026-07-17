<?php
// Start session if not already active
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// App constants
define('APP_NAME', 'Embilipitiya Royal College Student Attendance Management and Marks System');

// Auto-detect BASE_URL based on the request script path
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
$dirName = dirname($scriptName);
$baseUrl = ($dirName === '/' || $dirName === '\\') ? '' : str_replace('\\', '/', $dirName);
define('BASE_URL', $baseUrl);

define('UPLOAD_DIR', __DIR__ . '/../public/uploads/');

// SMTP Settings
$mailConfigPath = __DIR__ . '/mail.php';
if (file_exists($mailConfigPath)) {
    $mailConfig = require $mailConfigPath;
} else {
    $mailConfig = [
        'gmail_address' => '',
        'gmail_app_password' => '',
        'sender_name' => 'Embilipitiya Royal College'
    ];
}

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', $mailConfig['gmail_address']);
define('SMTP_PASSWORD', $mailConfig['gmail_app_password']);
define('SMTP_FROM_EMAIL', $mailConfig['gmail_address']);
define('SMTP_FROM_NAME', $mailConfig['sender_name']);

// Ensure upload directory exists
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0777, true);
}

// Helper: Redirect to url
function redirect($path) {
    header("Location: " . BASE_URL . $path);
    exit;
}

// Helper: Clean user inputs
function cleanInput($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Helper: Flash messages
function setFlash($key, $message) {
    $_SESSION['flash'][$key] = $message;
}

function getFlash($key) {
    if (isset($_SESSION['flash'][$key])) {
        $message = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $message;
    }
    return null;
}

function hasFlash($key) {
    return isset($_SESSION['flash'][$key]);
}

// Authentication Helpers
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getLoggedInUser() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'],
            'role' => $_SESSION['role'],
            'name' => $_SESSION['display_name'] ?? $_SESSION['username']
        ];
    }
    return null;
}

function requireLogin() {
    if (!isLoggedIn()) {
        setFlash('danger', 'You must log in to access this page.');
        redirect('/index.php?route=auth/login');
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        setFlash('danger', 'Unauthorized access.');
        if ($_SESSION['role'] === 'admin') {
            redirect('/index.php?route=admin/dashboard');
        } else {
            redirect('/index.php?route=teacher/dashboard');
        }
    }
}

// Helper: Get IP address
function getIpAddress() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

// Helper: Log User Activity
function logActivity($action, $details = null) {
    try {
        $db = Database::getConnection();
        $userId = $_SESSION['user_id'] ?? null;
        $ip = getIpAddress();
        
        $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$userId, $action, $details, $ip]);
    } catch (Exception $e) {
        // Fail silently or write to system error log to avoid interrupting the application flow
        error_log("Failed to log activity: " . $e->getMessage());
    }
}
