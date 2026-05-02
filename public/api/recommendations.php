<?php
/**
 * API endpoint for getting recommendations
 * Integrated with FreeAgentSkills.com main application
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';
require_once __DIR__ . '/../../includes/personalization_integration.php';

// Initialize the personalization integration
$personalizationIntegration = new PersonalizationIntegration();

// Set content type to JSON
header('Content-Type: application/json');

// Get the HTTP method
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Get recommendations
        $limit = (int)($_GET['limit'] ?? 10);
        $type = $_GET['type'] ?? 'homepage';
        $algorithm = $_GET['algorithm'] ?? 'hybrid';
        $userId = $_SESSION['user_id'] ?? $_COOKIE['session_id'] ?? null;

        if (!$userId) {
            // Generate an anonymous session ID if none exists
            $userId = $_COOKIE['session_id'] ?? uniqid('anon_', true);
            setcookie('session_id', $userId, time() + (86400 * 30), "/"); // 30 days
        }

        // Get recommendations using the integrated service
        $result = $personalizationIntegration->integrateWithHomepage($userId);
        $recommendations = array_slice($result['personalized_skills'], 0, $limit);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'recommendations' => $recommendations,
            'algorithm_used' => $algorithm,
            'total_results' => count($recommendations),
            'user_id' => $userId
        ]);
    } elseif ($method === 'POST') {
        // Update personalization settings
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['user_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => t('user_id_required')]);
            exit;
        }

        $userId = $input['user_id'];
        $settings = $input['settings'] ?? [];

        $success = $personalizationIntegration->updateUserPersonalizationSettings($userId, $settings);

        if ($success) {
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'message' => t('preferences_updated_successfully')
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => t('error_updating_preferences')
            ]);
        }
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => t('method_not_allowed')]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => t('internal_server_error')
    ]);
}