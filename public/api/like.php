<?php
/**
 * API endpoint for liking skills
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['skill_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => '缺少技能ID']);
            exit;
        }

        $skillId = $input['skill_id'];
        $userId = $_SESSION['user_id'] ?? $_COOKIE['session_id'] ?? uniqid('anon_', true);

        // Store like in JSON file
        $likesFile = __DIR__ . '/../../data/likes/' . $skillId . '.json';
        $likes = [];

        // Create directory if it doesn't exist
        if (!is_dir(__DIR__ . '/../../data/likes')) {
            mkdir(__DIR__ . '/../../data/likes', 0755, true);
        }

        if (file_exists($likesFile)) {
            $content = file_get_contents($likesFile);
            $likes = json_decode($content, true) ?: [];
        }

        // Check if user already liked
        $alreadyLiked = false;
        foreach ($likes as $like) {
            if ($like['user_id'] === $userId) {
                $alreadyLiked = true;
                break;
            }
        }

        if ($alreadyLiked) {
            // Remove like (unlike)
            $likes = array_filter($likes, function($like) use ($userId) {
                return $like['user_id'] !== $userId;
            });
            $action = 'unliked';
        } else {
            // Add like
            $likes[] = [
                'user_id' => $userId,
                'skill_id' => $skillId,
                'timestamp' => time()
            ];
            $action = 'liked';
        }

        file_put_contents($likesFile, json_encode(array_values($likes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Update skill like count in main index
        $skillsFile = __DIR__ . '/../../data/skills.json';
        if (file_exists($skillsFile)) {
            $skillsContent = file_get_contents($skillsFile);
            $skillsData = json_decode($skillsContent, true);

            if (is_array($skillsData)) {
                // Handle both array format and object format with 'skills' key
                $skills = isset($skillsData['skills']) ? $skillsData['skills'] : $skillsData;

                foreach ($skills as $key => $skill) {
                    if (is_array($skill) && isset($skill['id']) && $skill['id'] === $skillId) {
                        if (isset($skillsData['skills'])) {
                            $skillsData['skills'][$key]['likes'] = count($likes);
                            $skillsData['skills'][$key]['last_updated'] = time();
                        } else {
                            $skillsData[$key]['likes'] = count($likes);
                            $skillsData[$key]['last_updated'] = time();
                        }
                        break;
                    }
                }

                file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }

        // Set session cookie if not already set
        if (!isset($_COOKIE['session_id'])) {
            setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30 days
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => $action === 'liked' ? '已点赞' : '已取消点赞',
            'action' => $action,
            'likes_count' => count($likes)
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
