<?php
/**
 * API endpoint for tracking skill downloads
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

        // Store download tracking in JSON file
        $downloadsFile = __DIR__ . '/../../data/downloads/' . $skillId . '.json';
        $downloads = [];

        // Create directory if it doesn't exist
        if (!is_dir(__DIR__ . '/../../data/downloads')) {
            mkdir(__DIR__ . '/../../data/downloads', 0755, true);
        }

        if (file_exists($downloadsFile)) {
            $content = file_get_contents($downloadsFile);
            $downloads = json_decode($content, true) ?: [];
        }

        // Add download record
        $downloads[] = [
            'user_id' => $userId,
            'skill_id' => $skillId,
            'timestamp' => time(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];

        file_put_contents($downloadsFile, json_encode($downloads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Update skill download count in main file
        $skillsFile = __DIR__ . '/../../data/skills.json';
        if (file_exists($skillsFile)) {
            $skills = json_decode(file_get_contents($skillsFile), true) ?: [];

            foreach ($skills as &$skill) {
                if ($skill['id'] === $skillId) {
                    // Increment download count
                    $skill['downloads'] = ($skill['downloads'] ?? 0) + 1;
                    $skill['last_download'] = time();
                    break;
                }
            }

            file_put_contents($skillsFile, json_encode($skills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        // Set session cookie if not already set
        if (!isset($_COOKIE['session_id'])) {
            setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30 days
        }

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => '下载已记录'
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
