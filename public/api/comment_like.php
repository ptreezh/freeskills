<?php
/**
 * API endpoint for liking comments
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['comment_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => '缺少评论ID']);
            exit;
        }

        $commentId = $input['comment_id'];
        $userId = $_SESSION['user_id'] ?? $_COOKIE['session_id'] ?? uniqid('anon_', true);

        // Read comments index
        $commentsIndexFile = __DIR__ . '/../../data/comments/index.json';
        $commentsIndex = [];

        if (file_exists($commentsIndexFile)) {
            $content = file_get_contents($commentsIndexFile);
            $commentsIndex = json_decode($content, true) ?: [];
        }

        // Find the comment and update likes
        $commentFound = false;
        $newLikes = 0;

        foreach ($commentsIndex as &$comment) {
            if ($comment['id'] === $commentId) {
                $commentFound = true;

                // Initialize likes array if not exists
                if (!isset($comment['likes'])) {
                    $comment['likes'] = [];
                }

                if (!isset($comment['like_count'])) {
                    $comment['like_count'] = 0;
                }

                // Check if user already liked
                $alreadyLiked = in_array($userId, $comment['likes']);

                if ($alreadyLiked) {
                    // Unlike - remove user from likes array
                    $comment['likes'] = array_diff($comment['likes'], [$userId]);
                } else {
                    // Like - add user to likes array
                    $comment['likes'][] = $userId;
                }

                // Update like count
                $comment['like_count'] = count($comment['likes']);
                $newLikes = $comment['like_count'];

                break;
            }
        }

        if (!$commentFound) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => '评论不存在']);
            exit;
        }

        // Save updated comments index
        file_put_contents($commentsIndexFile, json_encode($commentsIndex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Set session cookie if not already set
        if (!isset($_COOKIE['session_id'])) {
            setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30 days
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => '操作成功',
            'new_likes' => $newLikes
        ]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => '不支持的请求方法']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '服务器内部错误'
    ]);
}
