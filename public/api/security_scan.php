<?php
/**
 * Security Scan API Endpoint for FreeAgentSkills.com
 * 
 * This endpoint handles security scanning of skills using the enhanced validation service.
 */

require_once __DIR__ . '/../includes/security_validation.php';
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
$skillSource = $input['skill_source'] ?? ''; // URL or file path to skill package

// Validate required parameters
if (empty($skillId) && empty($skillSource)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => [
            'code' => 'MISSING_REQUIRED_PARAMS', 
            'message' => 'Either skill_id or skill_source parameter is required'
        ]
    ]);
    exit();
}

// Initialize the security validation service
try {
    $securityValidator = new SecurityValidationService();
    
    // Perform security scan
    if (!empty($skillSource)) {
        // If source is provided, download and scan the package
        $scanResult = $securityValidator->validateSkillSecurity($skillSource, $skillId);
    } else {
        // If only skill ID is provided, get the skill info and scan it
        $skillsFile = __DIR__ . '/../data/skills.json';
        if (!file_exists($skillsFile)) {
            throw new Exception("Skills data file not found");
        }
        
        $allSkills = json_decode(file_get_contents($skillsFile), true);
        $skill = null;
        
        foreach ($allSkills['skills'] as $s) {
            if ($s['id'] === $skillId) {
                $skill = $s;
                break;
            }
        }
        
        if (!$skill) {
            throw new Exception("Skill with ID {$skillId} not found");
        }
        
        // Assuming skill implementation file path is stored in the skill data
        $skillPath = __DIR__ . '/../skills/' . $skillId;
        if (!file_exists($skillPath)) {
            throw new Exception("Skill implementation not found: {$skillPath}");
        }
        
        $scanResult = $securityValidator->validateSkillSecurity($skillPath, $skillId);
    }
    
    if ($scanResult['success']) {
        echo json_encode([
            'success' => true,
            'scan_result' => $scanResult,
            'skill_id' => $skillId,
            'scanned_at' => date('c')
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'SCAN_FAILED',
                'message' => $scanResult['error']['message'] ?? 'Security scan failed'
            ]
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'SECURITY_SCAN_ERROR',
            'message' => 'Security scan service is temporarily unavailable'
        ]
    ]);
}
?>