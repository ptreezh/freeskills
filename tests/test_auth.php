<?php
// Simple test for Auth class
require_once __DIR__ . '/../includes/auth.php';

echo "Testing Auth System...\n\n";

$auth = new Auth();

// Test 1: Register user
echo "Test 1: Register user\n";
$result = $auth->register('test@example.com', 'password123', 'Test User');
var_dump($result);
echo "\n";

// Test 2: Login
echo "Test 2: Login\n";
$result = $auth->login('test@example.com', 'password123');
var_dump($result);
echo "\n";

// Test 3: Get current user
echo "Test 3: Get current user\n";
$user = $auth->getCurrentUser();
var_dump($user);
echo "\n";

// Test 4: Update profile
echo "Test 4: Update profile\n";
if ($user) {
    $result = $auth->updateUserProfile($user['id'], [
        'name' => 'Updated Name',
        'bio' => 'This is my bio',
        'tags' => ['PHP', 'JavaScript']
    ]);
    var_dump($result);
    echo "\n";
}

echo "Auth system tests completed.\n";
?>