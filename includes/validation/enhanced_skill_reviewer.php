<?php
/**
 * Enhanced Skill Reviewer with OpenClaw-aligned Audit Standards
 * For FreeAgentSkills.com
 * 
 * Features:
 * - Multi-dimensional quality scoring (code quality, documentation, usability, security)
 * - Automated quality audit integration
 * - Certification levels aligned with OpenClaw standards
 * - Automated + manual review workflow
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/skill_quality_auditor.php';

class EnhancedSkillReviewer {
    private $reviewsDir;
    private $pendingSkillsFile;
    private $qualityAuditor;
    
    // OpenClaw-aligned certification levels
    const CERT_LEVEL_TRUSTED = 'trusted';      // Highest: quality>=90, security>=95, usability>=90
    const CERT_LEVEL_VERIFIED = 'verified';     // High: quality>=75, security>=85, usability>=75
    const CERT_LEVEL_COMPLIANT = 'compliant';   // Basic: quality>=60, security>=70, usability>=60
    const CERT_LEVEL_EXPERIMENTAL = 'experimental'; // New skills, needs more user feedback
    
    // Review types
    const REVIEW_TYPE_AUTO = 'auto';           // Automated quality audit
    const REVIEW_TYPE_MANUAL = 'manual';        // Human reviewer
    const REVIEW_TYPE_COMMUNITY = 'community';  // Community feedback based
    
    public function __construct() {
        $this->reviewsDir = __DIR__ . '/../../data/reviews/';
        $this->pendingSkillsFile = __DIR__ . '/../../data/pending_skills.json';
        $this->qualityAuditor = new SkillQualityAuditor();
        
        // Create directories if they don't exist
        if (!is_dir($this->reviewsDir)) {
            mkdir($this->reviewsDir, 0755, true);
        }
    }
    
    /**
     * Submit a skill for review with automated quality audit
     */
    public function submitSkillForReview($skillId, $skillData, $autoAudit = true) {
        // Load pending skills
        $pendingSkills = $this->getPendingSkills();
        
        // Add submission metadata
        $skillData['submitted_at'] = date('Y-m-d H:i:s');
        $skillData['review_status'] = 'pending';
        $skillData['review_history'] = [];
        
        // Perform automated quality audit if requested
        if ($autoAudit && !empty($skillData['implementation_file'])) {
            $qualityScore = $this->qualityAuditor->auditSkill($skillId, $skillData);
            $skillData['quality_audit'] = $qualityScore;
            $skillData['quality_score'] = $qualityScore['overall_score'] ?? 0;
            $skillData['security_score'] = $qualityScore['security_score'] ?? 0;
            $skillData['usability_score'] = $qualityScore['usability_score'] ?? 0;
            $skillData['documentation_score'] = $qualityScore['documentation_score'] ?? 0;
        }
        
        $pendingSkills[$skillId] = $skillData;
        
        // Save pending skills
        file_put_contents($this->pendingSkillsFile, json_encode($pendingSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true,
            'message' => 'Skill submitted for review',
            'auto_audit' => $autoAudit ? ($skillData['quality_audit'] ?? null) : null
        ];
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
     * Get skills pending auto-review (based on quality score threshold)
     */
    public function getAutoApproveCandidates($threshold = 80) {
        $pendingSkills = $this->getPendingSkills();
        $candidates = [];
        
        foreach ($pendingSkills as $skillId => $skill) {
            $qualityScore = $skill['quality_score'] ?? 0;
            $securityScore = $skill['security_score'] ?? 0;
            
            // Auto-approve if quality >= threshold and security is good
            if ($qualityScore >= $threshold && $securityScore >= 70) {
                $candidates[$skillId] = $skill;
            }
        }
        
        return $candidates;
    }
    
    /**
     * Batch auto-approve skills that meet quality thresholds
     */
    public function batchAutoApprove($threshold = 80) {
        $candidates = $this->getAutoApproveCandidates($threshold);
        $approved = [];
        
        foreach ($candidates as $skillId => $skill) {
            $result = $this->reviewSkill($skillId, 'system_auto', 'approve', 'Auto-approved based on quality audit scores', [
                'review_type' => self::REVIEW_TYPE_AUTO,
                'quality_score' => $skill['quality_score'] ?? 0,
                'security_score' => $skill['security_score'] ?? 0
            ]);
            
            if ($result['success']) {
                $approved[] = $skillId;
            }
        }
        
        return [
            'total_candidates' => count($candidates),
            'approved' => $approved,
            'timestamp' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Review a skill with enhanced decision logic
     */
    public function reviewSkill($skillId, $reviewerId, $decision, $comments = '', $metadata = []) {
        $pendingSkills = $this->getPendingSkills();
        
        if (!isset($pendingSkills[$skillId])) {
            return ['success' => false, 'error' => 'Skill not found in pending list'];
        }
        
        $skill = $pendingSkills[$skillId];
        
        // Determine certification level based on scores
        $certificationLevel = $this->determineCertificationLevel($skill);
        
        // Create review record
        $reviewRecord = [
            'reviewer_id' => $reviewerId,
            'decision' => $decision, // 'approve', 'reject', 'request_changes'
            'comments' => $comments,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'metadata' => $metadata,
            'certification_level' => $certificationLevel
        ];
        
        // Add to skill's review history
        $skill['review_history'][] = $reviewRecord;
        $skill['last_reviewed_at'] = date('Y-m-d H:i:s');
        $skill['review_status'] = $decision;
        $skill['certification_level'] = $certificationLevel;
        
        // Update the skill in pending list
        $pendingSkills[$skillId] = $skill;
        
        // Save updated pending skills
        file_put_contents($this->pendingSkillsFile, json_encode($pendingSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        // Handle decision
        if ($decision === 'approve') {
            $this->approveSkill($skillId, $skill);
        } elseif ($decision === 'reject') {
            $this->rejectSkill($skillId, $skill);
        }
        
        // Save individual review record
        $reviewFile = $this->reviewsDir . $skillId . '.json';
        file_put_contents($reviewFile, json_encode($reviewRecord, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        return [
            'success' => true, 
            'message' => "Skill $decision successfully",
            'certification_level' => $certificationLevel
        ];
    }
    
    /**
     * Determine certification level based on quality scores (OpenClaw-aligned)
     */
    private function determineCertificationLevel($skill) {
        $qualityScore = $skill['quality_score'] ?? 0;
        $securityScore = $skill['security_score'] ?? 0;
        $usabilityScore = $skill['usability_score'] ?? 0;
        $docScore = $skill['documentation_score'] ?? 0;
        
        // Trusted: Highest quality across all dimensions
        if ($qualityScore >= 90 && $securityScore >= 95 && $usabilityScore >= 90 && $docScore >= 85) {
            return self::CERT_LEVEL_TRUSTED;
        }
        
        // Verified: High quality but not top tier
        if ($qualityScore >= 75 && $securityScore >= 85 && $usabilityScore >= 75) {
            return self::CERT_LEVEL_VERIFIED;
        }
        
        // Compliant: Basic quality requirements met
        if ($qualityScore >= 60 && $securityScore >= 70 && $usabilityScore >= 60) {
            return self::CERT_LEVEL_COMPLIANT;
        }
        
        // Experimental: New skills or below threshold
        return self::CERT_LEVEL_EXPERIMENTAL;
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
        
        // Ensure certification level is set
        if (!isset($skillData['certification_level'])) {
            $skillData['certification_level'] = $this->determineCertificationLevel($skillData);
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
     * Get review statistics with certification breakdown
     */
    public function getReviewStats() {
        $pendingSkills = $this->getPendingSkills();
        $totalPending = count($pendingSkills);
        
        // Count by certification level
        $certBreakdown = [
            self::CERT_LEVEL_TRUSTED => 0,
            self::CERT_LEVEL_VERIFIED => 0,
            self::CERT_LEVEL_COMPLIANT => 0,
            self::CERT_LEVEL_EXPERIMENTAL => 0
        ];
        
        foreach ($pendingSkills as $skill) {
            $level = $skill['certification_level'] ?? self::CERT_LEVEL_EXPERIMENTAL;
            if (isset($certBreakdown[$level])) {
                $certBreakdown[$level]++;
            }
        }
        
        // Rejection stats
        $rejectionLog = __DIR__ . '/../../data/rejected_skills.json';
        $totalRejected = 0;
        if (file_exists($rejectionLog)) {
            $content = file_get_contents($rejectionLog);
            $rejections = json_decode($content, true);
            $totalRejected = $rejections ? count($rejections) : 0;
        }
        
        // Approved stats
        $indexPath = __DIR__ . '/../../data/skills_index.json';
        $approvedStats = [
            'total' => 0,
            'by_certification' => []
        ];
        
        if (file_exists($indexPath)) {
            $content = file_get_contents($indexPath);
            $skillsIndex = json_decode($content, true);
            if ($skillsIndex && isset($skillsIndex['skills'])) {
                $approvedStats['total'] = count($skillsIndex['skills']);
                
                foreach ($skillsIndex['skills'] as $skill) {
                    $level = $skill['certification_level'] ?? self::CERT_LEVEL_EXPERIMENTAL;
                    if (!isset($approvedStats['by_certification'][$level])) {
                        $approvedStats['by_certification'][$level] = 0;
                    }
                    $approvedStats['by_certification'][$level]++;
                }
            }
        }
        
        return [
            'pending' => $totalPending,
            'pending_by_certification' => $certBreakdown,
            'approved' => $approvedStats['total'],
            'approved_by_certification' => $approvedStats['by_certification'],
            'rejected' => $totalRejected,
            'total_processed' => $approvedStats['total'] + $totalRejected
        ];
    }
    
    /**
     * Get skill quality trends (for dashboard)
     */
    public function getQualityTrends($days = 30) {
        $reviewsDir = $this->reviewsDir;
        $trends = [];
        
        if (!is_dir($reviewsDir)) {
            return $trends;
        }
        
        $files = glob($reviewsDir . '*.json');
        $cutoffTime = strtotime("-{$days} days");
        
        foreach ($files as $file) {
            $content = file_get_contents($file);
            $review = json_decode($content, true);
            
            if (!$review || !isset($review['reviewed_at'])) {
                continue;
            }
            
            $reviewTime = strtotime($review['reviewed_at']);
            if ($reviewTime < $cutoffTime) {
                continue;
            }
            
            $date = date('Y-m-d', $reviewTime);
            if (!isset($trends[$date])) {
                $trends[$date] = ['approved' => 0, 'rejected' => 0, 'total' => 0];
            }
            
            $trends[$date]['total']++;
            if ($review['decision'] === 'approve') {
                $trends[$date]['approved']++;
            } else {
                $trends[$date]['rejected']++;
            }
        }
        
        return $trends;
    }
    
    /**
     * Re-audit a skill (for manual re-submission)
     */
    public function reAuditSkill($skillId) {
        $pendingSkills = $this->getPendingSkills();
        
        if (!isset($pendingSkills[$skillId])) {
            return ['success' => false, 'error' => 'Skill not found'];
        }
        
        $skill = $pendingSkills[$skillId];
        
        // Re-perform quality audit
        if (!empty($skill['implementation_file'])) {
            $qualityScore = $this->qualityAuditor->auditSkill($skillId, $skill);
            $skill['quality_audit'] = $qualityScore;
            $skill['quality_score'] = $qualityScore['overall_score'] ?? 0;
            $skill['security_score'] = $qualityScore['security_score'] ?? 0;
            $skill['usability_score'] = $qualityScore['usability_score'] ?? 0;
            $skill['documentation_score'] = $qualityScore['documentation_score'] ?? 0;
            $skill['last_audit_at'] = date('Y-m-d H:i:s');
            
            $pendingSkills[$skillId] = $skill;
            file_put_contents($this->pendingSkillsFile, json_encode($pendingSkills, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            return [
                'success' => true,
                'quality_audit' => $qualityScore,
                'new_certification_level' => $this->determineCertificationLevel($skill)
            ];
        }
        
        return ['success' => false, 'error' => 'No implementation file to audit'];
    }
}

// API endpoint for reviewing skills
if (basename($_SERVER['SCRIPT_NAME']) === basename(__FILE__) || !debug_backtrace()) {
    // Initialize i18n
    global $i18n;
    $i18n = new I18n();
    
    $reviewer = new EnhancedSkillReviewer();
    
    // Check if request method is POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('error.method_not_allowed')]);
        exit;
    }
    
    // Check if user is authorized as reviewer
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_reviewer']) || !$_SESSION['is_reviewer']) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => t('error.unauthorized_access')]);
        exit;
    }
    
    $action = $_POST['action'] ?? 'review';
    $skillId = $_POST['skill_id'] ?? null;
    
    switch ($action) {
        case 'submit':
            // Submit skill for review
            $skillData = json_decode($_POST['skill_data'] ?? '{}', true);
            $result = $reviewer->submitSkillForReview($skillId, $skillData, true);
            break;
            
        case 'review':
            // Manual review
            $decision = $_POST['decision'] ?? null;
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
            break;
            
        case 'auto_approve':
            // Batch auto-approve
            $threshold = isset($_POST['threshold']) ? floatval($_POST['threshold']) : 80;
            $result = $reviewer->batchAutoApprove($threshold);
            break;
            
        case 'stats':
            // Get review statistics
            $result = $reviewer->getReviewStats();
            break;
            
        case 'trends':
            // Get quality trends
            $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
            $result = $reviewer->getQualityTrends($days);
            break;
            
        case 'reaudit':
            // Re-audit a skill
            $result = $reviewer->reAuditSkill($skillId);
            break;
            
        case 'pending':
            // Get pending skills
            $result = $reviewer->getPendingSkills();
            break;
            
        default:
            http_response_code(400);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unknown action']);
            exit;
    }
    
    header('Content-Type: application/json');
    if (isset($result['success']) && !$result['success']) {
        http_response_code(400);
        echo json_encode($result);
    } else {
        echo json_encode($result);
    }
}
?>
