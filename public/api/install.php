<?php
/**
 * Marketplace Skill Installation API Endpoint for FreeAgentSkills.com
 * 
 * This endpoint handles simplified skill installation using marketplace.json format.
 */

require_once __DIR__ . '/../includes/skill_installation.php';
require_once __DIR__ . '/../includes/skill_validation.php';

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

// Get the raw POST data
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'INVALID_JSON', 'message' => 'Invalid JSON input']]);
    exit();
}

// Extract parameters
$marketplaceJsonPath = $input['marketplace_json_path'] ?? '';
$installPath = $input['install_path'] ?? '';

// Validate required parameters
if (empty($marketplaceJsonPath)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'MISSING_MARKETPLACE_JSON', 'message' => 'marketplace_json_path parameter is required']]);
    exit();
}

// Initialize the skill installation service
try {
    $installer = new SkillInstallationService();
    
    // Validate the marketplace JSON file
    $validationResult = $installer->validateMarketplaceJson($marketplaceJsonPath);
    
    if (!$validationResult['success']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => $validationResult['error']['code'],
                'message' => $validationResult['error']['message']
            ]
        ]);
        exit();
    }
    
    // Perform the installation
    $startTime = microtime(true);
    $result = $installer->installSkillsFromMarketplace($marketplaceJsonPath);
    $executionTime = round((microtime(true) - $startTime) * 1000, 2); // Convert to milliseconds
    
    // Add execution time to the response
    $result['execution_time_ms'] = $executionTime;
    
    echo json_encode($result);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'INSTALLATION_ERROR',
            'message' => $e->getMessage()
        ]
    ]);
}
?>