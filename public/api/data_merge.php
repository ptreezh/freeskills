<?php
/**
 * API endpoint for data merge operations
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
        // Check if there's anonymous data to merge
        $anonymousSessionId = $_COOKIE['session_id'] ?? null;

        if (!$anonymousSessionId) {
            http_response_code(200);
            echo json_encode(['has_anonymous_data' => false]);
            exit;
        }

        // Check for anonymous data using the integrated service
        $hasData = $personalizationIntegration->checkForAnonymousDataToMerge($anonymousSessionId);

        if ($hasData) {
            // In a real implementation, we would get the summary of data to merge
            // For now, we'll return a basic response
            http_response_code(200);
            echo json_encode([
                'has_anonymous_data' => true,
                'anonymous_session_id' => $anonymousSessionId,
                'data_summary' => [
                    'session_id' => $anonymousSessionId,
                    'bookmarks_count' => 0, // This would be calculated in a real implementation
                    'likes_count' => 0,
                    'viewed_skills_count' => 0,
                    'total_interactions' => 0,
                    'last_activity' => time(),
                    'created_at' => time()
                ]
            ]);
        } else {
            http_response_code(200);
            echo json_encode(['has_anonymous_data' => false]);
        }
    } elseif ($method === 'POST') {
        // Perform data merge
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['anonymous_session_id']) || !isset($input['consent'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => t('missing_required_fields')]);
            exit;
        }

        $anonymousSessionId = $input['anonymous_session_id'];
        $consent = $input['consent'];
        $authenticatedUserId = $_SESSION['user_id'] ?? null; // Assuming user is logged in

        if (!$authenticatedUserId) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => t('user_not_authenticated')]);
            exit;
        }

        // In a real implementation, we would use the DataMerger class
        // For now, we'll simulate the merge process
        $dataMerger = new DataMerger();
        $result = $dataMerger->mergeData($authenticatedUserId, $anonymousSessionId, $consent);

        if ($result['success']) {
            http_response_code(200);
        } else {
            http_response_code(400);
        }

        echo json_encode($result);
    } elseif ($method === 'DELETE') {
        // Reject data merge
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['anonymous_session_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => t('anonymous_session_id_required')]);
            exit;
        }

        $anonymousSessionId = $input['anonymous_session_id'];

        // In a real implementation, we would use the DataMerger class
        // For now, we'll simulate the rejection process
        $dataMerger = new DataMerger();
        $result = $dataMerger->rejectMerge($anonymousSessionId);

        http_response_code(200);
        echo json_encode($result);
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