<?php
/**
 * Context-Aware Skill Suggestions API for FreeAgentSkills.com
 * 
 * This API provides skill suggestions based on conversation context.
 */

require_once __DIR__ . '/../includes/context_analyzer.php';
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

// Get the raw POST data
$input = json_decode(file_get_contents('php://input'), true);

// Validate input
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'INVALID_JSON', 'message' => 'Invalid JSON input']]);
    exit();
}

// Extract parameters
$conversationHistory = $input['conversation_history'] ?? [];
$limit = $input['limit'] ?? 5;

// Validate required parameters
if (empty($conversationHistory)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'MISSING_CONVERSATION_HISTORY', 'message' => 'conversation_history parameter is required']]);
    exit();
}

// Validate limit parameter
if (!is_numeric($limit) || $limit < 1 || $limit > 20) {
    $limit = min(20, max(1, (int)$limit)); // Default to 5 if invalid, max 20
}

// Initialize the context analyzer
try {
    $contextAnalyzer = new ContextAnalyzerService();
    
    // Get skill suggestions based on context
    $suggestions = $contextAnalyzer->suggestSkills($conversationHistory, null, $limit);
    
    if ($suggestions['success']) {
        echo json_encode([
            'success' => true,
            'suggestions' => $suggestions['suggestions'],
            'analysis' => $suggestions['analysis'],
            'limit' => $limit
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => [
                'code' => 'ANALYSIS_FAILED',
                'message' => 'Context analysis failed: ' . $suggestions['error']['message']
            ]
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'CONTEXT_ANALYSIS_ERROR',
            'message' => 'Context analysis service is temporarily unavailable'
        ]
    ]);
}
?>