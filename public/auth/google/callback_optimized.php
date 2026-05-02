<?php
/**
 * Optimized Google OAuth Callback
 * Handles Google OAuth with mock support for testing
 */

// Set correct paths
define('__DIR__', dirname(__FILE__));

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/optimized_auth.php';
require_once __DIR__ . '/../../includes/mock_oauth_config.php';

$auth = new OptimizedAuth();

// Get authorization code
$code = $_GET['code'] ?? '';

if (empty($code)) {
    header('Location: /?login=failed&reason=no_code');
    exit;
}

// Handle OAuth callback
$result = $auth->handleGoogleCallback($code);

if ($result['success']) {
    header('Location: /?login=success&provider=google');
} else {
    header('Location: /?login=failed&reason=oauth_error');
}
?>
