<?php
/**
 * Skill Quality Audit API
 * Provides quality auditing and certification for skills
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';
require_once __DIR__ . '/../../includes/skill_quality_auditor.php';
require_once __DIR__ . '/../../includes/enhanced_skill_reviewer.php';

// Initialize i18n
global $i18n;
$i18n = new I18n();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

// Initialize services
$auditor = new SkillQualityAuditor();
$reviewer = new EnhancedSkillReviewer();

// Get action
$action = $_POST['action'] ?? 'audit';

try {
    switch ($action) {
        case 'audit':
            // Audit a specific skill
            $skillId = $_POST['skill_id'] ?? null;
            $skillData = !empty($_POST['skill_data']) 
                ? json_decode($_POST['skill_data'], true) 
                : [];
            
            if (!$skillId) {
                throw new Exception('Missing skill_id parameter');
            }
            
            // Perform audit
            $audit = $auditor->auditSkill($skillId, $skillData);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'action' => 'audit',
                'audit' => $audit
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        case 'submit':
            // Submit skill for review
            $skillId = $_POST['skill_id'] ?? null;
            $skillData = !empty($_POST['skill_data']) 
                ? json_decode($_POST['skill_data'], true) 
                : [];
            
            if (!$skillId) {
                throw new Exception('Missing skill_id parameter');
            }
            
            $result = $reviewer->submitSkillForReview($skillId, $skillData, true);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $result['success'],
                'action' => 'submit',
                'result' => $result
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        case 'review':
            // Manual review
            $skillId = $_POST['skill_id'] ?? null;
            $decision = $_POST['decision'] ?? null;
            $comments = $_POST['comments'] ?? '';
            
            if (!$skillId || !$decision) {
                throw new Exception('Missing required parameters: skill_id, decision');
            }
            
            // Check authorization (simplified - in production use proper auth)
            $reviewerId = $_SESSION['user_id'] ?? 'system';
            
            $result = $reviewer->reviewSkill($skillId, $reviewerId, $decision, $comments);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $result['success'],
                'action' => 'review',
                'result' => $result
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        case 'auto_approve':
            // Batch auto-approve
            $threshold = isset($_POST['threshold']) ? floatval($_POST['threshold']) : 80;
            
            $result = $reviewer->batchAutoApprove($threshold);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'action' => 'auto_approve',
                'result' => $result
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        case 'stats':
            // Get review statistics
            $stats = $reviewer->getReviewStats();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'action' => 'stats',
                'stats' => $stats
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        case 'trends':
            // Get quality trends
            $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
            $trends = $reviewer->getQualityTrends($days);
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'action' => 'trends',
                'trends' => $trends
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        case 'pending':
            // Get pending skills
            $pending = $reviewer->getPendingSkills();
            
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'action' => 'pending',
                'count' => count($pending),
                'pending_skills' => $pending
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            break;
            
        default:
            throw new Exception("Unknown action: {$action}");
    }
    
} catch (Exception $e) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
