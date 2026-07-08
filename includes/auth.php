<?php
// Authentication and Session Management

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

// Redirect to login if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        redirectTo(getBaseURL() . "/login.php");
        exit();
    }
}

// Check user role
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    return $_SESSION['role'] == $role;
}

// Require specific role
function requireRole($role) {
    requireLogin();
    if (is_array($role)) {
        if (!in_array($_SESSION['role'], $role)) {
            redirectTo(getBaseURL() . "/");
            exit();
        }
    } else {
        if (!hasRole($role)) {
            redirectTo(getBaseURL() . "/");
            exit();
        }
    }
}

// Redirect safely even if a page accidentally included layout output first.
function redirectTo($url) {
    if (!headers_sent()) {
        header("Location: " . $url);
    } else {
        echo '<script>window.location.href = ' . json_encode($url) . ';</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"></noscript>';
    }
}

// Get base URL
function getBaseURL() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];

    // Get the directory containing the project root
    // If we are in /admin/products.php, SCRIPT_NAME is /admin/products.php
    // We want the base path to be /
    $script_path = $_SERVER['SCRIPT_NAME'];
    $path_parts = explode('/', trim($script_path, '/'));

    // List of known top-level directories to exclude from base path
    $subdirs = ['admin', 'customer', 'owner', 'staff', 'supplier', 'includes', 'assets'];

    $base_parts = [];
    foreach ($path_parts as $part) {
        if (in_array($part, $subdirs) || strpos($part, '.php') !== false) {
            break;
        }
        $base_parts[] = $part;
    }

    $basePath = '/' . implode('/', $base_parts);
    $baseURL = $protocol . '://' . $host . rtrim($basePath, '/');
    return rtrim($baseURL, '/');
}

// Logout function
function logout() {
    session_destroy();
    unset($_SESSION);
    redirectTo(getBaseURL() . "/login.php");
    exit();
}

// Get user info from session
function getUserInfo() {
    if (isLoggedIn()) {
        return array(
            'id' => $_SESSION['user_id'],
            'name' => $_SESSION['user_name'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['role'],
            'shop_id' => $_SESSION['shop_id'] ?? null
        );
    }
    return null;
}

// CSRF Protection
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

function csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

// Password hashing
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function generateUniqueUsername($email, $fullName = '') {
    global $conn;

    $source = trim(explode('@', $email)[0] ?? '');
    if ($source === '') {
        $source = trim($fullName);
    }

    $base = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', $source));
    $base = trim($base, '_');
    if ($base === '') {
        $base = 'user';
    }
    $base = substr($base, 0, 40);

    $username = $base;
    $counter = 1;

    while (true) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();

        if (!$exists) {
            return $username;
        }

        $suffix = '_' . $counter++;
        $username = substr($base, 0, 50 - strlen($suffix)) . $suffix;
    }
}
?>
