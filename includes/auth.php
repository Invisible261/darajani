<?php
// Authentication helper functions
// Include this after db.php on any page that needs auth

require_once __DIR__ . '/db.php';

/**
 * Start a secure session if one hasn't been started
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Check if a user is logged in
 * Returns user array if logged in, false if not
 */
function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

/**
 * Get the currently logged-in user's data
 * Returns user array or null
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Require a user to be logged in
 * Redirects to login page if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

/**
 * Require a user to have a specific role
 * Redirects to dashboard if wrong role
 */
function requireRole($allowedRoles) {
    requireLogin();
    
    $user = getCurrentUser();
    if (!is_array($allowedRoles)) {
        $allowedRoles = [$allowedRoles];
    }
    
    if (!in_array($user['user_role'], $allowedRoles)) {
        header('Location: dashboard.php?error=unauthorized');
        exit;
    }
}

/**
 * Log in a user by ID
 */
function loginUser($userId) {
    startSession();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

/**
 * Log out the current user
 */
function logoutUser() {
    startSession();
    $_SESSION = [];
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Get user by email
 */
function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}