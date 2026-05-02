<?php
/**
 * Mock OAuth Service Configuration
 * This simulates OAuth responses for testing without real credentials
 */

// GitHub OAuth Mock Configuration
define('MOCK_GITHUB_CLIENT_ID', 'test_github_client_id_12345');
define('MOCK_GITHUB_CLIENT_SECRET', 'test_github_client_secret_67890');
define('MOCK_GITHUB_ACCESS_TOKEN', 'mock_github_access_token_' . uniqid());
define('MOCK_GITHUB_USER', [
    'id' => 123456,
    'login' => 'testuser',
    'email' => 'testuser@github.com',
    'avatar_url' => 'https://avatars.githubusercontent.com/u/123456?v=4',
    'name' => 'Test User'
]);

// Google OAuth Mock Configuration
define('MOCK_GOOGLE_CLIENT_ID', 'test_google_client_id_98765');
define('MOCK_GOOGLE_CLIENT_SECRET', 'test_google_client_secret_43210');
define('MOCK_GOOGLE_ACCESS_TOKEN', 'mock_google_access_token_' . uniqid());
define('MOCK_GOOGLE_USER', [
    'id' => '123456789',
    'email' => 'testuser@gmail.com',
    'name' => 'Test User',
    'picture' => 'https://lh3.googleusercontent.com/test-avatar.jpg',
    'given_name' => 'Test',
    'family_name' => 'User',
    'locale' => 'en'
]);

/**
 * Mock OAuth Functions
 */

function mockGitHubAuth() {
    return [
        'provider' => 'github',
        'auth_url' => 'http://localhost:8091/api/mock-oauth.php/github/auth',
        'client_id' => MOCK_GITHUB_CLIENT_ID,
        'redirect_uri' => 'http://localhost:8090/auth/github/callback',
        'scope' => 'user:email'
    ];
}

function mockGoogleAuth() {
    return [
        'provider' => 'google',
        'auth_url' => 'http://localhost:8091/api/mock-oauth.php/google/auth',
        'client_id' => MOCK_GOOGLE_CLIENT_ID,
        'redirect_uri' => 'http://localhost:8090/auth/google/callback',
        'scope' => 'email profile'
    ];
}

function mockGitHubCallback($code) {
    // Simulate successful GitHub callback
    return [
        'success' => true,
        'access_token' => MOCK_GITHUB_ACCESS_TOKEN,
        'user' => MOCK_GITHUB_USER,
        'provider' => 'github'
    ];
}

function mockGoogleCallback($code) {
    // Simulate successful Google callback
    return [
        'success' => true,
        'access_token' => MOCK_GOOGLE_ACCESS_TOKEN,
        'user' => MOCK_GOOGLE_USER,
        'provider' => 'google'
    ];
}
?>
