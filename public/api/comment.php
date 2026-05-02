<?php
// FreeAgentSkills.com - Comment API
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/comment.php';

// Initialize auth and comment systems
$auth = new Auth();
$comment = new Comment();

// Get request method
$method = $_SERVER['REQUEST_METHOD'];

// Get action from query parameter
$action = $_GET['action'] ?? '';

// Check authentication for write operations
if (in_array($action, ['add', 'update', 'delete', 'like'])) {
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
        case 'add':
            // POST /api/comment.php?action=add
            // Add a new comment
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $skillId = $input['skill_id'] ?? '';
            $content = $input['content'] ?? '';
            
            $result = $comment->addComment(
                $skillId,
                $currentUser['id'],
                $currentUser['name'],
                $currentUser['avatar'] ?? null,
                $content
            );
            
            echo json_encode($result);
            break;
            
        case 'get':
            // GET /api/comment.php?action=get&skill_id=xxx&limit=20&offset=0
            // Get comments for a skill
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $skillId = $_GET['skill_id'] ?? '';
            $limit = intval($_GET['limit'] ?? 20);
            $offset = intval($_GET['offset'] ?? 0);
            
            $result = $comment->getComments($skillId, $limit, $offset);
            echo json_encode($result);
            break;
            
        case 'update':
            // PUT /api/comment.php?action=update
            // Update a comment
            if ($method !== 'PUT') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            
            $commentId = $input['comment_id'] ?? '';
            $content = $input['content'] ?? '';
            
            $result = $comment->updateComment($commentId, $currentUser['id'], $content);
            echo json_encode($result);
            break;
            
        case 'delete':
            // DELETE /api/comment.php?action=delete&comment_id=xxx
            // Delete a comment
            if ($method !== 'DELETE') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $commentId = $_GET['comment_id'] ?? '';
            $isAdmin = $currentUser['role'] === 'admin';
            
            $result = $comment->deleteComment($commentId, $currentUser['id'], $isAdmin);
            echo json_encode($result);
            break;
            
        case 'like':
            // POST /api/comment.php?action=like
            // Like/unlike a comment
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $commentId = $input['comment_id'] ?? '';
            
            $result = $comment->likeComment($commentId, $currentUser['id']);
            echo json_encode($result);
            break;
            
        case 'count':
            // GET /api/comment.php?action=count&skill_id=xxx
            // Get comment count for a skill
            if ($method !== 'GET') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            
            $skillId = $_GET['skill_id'] ?? '';
            $count = $comment->getCommentCount($skillId);
            echo json_encode(['success' => true, 'count' => $count]);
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