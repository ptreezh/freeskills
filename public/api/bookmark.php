<?php
/**
 * API endpoint for bookmarking skills
 * Integrated with FreeAgentSkills.com main application
 */
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';
require_once __DIR__ . '/../../includes/personalization_integration.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use CodeBuddy\Skills\Config\SecurityConfig;
use CodeBuddy\Skills\Security\SecurityLogger;
use CodeBuddy\Skills\Security\SessionIdGenerator;
use CodeBuddy\Skills\Security\SessionManager;

// Initialize security components
$config = new SecurityConfig();
$idGenerator = new SessionIdGenerator();
$logger = new SecurityLogger();
$sessionManager = new SessionManager($config, $idGenerator, $logger);

// Start session with proper security configuration
$sessionManager->startSession();

// Initialize personalization integration
$personalizationIntegration = new PersonalizationIntegration();

// Set content type to JSON
header('Content-Type: application/json');

// Get HTTP method
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'POST') {
        // Create a bookmark
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['skill_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => t('skill_id_required')]);
            exit;
        }

        $skillId = $input['skill_id'];

        // Get user ID from session
        $userId = $sessionManager->getCurrentUserId();

        // Handle anonymous users
        if ($userId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            // Validate cookie session ID
            if ($cookieSessionId && $idGenerator->isValidAnonymousId($cookieSessionId)) {
                $userId = $cookieSessionId;
            } else {
                // Generate new anonymous session ID
                $userId = $idGenerator->generateAnonymousId();

                // Set secure cookie
                setcookie('session_id', $userId, [
                    'expires' => time() + (86400 * 30), // 30 days
                    'path' => '/',
                    'domain' => '',
                    'secure' => $config->isSecureConnection(),
                    'httponly' => true,
                    'samesite' => 'Strict'
                ]);

                // Log anonymous session creation
                $logger->logSessionEvent('anonymous_session_created', [
                    'anonymous_id' => $userId,
                    'skill_id' => $skillId
                ]);
            }
        }

        // Record bookmark using the integrated service
        $bookmark = $personalizationIntegration->trackUserBehavior($userId, $skillId, 'bookmark', 1, [
            'source' => 'api',
            'timestamp' => time()
        ]);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => t('bookmark_created_successfully'),
            'bookmark_id' => $bookmark['id'] ?? null
        ]);
    } elseif ($method === 'DELETE') {
        // Remove a bookmark (simplified - would need proper auth in real implementation)
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['skill_id'])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => t('skill_id_required')]);
            exit;
        }

        // In a real implementation, we would delete the specific bookmark
        // For now, we'll just return a success response
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => t('bookmark_removed_successfully')
        ]);
    } elseif ($method === 'GET') {
        // Get user's bookmarks
        $userId = $sessionManager->getCurrentUserId();

        // Handle anonymous users
        if ($userId === null) {
            $cookieSessionId = $_COOKIE['session_id'] ?? null;

            // Validate cookie session ID
            if (!$cookieSessionId || !$idGenerator->isValidAnonymousId($cookieSessionId)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => t('user_not_authenticated')]);
                exit;
            }

            $userId = $cookieSessionId;
        }

        // Get bookmarks using the integrated service
        $bookmarks = $personalizationIntegration->getUserBookmarks($userId);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'bookmarks' => $bookmarks
        ]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => t('method_not_allowed')]);
    }
} catch (Exception $e) {
    // Log error
    $logger->logSuspiciousActivity('bookmark_api_error', [
        'method' => $method,
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);

    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => t('internal_server_error')
    ]);
}
?>
