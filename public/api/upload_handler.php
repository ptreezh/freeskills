<?php
// FreeAgentSkills.com - Skill Upload Handler
// Handles skill package uploads with validation and security scanning

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';
require_once __DIR__ . '/../../includes/security_scanner.php';
require_once __DIR__ . '/../../includes/agentskills_validator.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('error.method_not_allowed')]);
    exit;
}

// Check CSRF token if enabled
if (isset($_POST['csrf_token'])) {
    if (!isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('error.invalid_csrf_token')]);
        exit;
    }
}

// Check if user is authenticated (simplified check)
// In a real implementation, you would have proper user authentication
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('error.require_login_to_upload')]);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['skill_package']) || $_FILES['skill_package']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    header('Content-Type: application/json');
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => t('upload.error.file_too_large_ini'),
        UPLOAD_ERR_FORM_SIZE => t('upload.error.file_too_large_form'),
        UPLOAD_ERR_PARTIAL => t('upload.error.partial_upload'),
        UPLOAD_ERR_NO_FILE => t('upload.error.no_file_selected'),
        UPLOAD_ERR_NO_TMP_DIR => t('upload.error.missing_temp_dir'),
        UPLOAD_ERR_CANT_WRITE => t('upload.error.cant_write_file'),
        UPLOAD_ERR_EXTENSION => t('upload.error.upload_stopped_ext'),
    ];
    
    $errorCode = $_FILES['skill_package']['error'] ?? UPLOAD_ERR_NO_FILE;
    $errorMessage = $errorMessages[$errorCode] ?? t('upload.error.upload_failed');
    
    echo json_encode(['error' => $errorMessage]);
    exit;
}

$uploadedFile = $_FILES['skill_package'];

// Validate file type (must be zip)
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $uploadedFile['tmp_name']);
finfo_close($finfo);

if (!in_array($mimeType, ALLOWED_FILE_TYPES)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('upload.error.invalid_file_type')]);
    exit;
}

// Check file size
if ($uploadedFile['size'] > MAX_FILE_SIZE) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('upload.error.file_too_large')]);
    exit;
}

// Create upload directory if it doesn't exist
$uploadDir = UPLOAD_DIR;
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Generate unique filename
$originalName = pathinfo($uploadedFile['name'], PATHINFO_FILENAME);
$extension = pathinfo($uploadedFile['name'], PATHINFO_EXTENSION);
$uniqueFilename = $originalName . '_' . time() . '_' . uniqid() . '.' . $extension;
$uploadPath = $uploadDir . $uniqueFilename;

// Move uploaded file to destination
if (!move_uploaded_file($uploadedFile['tmp_name'], $uploadPath)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('upload.error.move_failed')]);
    exit;
}

// Initialize security scanner and validator
$securityScanner = new SecurityScanner();
$validator = new AgentSkillsValidator();

// Extract the zip file temporarily for validation
$tempDir = sys_get_temp_dir() . '/skill_validation_' . uniqid();
if (!mkdir($tempDir, 0755, true)) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('upload.error.temp_dir_creation_failed')]);
    exit;
}

$zip = new ZipArchive();
if ($zip->open($uploadPath) !== TRUE) {
    rmdir($tempDir);
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => t('upload.error.invalid_zip')]);
    exit;
}

$zip->extractTo($tempDir);
$zip->close();

// Validate skill package structure and content
$validationResult = $validator->validateSkillPackage($tempDir);

if (!$validationResult['valid']) {
    // Clean up
    rrmdir($tempDir);
    unlink($uploadPath);

    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => t('upload.error.validation_failed'),
        'validation_errors' => $validationResult['errors'],
        'validation_warnings' => $validationResult['warnings']
    ]);
    exit;
}

// Perform security scan
$securityResult = $securityScanner->scanSkillPackage($tempDir);

if (!$securityResult['secure']) {
    // Clean up
    rrmdir($tempDir);
    unlink($uploadPath);

    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => t('upload.error.security_scan_failed'),
        'security_issues' => $securityResult['issues']
    ]);
    exit;
}

// Get quality metrics if available
$qualityMetrics = $validationResult['quality_metrics'] ?? null;

// If we reach here, the skill package is valid and secure
// Generate skill ID and prepare skill data
$skillId = 'local_' . uniqid();
$skillData = [
    'id' => $skillId,
    'name' => $validationResult['metadata']['name'] ?? $originalName,
    'description' => $validationResult['metadata']['description'] ?? 'No description provided',
    'author' => $_SESSION['user_id'] ?? 'anonymous',
    'version' => $validationResult['metadata']['version'] ?? '1.0.0',
    'skill_package_path' => $uploadPath,
    'extracted_path' => $tempDir,
    'downloads' => 0,
    'rating' => 0,
    'likes' => 0,
    'upload_date' => date('Y-m-d H:i:s'),
    'status' => 'verified', // Passed validation and security scan
    'categories' => $validationResult['metadata']['categories'] ?? ['General'],
    'tags' => $validationResult['metadata']['tags'] ?? [],
    'security_score' => $securityResult['score'],
    'quality_score' => $qualityMetrics['overall_quality_score'] ?? 0,
    'documentation_score' => $qualityMetrics['documentation_score'] ?? 0,
    'code_quality_score' => $qualityMetrics['code_quality_score'] ?? 0,
    'validation_status' => 'agentskills_io_compliant',
    'validation_info' => $validationResult['details'],
    'quality_metrics' => $qualityMetrics,
    'is_local_skill' => true
];

// For skills that pass validation and security scan, we now submit them for review
// rather than directly adding to the main index
require_once __DIR__ . '/../../includes/skill_reviewer.php';
$reviewer = new SkillReviewer();

// Submit skill for review
$reviewer->submitSkillForReview($skillId, $skillData);

// Prepare success response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => t('upload.success.skill_submitted_for_review'),
    'skill_id' => $skillId,
    'skill_name' => $skillData['name'],
    'security_score' => $securityResult['score'],
    'validation_passed' => true,
    'review_status' => 'pending'
]);

// Helper function to recursively remove directory
function rrmdir($dir) {
    if (is_dir($dir)) {
        $objects = scandir($dir);
        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                if (filetype($dir . "/" . $object) == "dir") {
                    rrmdir($dir . "/" . $object);
                } else {
                    unlink($dir . "/" . $object);
                }
            }
        }
        reset($objects);
        rmdir($dir);
    }
}