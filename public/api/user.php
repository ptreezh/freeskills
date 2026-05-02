<?php
// FreeAgentSkills.com - User API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Initialize auth system
$auth = new Auth();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Get action from query parameter
$action = $_GET['action'] ?? '';

// Check authentication
if (in_array($action, ['update', 'upload_avatar', 'remove_avatar'])) {
    if (!$auth->isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit;
    }
    
    $currentUser = $auth->getCurrentUser();
    if (!$currentUser) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid session']);
        exit;
    }
}

try {
    switch ($action) {
        case 'get':
            // GET /api/user.php?action=get&id=xxx
            // Get user profile
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $userId = $_GET['id'] ?? '';
            
            if (empty($userId)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'User ID is required']);
                exit;
            }
            
            $user = $auth->getUserById($userId);
            
            if (!$user) {
                http_response_code(404);
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit;
            }
            
            // Remove sensitive data
            unset($user['password']);
            unset($user['verification_token']);
            
            echo json_encode(['success' => true, 'user' => $user]);
            break;
            
        case 'update':
            // PUT /api/user.php?action=update
            // Update user profile
            if ($method !== 'PUT') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $result = $auth->updateUserProfile($currentUser['id'], $input);
            echo json_encode($result);
            break;
            
        case 'upload_avatar':
            // POST /api/user.php?action=upload_avatar
            // Upload user avatar
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'No file uploaded']);
                exit;
            }
            
            $avatarFile = $_FILES['avatar'];
            
            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($avatarFile['type'], $allowedTypes)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'Invalid file type']);
                exit;
            }
            
            // Validate file size
            if ($avatarFile['size'] > 5 * 1024 * 1024) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => 'File size too large']);
                exit;
            }
            
            // Create uploads directory if not exists
            $uploadDir = __DIR__ . '/../../uploads/avatars/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            // Generate unique filename
            $extension = pathinfo($avatarFile['name'], PATHINFO_EXTENSION);
            $filename = $currentUser['id'] . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;
            
            // Move file
            if (move_uploaded_file($avatarFile['tmp_name'], $filepath)) {
                $avatarUrl = APP_URL . '/uploads/avatars/' . $filename;
                $result = $auth->updateUserAvatar($currentUser['id'], $avatarUrl);
                echo json_encode($result);
            } else {
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
            }
            break;
            
        case 'remove_avatar':
            // DELETE /api/user.php?action=remove_avatar
            // Remove user avatar
            if ($method !== 'DELETE') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $result = $auth->removeUserAvatar($currentUser['id']);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>