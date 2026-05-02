<?php
/**
 * Update Transaction API Endpoint for FreeAgentSkills.com
 * 
 * This endpoint handles secure skill updates with verification.
 */

require_once __DIR__ . '/../includes/update_transaction.php';
require_once __DIR__ . '/../includes/auth.php';

// Enable CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Set content type
header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => ['code' => 'METHOD_NOT_ALLOWED', 'message' => 'Only POST method is allowed']]);
    exit();
}

// Authenticate request
$auth = new AuthService();
$user = $auth->authenticateRequest();

if (!$user) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['code' => 'UNAUTHORIZED', 'message' => 'Authentication required']]);
    exit();
}

// Get the raw POST data
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'INVALID_JSON', 'message' => 'Invalid JSON input']]);
    exit();
}

// Extract parameters
$skillId = $input['skill_id'] ?? '';
$newVersion = $input['new_version'] ?? '';
$updateSource = $input['update_source'] ?? '';

// Validate required parameters
if (empty($skillId) || empty($newVersion) || empty($updateSource)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'MISSING_REQUIRED_PARAMS', 'message' => 'skill_id, new_version, and update_source are required parameters']]);
    exit();
}

// Initialize the update transaction service
try {
    $updateService = new UpdateTransactionService();
    
    // Process the skill update with security verification
    $result = $updateService->processSkillUpdate($skillId, $newVersion, $updateSource, $user['id']);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'transaction_id' => $result['transaction_id'],
            'message' => 'Skill update initiated successfully',
            'security_verified' => true,
            'deployment_status' => $result['deployment_result']['deployment_status'] ?? 'pending'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'UPDATE_FAILED',
                'message' => $result['error']['message']
            ]
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'UPDATE_SERVICE_ERROR',
            'message' => 'Update service is temporarily unavailable'
        ]
    ]);
}
?>