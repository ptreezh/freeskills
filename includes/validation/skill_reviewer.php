<?php
// FreeAgentSkills.com - Skill Review and Approval System
// Handles manual review and approval of uploaded skills

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/i18n.php';

class SkillReviewer {
    private $reviewsDir;
    private $pendingSkillsFile;
    
    public function __construct() {
        $this->reviewsDir = __DIR__ . '/../../data/reviews/';
        $this->pendingSkillsFile = __DIR__ . '/../../data/pending_skills.json';
        
        // Create directories if they don't exist
        if (!is_dir($this->reviewsDir)) {
            mkdir($this->reviewsDir, 0755, true);
        }
    }
    
    /**
     * Submit a skill for review
     */
    public function submitSkillForReview($skillId, $skillData) {
        // Load pending skills
        $pendingSkills = $this->getPendingSkills();
        
        // Add the skill to pending list
        $skillData['submitted_at'] = date('Y-m-d H:i:s');
        $skillData['review_status'] = 'pending';
        $skillData['review_history'] = [];
        
        $pendingSkills[$skillId] = $skillData;
        
        // Save pending skills
        file_put_contents($this->pendingSkillsFile, json_encode($pendingSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return true;
    }
    
    /**
     * Get all pending skills for review
     */
    public function getPendingSkills() {
        if (!file_exists($this->pendingSkillsFile)) {
            return [];
        }
        
        $content = file_get_contents($this->pendingSkillsFile);
        $data = json_decode($content, true);
        
        return $data ?: [];
    }
    
    /**
     * Review a skill
     */
    public function reviewSkill($skillId, $reviewerId, $decision, $comments = '', $metadata = []) {
        $pendingSkills = $this->getPendingSkills();
        
        if (!isset($pendingSkills[$skillId])) {
            return ['success' => false, 'error' => 'Skill not found in pending list'];
        }
        
        $skill = $pendingSkills[$skillId];
        
        // Create review record
        $reviewRecord = [
            'reviewer_id' => $reviewerId,
            'decision' => $decision, // 'approve', 'reject', 'request_changes'
            'comments' => $comments,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'metadata' => $metadata
        ];
        
        // Add to skill's review history
        $skill['review_history'][] = $reviewRecord;
        $skill['last_reviewed_at'] = date('Y-m-d H:i:s');
        $skill['review_status'] = $decision;
        
        // Update the skill in pending list
        $pendingSkills[$skillId] = $skill;
        
        // Save updated pending skills
        file_put_contents($this->pendingSkillsFile, json_encode($pendingSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // If approved, move skill to main index
        if ($decision === 'approve') {
            $this->approveSkill($skillId, $skill);
        } elseif ($decision === 'reject') {
            $this->rejectSkill($skillId, $skill);
        }
        
        // Save individual review record
        $reviewFile = $this->reviewsDir . $skillId . '.json';
        file_put_contents($reviewFile, json_encode($reviewRecord, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return ['success' => true, 'message' => "Skill $decision successfully"];
    }
    
    /**
     * Approve a skill and add it to the main skills index
     */
    private function approveSkill($skillId, $skillData) {
        $indexPath = __DIR__ . '/../../data/skills_index.json';
        $skillsIndex = [];
        
        if (file_exists($indexPath)) {
            $content = file_get_contents($indexPath);
            $skillsIndex = json_decode($content, true);
            if (!$skillsIndex) {
                $skillsIndex = ['skills' => []];
            }
        } else {
            $skillsIndex = ['skills' => [], 'last_updated' => date('Y-m-d H:i:s')];
        }
        
        // Update skill status to verified
        $skillData['status'] = 'verified';
        $skillData['approved_at'] = date('Y-m-d H:i:s');

        // Add compliance information if not already present
        if (!isset($skillData['validation_status'])) {
            $skillData['validation_status'] = $skillData['validation_info']['compliance_type'] ?? 'unknown';
        }

        // Add certification level based on quality scores
        $qualityScore = $skillData['quality_score'] ?? 0;
        $securityScore = $skillData['security_score'] ?? 0;

        if ($qualityScore >= 80 && $securityScore >= 90) {
            $skillData['certification_level'] = 'certified';
        } elseif ($qualityScore >= 60 && $securityScore >= 75) {
            $skillData['certification_level'] = 'validated';
        } else {
            $skillData['certification_level'] = 'compliant';
        }
        
        // Add to skills index if not already present
        $skillExists = false;
        foreach ($skillsIndex['skills'] as $index => $existingSkill) {
            if ($existingSkill['id'] === $skillId) {
                $skillsIndex['skills'][$index] = $skillData;
                $skillExists = true;
                break;
            }
        }
        
        if (!$skillExists) {
            $skillsIndex['skills'][] = $skillData;
        }
        
        $skillsIndex['last_updated'] = date('Y-m-d H:i:s');
        
        // Save updated index
        file_put_contents($indexPath, json_encode($skillsIndex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Remove from pending skills
        $this->removeFromPending($skillId);
    }
    
    /**
     * Reject a skill
     */
    private function rejectSkill($skillId, $skillData) {
        // For rejected skills, we might want to keep them for record but mark as rejected
        // In this implementation, we'll just remove from pending and potentially log the rejection
        
        $rejectionLog = __DIR__ . '/../../data/rejected_skills.json';
        $rejections = [];
        
        if (file_exists($rejectionLog)) {
            $content = file_get_contents($rejectionLog);
            $rejections = json_decode($content, true);
            if (!$rejections) {
                $rejections = [];
            }
        }
        
        $skillData['rejected_at'] = date('Y-m-d H:i:s');
        $rejections[$skillId] = $skillData;
        
        file_put_contents($rejectionLog, json_encode($rejections, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Remove from pending skills
        $this->removeFromPending($skillId);
    }
    
    /**
     * Remove skill from pending list
     */
    private function removeFromPending($skillId) {
        $pendingSkills = $this->getPendingSkills();
        unset($pendingSkills[$skillId]);
        file_put_contents($this->pendingSkillsFile, json_encode($pendingSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Get review statistics
     */
    public function getReviewStats() {
        $pendingSkills = $this->getPendingSkills();
        $totalPending = count($pendingSkills);
        
        $rejectionLog = __DIR__ . '/../../data/rejected_skills.json';
        $totalRejected = 0;
        if (file_exists($rejectionLog)) {
            $content = file_get_contents($rejectionLog);
            $rejections = json_decode($content, true);
            $totalRejected = $rejections ? count($rejections) : 0;
        }
        
        $indexPath = __DIR__ . '/../../data/skills_index.json';
        $totalApproved = 0;
        if (file_exists($indexPath)) {
            $content = file_get_contents($indexPath);
            $skillsIndex = json_decode($content, true);
            if ($skillsIndex && isset($skillsIndex['skills'])) {
                $totalApproved = count($skillsIndex['skills']);
            }
        }
        
        return [
            'pending' => $totalPending,
            'approved' => $totalApproved,
            'rejected' => $totalRejected,
            'total_processed' => $totalApproved + $totalRejected
        ];
    }
}

// API endpoint for reviewing skills
if (basename($_SERVER['SCRIPT_NAME']) === basename(__FILE__) || !debug_backtrace()) {
    // Initialize i18n
    global $i18n;
    $i18n = new I18n();
    
    $reviewer = new SkillReviewer();
    
    // Check if request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('error.method_not_allowed')]);
        exit;
    }
    
    // Check if user is authorized as reviewer (simplified check)
    // In a real implementation, you would have proper role-based access control
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_reviewer']) || !$_SESSION['is_reviewer']) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('error.unauthorized_access')]);
        exit;
    }
    
    $skillId = $_POST['skill_id'] ?? null;
    $decision = $_POST['decision'] ?? null; // 'approve', 'reject', 'request_changes'
    $comments = $_POST['comments'] ?? '';
    
    if (!$skillId || !$decision) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('review.error.missing_parameters')]);
        exit;
    }
    
    if (!in_array($decision, ['approve', 'reject', 'request_changes'])) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('review.error.invalid_decision')]);
        exit;
    }
    
    $result = $reviewer->reviewSkill($skillId, $_SESSION['user_id'], $decision, $comments);
    
    header('Content-Type: application/json');
    if ($result['success']) {
        echo json_encode($result);
    } else {
        http_response_code(400);
        echo json_encode($result);
    }
}