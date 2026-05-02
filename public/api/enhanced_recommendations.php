<?php
/**
 * Enhanced Recommendations API
 * Provides personalized, trending, and similar skill recommendations
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';
require_once __DIR__ . '/../../includes/personalization/enhanced_recommendation_engine.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Initialize recommendation engine
$recommendationEngine = new EnhancedRecommendationEngine();

// Get parameters
$userId = $_GET['user_id'] ?? $_COOKIE['session_id'] ?? null;
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 10;
$algorithm = $_GET['algorithm'] ?? 'hybrid';
$type = $_GET['type'] ?? 'recommendations'; // recommendations, trending, similar

// Validate parameters
$limit = min(max($limit, 1), 50); // Clamp between 1 and 50

// Generate session ID for anonymous users
if (!$userId) {
    $userId = 'anon_' . substr(md5(uniqid()), 0, 16);
}

// Build options
$options = [];

// For similar skills
if ($type === 'similar' && !empty($_GET['skill_id'])) {
    $options['skill_id'] = $_GET['skill_id'];
}

// For session context
if (!empty($_GET['recent_skills'])) {
    $options['session_context']['recent_skills'] = explode(',', $_GET['recent_skills']);
}

try {
    // Get recommendations based on type
    switch ($type) {
        case 'trending':
            $result = $recommendationEngine->getRecommendations($userId, $limit, 'trending', $options);
            break;
            
        case 'similar':
            $result = $recommendationEngine->getRecommendations($userId, $limit, 'similar', $options);
            break;
            
        case 'personalized':
            $result = $recommendationEngine->getRecommendations($userId, $limit, 'personalized', $options);
            break;
            
        case 'collaborative':
            $result = $recommendationEngine->getRecommendations($userId, $limit, 'collaborative', $options);
            break;
            
        case 'content':
            $result = $recommendationEngine->getRecommendations($userId, $limit, 'content', $options);
            break;
            
        case 'recommendations':
        default:
            $result = $recommendationEngine->getRecommendations($userId, $limit, $algorithm, $options);
            break;
    }
    
    // Return response
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'type' => $type,
        'algorithm' => $algorithm,
        'user_id' => $userId,
        'count' => count($result['recommendations']),
        'cache_hit' => $result['cache_hit'],
        'recommendations' => $result['recommendations']
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
