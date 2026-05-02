<?php
/**
 * Semantic Search API Endpoint for FreeAgentSkills.com
 * 
 * This endpoint provides semantic search capabilities using LLM backend
 * to understand natural language queries and return relevant skills.
 */

require_once __DIR__ . '/../includes/semantic_search.php';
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
$query = $input['query'] ?? '';
$limit = $input['limit'] ?? 10;
$use_reasoning = $input['use_reasoning'] ?? true;
$filters = $input['filters'] ?? [];

// Validate required parameters
if (empty($query)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['code' => 'INVALID_QUERY', 'message' => 'Query parameter is required']]);
    exit();
}

// Validate limit parameter
if (!is_numeric($limit) || $limit < 1 || $limit > 50) {
    $limit = min(50, max(1, (int)$limit)); // Default to 10 if invalid, max 50
}

// Initialize the semantic search service
try {
    $semanticSearch = new SemanticSearchService();
    $startTime = microtime(true);
    
    // Perform the semantic search
    $results = $semanticSearch->searchSkills($query, $limit, $use_reasoning);
    
    // Calculate execution time
    $executionTime = round((microtime(true) - $startTime) * 1000, 2); // Convert to milliseconds
    $results['execution_time_ms'] = $executionTime;
    
    // Add execution time to the response
    echo json_encode($results);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'SEARCH_ERROR',
            'message' => 'Semantic search service is temporarily unavailable'
        ]
    ]);
}
?>