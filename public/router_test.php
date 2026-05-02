<?php
// Test if router.php is being called
error_log("Router.php was called for: " . $_SERVER['REQUEST_URI'], 0);

// This is the exact code from router.php
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_uri = ltrim($request_uri, '/');

error_log("Parsed request URI: " . $request_uri, 0);

$routes = [
    'index.php',
    'browse.php',
    'search.php',
    'upload.php',
    'skill.php',
    'login.php',
    'register.php',
    'settings.php',
    'profile.php',
    'api/comment.php',
    'api/user.php'
];

if ($request_uri === '' || $request_uri === '/') {
    error_log("Loading index.php", 0);
    include __DIR__.'/index.php';
} elseif (file_exists(__DIR__ . '/' . $request_uri) && in_array($request_uri, $routes)) {
    error_log("Loading specific route: $request_uri", 0);
    include __DIR__ . '/' . $request_uri;
} elseif (preg_match('/^api\/.*\.php$/', $request_uri) && file_exists(__DIR__ . '/' . $request_uri)) {
    error_log("Loading API route: $request_uri", 0);
    include __DIR__ . '/' . $request_uri;
} elseif (preg_match('/\.(?:png|jpg|jpeg|gif|css|js|ico|webmanifest|svg|ttf|woff|woff2|pdf)$/', $_SERVER["REQUEST_URI"])) {
    error_log("Static file request - returning false", 0);
    return false;
} else {
    error_log("Fallback to index.php", 0);
    include __DIR__.'/index.php';
}