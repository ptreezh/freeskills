<?php
// FreeAgentSkills.com - Microsoft OAuth Callback
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';

session_start();

$auth = new Auth();

// Check for errors
if (isset($_GET['error'])) {
    header('Location: ' . APP_URL . '/login?error=' . urlencode($_GET['error']));
    exit;
}

// Verify state
if (!isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    header('Location: ' . APP_URL . '/login?error=invalid_state');
    exit;
}

// Get authorization code
$code = $_GET['code'] ?? '';

if (!$code) {
    header('Location: ' . APP_URL . '/login?error=no_code');
    exit;
}

// Login with Microsoft
$result = $auth->loginWithMicrosoft($code);

if ($result['success']) {
    $_SESSION['user'] = $result['user'];
    header('Location: ' . APP_URL . '/dashboard');
} else {
    header('Location: ' . APP_URL . '/login?error=' . urlencode($result['message']));
}
