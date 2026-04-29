<?php
// Logout handler
require_once __DIR__ . '/../includes/auth.php';

logoutUser();
header('Location: ' . SITE_URL . '/index.php?message=logged_out');
exit;