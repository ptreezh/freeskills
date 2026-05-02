<?php
/**
 * API endpoint for rating skills (including external skills)
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($input['skill_id']) || !isset($input['rating'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Missing required fields']);
            exit;
        }
        
        $skillId = $input['skill_id'];
        $rating = (float)$input['rating'];
        $userId = $_SESSION['user_id'] ?? $_COOKIE['session_id'] ?? uniqid('anon_', true);
        
        // Validate rating (1-5 scale)
        if ($rating < 1 || $rating > 5) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid rating value']);
            exit;
        }
        
        // Store rating in JSON file
        $ratingsFile = __DIR__ . '/../../data/ratings/' . $skillId . '.json';
        $ratings = [];
        
        if (file_exists($ratingsFile)) {
            $content = file_get_contents($ratingsFile);
            $ratings = json_decode($content, true) ?: [];
        }
        
        // Add new rating
        $ratings[] = [
            'user_id' => $userId,
            'skill_id' => $skillId,
            'rating' => $rating,
            'timestamp' => time()
        ];
        
        file_put_contents($ratingsFile, json_encode($ratings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Update skill rating in main index
        $skillsIndexPath = __DIR__ . '/../../data/skills_index.json';
        $skillsIndex = [];
        
        if (file_exists($skillsIndexPath)) {
            $content = file_get_contents($skillsIndexPath);
            $skillsIndex = json_decode($content, true) ?: ['skills' => []];
        } else {
            $skillsIndex = ['skills' => []];
        }
        
        // Calculate average rating
        $totalRating = 0;
        foreach ($ratings as $r) {
            $totalRating += $r['rating'];
        }
        $avgRating = count($ratings) > 0 ? $totalRating / count($ratings) : 0;
        
        // Update skill in index
        foreach ($skillsIndex['skills'] as &$skill) {
            if ($skill['id'] === $skillId) {
                $skill['rating'] = $avgRating;
                $skill['rating_count'] = count($ratings);
                $skill['last_updated'] = time();
                break;
            }
        }
        
        file_put_contents($skillsIndexPath, json_encode($skillsIndex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Rating submitted successfully',
            'average_rating' => round($avgRating, 2),
            'rating_count' => count($ratings)
        ]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal server error'
    ]);
}