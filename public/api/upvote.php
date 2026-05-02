<?php
/**
 * API endpoint for upvoting skills
 */
require_once __DIR__ . '/../../config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

        // Get user ID from session or generate anonymous ID
        $userId = $_SESSION['user_id'] ?? null;

        // If no session, use cookie or generate new one
        if (!$userId) {
            $userId = $_COOKIE['session_id'] ?? null;
            if (!$userId) {
                $userId = 'anon_' . uniqid();
                setcookie('session_id', $userId, time() + (86400 * 30), "/");
            }
        }

        // Store upvotes in JSON file
        $upvotesFile = __DIR__ . '/../../data/upvotes/' . $skillId . '.json';
        $upvotes = [];

        // Create directory if it doesn't exist
        $upvotesDir = __DIR__ . '/../../data/upvotes';
        if (!is_dir($upvotesDir)) {
            mkdir($upvotesDir, 0755, true);
        }

        if (file_exists($upvotesFile)) {
            $content = file_get_contents($upvotesFile);
            $upvotes = json_decode($content, true) ?: [];
        }

        // Check if user already upvoted
        $alreadyUpvoted = false;
        foreach ($upvotes as $upvote) {
            if ($upvote['user_id'] === $userId) {
                $alreadyUpvoted = true;
                break;
            }
        }

        if ($alreadyUpvoted) {
            // Remove upvote (unvote)
            $upvotes = array_values(array_filter($upvotes, function($upvote) use ($userId) {
                return $upvote['user_id'] !== $userId;
            }));
            $action = 'unvoted';
        } else {
            // Add upvote
            $upvotes[] = [
                'user_id' => $userId,
                'skill_id' => $skillId,
                'timestamp' => time()
            ];
            $action = 'upvoted';
        }

        // Save upvotes file
        file_put_contents($upvotesFile, json_encode($upvotes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Update skill upvote count in main skills.json
        $skillsFile = __DIR__ . '/../../data/skills.json';
        if (file_exists($skillsFile)) {
            $skillsContent = file_get_contents($skillsFile);
            $skillsData = json_decode($skillsContent, true);

            if (is_array($skillsData)) {
                // Handle both array format and object format with 'skills' key
                if (isset($skillsData['skills']) && is_array($skillsData['skills'])) {
                    foreach ($skillsData['skills'] as $key => $skill) {
                        if (is_array($skill) && isset($skill['id']) && $skill['id'] === $skillId) {
                            $skillsData['skills'][$key]['upvotes'] = count($upvotes);
                            $skillsData['skills'][$key]['last_updated'] = time();
                            break;
                        }
                    }
                } elseif (is_array($skillsData)) {
                    foreach ($skillsData as $key => $skill) {
                        if (is_array($skill) && isset($skill['id']) && $skill['id'] === $skillId) {
                            $skillsData[$key]['upvotes'] = count($upvotes);
                            $skillsData[$key]['last_updated'] = time();
                            break;
                        }
                    }
                }

                file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }

        // Also update skills_index.json if it exists
        $indexFile = __DIR__ . '/../../data/skills_index.json';
        if (file_exists($indexFile)) {
            $indexContent = file_get_contents($indexFile);
            $indexData = json_decode($indexContent, true);

            if (is_array($indexData) && isset($indexData['skills']) && is_array($indexData['skills'])) {
                foreach ($indexData['skills'] as $key => $skill) {
                    if (is_array($skill) && isset($skill['id']) && $skill['id'] === $skillId) {
                        $indexData['skills'][$key]['upvotes'] = count($upvotes);
                        $indexData['skills'][$key]['last_updated'] = time();
                        break;
                    }
                }
                file_put_contents($indexFile, json_encode($indexData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            }
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => $action === 'upvoted' ? '投票成功' : '已取消投票',
            'action' => $action,
            'upvote_count' => count($upvotes)
        ]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => '不支持的请求方法']);
    }
} catch (Exception $e) {
    error_log('Upvote error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '服务器内部错误: ' . $e->getMessage()
    ]);
}
