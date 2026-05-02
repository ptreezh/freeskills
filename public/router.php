<?php
// Router for PHP built-in server
// Handle all requests and route to appropriate PHP files

// Parse the request URI
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_uri = ltrim($request_uri, '/');

// Define routes that should be handled by specific files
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

// Check if the requested file exists and is in our allowed routes
if ($request_uri === '' || $request_uri === '/') {
    // Root request - load index.php
    include __DIR__.'/index.php';
} elseif (file_exists(__DIR__ . '/' . $request_uri) && in_array($request_uri, $routes)) {
    // Specific route that exists - load it
    include __DIR__ . '/' . $request_uri;
} elseif (preg_match('/^api\/.*\.php$/', $request_uri) && file_exists(__DIR__ . '/' . $request_uri)) {
    // API routes
    include __DIR__ . '/' . $request_uri;
} elseif (preg_match('/\.(?:png|jpg|jpeg|gif|css|js|ico|webmanifest|svg|ttf|woff|woff2|pdf)$/', $_SERVER["REQUEST_URI"])) {
    // Static files - serve as-is
    return false;
} else {
    // Fallback to index.php for all other requests (for SPA routing)
    include __DIR__.'/index.php';
}