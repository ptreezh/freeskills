<?php
/**
 * Mock OAuth Service for Testing
 * This simulates OAuth responses for testing without real credentials
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

header('Content-Type: application/json');

// Get request method and path
$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['PATH_INFO'] ?? '/';

// Mock OAuth responses
switch (true) {
    case str_starts_with($path, '/github'):
        handleGitHubOAuth($method);
        break;
    case str_starts_with($path, '/google'):
        handleGoogleOAuth($method);
        break;
    default:
        echo json_encode(['error' => 'Unknown OAuth provider', 'path' => $path]);
        break;
}

/**
 * Handle GitHub OAuth mock
 */
function handleGitHubOAuth($method) {
    // Mock GitHub authorization endpoint
    if ($method === 'GET') {
        // Return mock auth URL
        echo json_encode([
            'provider' => 'github',
            'auth_url' => 'https://github.com/login/oauth/authorize?client_id=test_client_id&redirect_uri=http://localhost:8090/auth/github/callback&scope=user:email',
            'client_id' => 'test_github_client_id',
            'redirect_uri' => 'http://localhost:8090/auth/github/callback'
        ]);
    } elseif ($method === 'POST') {
        // Mock token exchange
        echo json_encode([
            'provider' => 'github',
            'access_token' => 'mock_github_access_token_' . uniqid(),
            'token_type' => 'bearer',
            'scope' => 'user:email',
            'user' => [
                'id' => 123456,
                'login' => 'testuser',
                'email' => 'testuser@example.com',
                'avatar_url' => 'https://avatars.githubusercontent.com/u/123456?v=4'
            ]
        ]);
    }
}

/**
 * Handle Google OAuth mock
 */
function handleGoogleOAuth($method) {
    // Mock Google authorization endpoint
    if ($method === 'GET') {
        echo json_encode([
            'provider' => 'google',
            'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth?client_id=test_client_id&redirect_uri=http://localhost:8090/auth/google/callback&response_type=code&scope=email%20profile',
            'client_id' => 'test_google_client_id',
            'redirect_uri' => 'http://localhost:8090/auth/google/callback'
        ]);
    } elseif ($method === 'POST') {
        // Mock token exchange
        echo json_encode([
            'provider' => 'google',
            'access_token' => 'mock_google_access_token_' . uniqid(),
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'user' => [
                'id' => '123456789',
                'email' => 'testuser@gmail.com',
                'name' => 'Test User',
                'picture' => 'https://lh3.googleusercontent.com/test-avatar.jpg'
            ]
        ]);
    }
}

/**
 * Test callback endpoint for GitHub
 */
if ($_GET['oauth_mock'] === 'github_callback') {
    // Mock successful GitHub callback
    header('Location: /?login=success&provider=github&user=testuser');
    exit;
}

/**
 * Test callback endpoint for Google
 */
if ($_GET['oauth_mock'] === 'google_callback') {
    // Mock successful Google callback
    header('Location: /?login=success&provider=google&user=testuser');
    exit;
}
