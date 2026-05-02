<?php
/**
 * Skill Quality Auditor - Automated Quality Analysis
 * For FreeAgentSkills.com
 * 
 * Multi-dimensional quality scoring:
 * - Code Quality: structure, complexity, best practices
 * - Security: vulnerability scanning, dangerous patterns
 * - Usability: documentation, examples, ease of use
 * - Documentation: README quality, API docs, comments
 */

require_once __DIR__ . '/skill_validation.php';

class SkillQualityAuditor {
    private $validationService;
    private $auditCacheFile;
    
    // Quality dimensions with weights
    const DIMENSION_CODE_QUALITY = 'code_quality';
    const DIMENSION_SECURITY = 'security';
    const DIMENSION_USABILITY = 'usability';
    const DIMENSION_DOCUMENTATION = 'documentation';
    
    // Scoring weights for overall score
    const WEIGHT_CODE_QUALITY = 0.35;
    const WEIGHT_SECURITY = 0.30;
    const WEIGHT_USABILITY = 0.20;
    const WEIGHT_DOCUMENTATION = 0.15;
    
    public function __construct() {
        $this->validationService = new SkillValidationService();
        $this->auditCacheFile = __DIR__ . '/../data/quality_audit_cache.json';
    }
    
    /**
     * Perform comprehensive quality audit on a skill
     */
    public function auditSkill($skillId, $skillData) {
        $auditStartTime = microtime(true);
        
        // Initialize audit result
        $audit = [
            'skill_id' => $skillId,
            'audited_at' => date('Y-m-d H:i:s'),
            'dimensions' => [],
            'overall_score' => 0,
            'issues' => [],
            'recommendations' => []
        ];
        
        // 1. Code Quality Analysis
        $codeQuality = $this->analyzeCodeQuality($skillData);
        $audit['dimensions'][self::DIMENSION_CODE_QUALITY] = $codeQuality;
        
        // 2. Security Analysis (reuse existing validation)
        $security = $this->analyzeSecurity($skillId, $skillData);
        $audit['dimensions'][self::DIMENSION_SECURITY] = $security;
        
        // 3. Usability Analysis
        $usability = $this->analyzeUsability($skillData);
        $audit['dimensions'][self::DIMENSION_USABILITY] = $usability;
        
        // 4. Documentation Analysis
        $documentation = $this->analyzeDocumentation($skillData);
        $audit['dimensions'][self::DIMENSION_DOCUMENTATION] = $documentation;
        
        // Calculate weighted overall score
        $audit['overall_score'] = round(
            ($codeQuality['score'] * self::WEIGHT_CODE_QUALITY) +
            ($security['score'] * self::WEIGHT_SECURITY) +
            ($usability['score'] * self::WEIGHT_USABILITY) +
            ($documentation['score'] * self::WEIGHT_DOCUMENTATION)
        );
        
        // Extract individual scores for easy access
        $audit['code_quality_score'] = $codeQuality['score'];
        $audit['security_score'] = $security['score'];
        $audit['usability_score'] = $usability['score'];
        $audit['documentation_score'] = $documentation['score'];
        
        // Collect all issues
        $audit['issues'] = array_merge(
            $codeQuality['issues'] ?? [],
            $security['issues'] ?? [],
            $usability['issues'] ?? [],
            $documentation['issues'] ?? []
        );
        
        // Generate recommendations
        $audit['recommendations'] = $this->generateRecommendations($audit['dimensions']);
        
        $audit['execution_time_ms'] = round((microtime(true) - $auditStartTime) * 1000);
        
        // Cache the audit result
        $this->cacheAuditResult($skillId, $audit);
        
        return $audit;
    }
    
    /**
     * Analyze code quality dimension
     */
    private function analyzeCodeQuality($skillData) {
        $result = [
            'dimension' => self::DIMENSION_CODE_QUALITY,
            'score' => 0,
            'issues' => [],
            'details' => []
        ];
        
        $score = 70; // Base score
        $details = [];
        
        // Check skill.json structure
        $hasValidJson = !empty($skillData['skill_json']) || !empty($skillData['implementation_file']);
        if (!$hasValidJson) {
            $result['issues'][] = [
                'type' => 'missing_implementation',
                'severity' => 'high',
                'message' => 'No implementation file or skill.json found'
            ];
            $score -= 30;
        } else {
            $score += 10;
            $details['has_implementation'] = true;
        }
        
        // Check for proper skill structure
        if (!empty($skillData['skill_json'])) {
            $skillJson = is_array($skillData['skill_json']) 
                ? $skillData['skill_json'] 
                : json_decode($skillData['skill_json'], true);
            
            if ($skillJson) {
                // Check required fields
                $requiredFields = ['name', 'description', 'version'];
                $missingFields = [];
                foreach ($requiredFields as $field) {
                    if (empty($skillJson[$field])) {
                        $missingFields[] = $field;
                    }
                }
                
                if (!empty($missingFields)) {
                    $result['issues'][] = [
                        'type' => 'missing_required_fields',
                        'severity' => 'medium',
                        'message' => 'Missing required fields: ' . implode(', ', $missingFields)
                    ];
                    $score -= 5 * count($missingFields);
                } else {
                    $score += 10;
                    $details['has_required_fields'] = true;
                }
                
                // Check for actions/tools defined
                if (!empty($skillJson['actions']) || !empty($skillJson['tools']) || !empty($skillJson['capabilities'])) {
                    $score += 10;
                    $details['has_actions'] = true;
                } else {
                    $result['issues'][] = [
                        'type' => 'no_actions_defined',
                        'severity' => 'medium',
                        'message' => 'No actions, tools, or capabilities defined'
                    ];
                    $score -= 10;
                }
                
                // Check for examples
                if (!empty($skillJson['examples'])) {
                    $score += 5;
                    $details['has_examples'] = true;
                }
            }
        }
        
        // Check author information
        if (!empty($skillData['author'])) {
            $score += 5;
            $details['has_author'] = true;
        } else {
            $result['issues'][] = [
                'type' => 'missing_author',
                'severity' => 'low',
                'message' => 'No author information provided'
            ];
            $score -= 5;
        }
        
        // Check version
        if (!empty($skillData['version'])) {
            $score += 5;
            $details['has_version'] = true;
        } else {
            $result['issues'][] = [
                'type' => 'missing_version',
                'severity' => 'low',
                'message' => 'No version information provided'
            ];
            $score -= 3;
        }
        
        // Normalize score to 0-100
        $result['score'] = max(0, min(100, $score));
        $result['details'] = $details;
        
        return $result;
    }
    
    /**
     * Analyze security dimension
     */
    private function analyzeSecurity($skillId, $skillData) {
        $result = [
            'dimension' => self::DIMENSION_SECURITY,
            'score' => 0,
            'issues' => [],
            'details' => []
        ];
        
        $score = 80; // Base score
        $details = [];
        
        // Use existing security validation if available
        if (!empty($skillData['security_status'])) {
            switch ($skillData['security_status']) {
                case 'verified':
                    $score = 95;
                    $details['security_status'] = 'verified';
                    break;
                case 'flagged':
                    $score = 60;
                    $details['security_status'] = 'flagged';
                    $result['issues'][] = [
                        'type' => 'flagged_status',
                        'severity' => 'high',
                        'message' => 'Skill has been flagged for security review'
                    ];
                    break;
                case 'rejected':
                    $score = 20;
                    $details['security_status'] = 'rejected';
                    $result['issues'][] = [
                        'type' => 'rejected_status',
                        'severity' => 'critical',
                        'message' => 'Skill has been rejected for security reasons'
                    ];
                    break;
                default:
                    $details['security_status'] = 'unknown';
            }
        } else {
            // No existing validation, assume neutral
            $score = 70;
            $details['security_status'] = 'not_validated';
        }
        
        // Check for dangerous permissions
        if (!empty($skillData['permissions'])) {
            $permissions = is_array($skillData['permissions']) 
                ? $skillData['permissions'] 
                : [$skillData['permissions']];
            
            $dangerousPermissions = ['shell', 'system', 'exec', 'process'];
            $foundDangerous = array_intersect($permissions, $dangerousPermissions);
            
            if (!empty($foundDangerous)) {
                $result['issues'][] = [
                    'type' => 'dangerous_permissions',
                    'severity' => 'high',
                    'message' => 'Skill requests dangerous permissions: ' . implode(', ', $foundDangerous)
                ];
                $score -= 20;
            }
        }
        
        // Check for execute_on_load (security concern)
        if (!empty($skillData['skill_json']['execute_on_load'])) {
            $result['issues'][] = [
                'type' => 'auto_execute_risk',
                'severity' => 'medium',
                'message' => 'Skill has execute_on_load which could be a security risk'
            ];
            $score -= 15;
        }
        
        // Check validation results if available
        if (!empty($skillData['validation_results'])) {
            $validation = $skillData['validation_results'];
            if (!empty($validation['issues_found'])) {
                $criticalCount = 0;
                $highCount = 0;
                
                foreach ($validation['issues_found'] as $issue) {
                    if ($issue['severity'] === 'critical') $criticalCount++;
                    if ($issue['severity'] === 'high') $highCount++;
                }
                
                $score -= ($criticalCount * 15) + ($highCount * 8);
                
                $result['issues'][] = [
                    'type' => 'validation_issues',
                    'severity' => 'high',
                    'message' => "Found {$criticalCount} critical and {$highCount} high severity issues in validation"
                ];
            }
        }
        
        // Normalize score
        $result['score'] = max(0, min(100, $score));
        $result['details'] = $details;
        
        return $result;
    }
    
    /**
     * Analyze usability dimension
     */
    private function analyzeUsability($skillData) {
        $result = [
            'dimension' => self::DIMENSION_USABILITY,
            'score' => 0,
            'issues' => [],
            'details' => []
        ];
        
        $score = 60; // Base score
        $details = [];
        
        // Check description quality
        $description = $skillData['description'] ?? ($skillData['skill_json']['description'] ?? '');
        
        if (empty($description)) {
            $result['issues'][] = [
                'type' => 'missing_description',
                'severity' => 'high',
                'message' => 'No description provided'
            ];
            $score -= 20;
        } else {
            $descLength = strlen($description);
            if ($descLength < 50) {
                $result['issues'][] = [
                    'type' => 'short_description',
                    'severity' => 'medium',
                    'message' => 'Description is too short (less than 50 characters)'
                ];
                $score -= 10;
            } elseif ($descLength > 500) {
                $score += 10;
                $details['good_description_length'] = true;
            } else {
                $score += 5;
            }
        }
        
        // Check for categories/tags (helps discoverability)
        $hasCategories = !empty($skillData['categories']);
        $hasTags = !empty($skillData['tags']);
        
        if ($hasCategories) {
            $score += 10;
            $details['has_categories'] = true;
        } else {
            $result['issues'][] = [
                'type' => 'missing_categories',
                'severity' => 'medium',
                'message' => 'No categories specified'
            ];
            $score -= 10;
        }
        
        if ($hasTags) {
            $score += 5;
            $details['has_tags'] = true;
        }
        
        // Check for README or documentation
        $hasReadme = !empty($skillData['readme']) || !empty($skillData['skill_json']['readme']);
        if ($hasReadme) {
            $readmeLength = strlen($skillData['readme'] ?? $skillData['skill_json']['readme'] ?? '');
            if ($readmeLength > 200) {
                $score += 15;
                $details['has_good_readme'] = true;
            } else {
                $score += 5;
            }
        } else {
            $result['issues'][] = [
                'type' => 'missing_readme',
                'severity' => 'medium',
                'message' => 'No README or documentation provided'
            ];
            $score -= 15;
        }
        
        // Check for examples in skill.json
        if (!empty($skillData['skill_json']['examples'])) {
            $score += 10;
            $details['has_examples'] = true;
        }
        
        // Check for installation instructions
        if (!empty($skillData['skill_json']['installation']) || !empty($skillData['skill_json']['setup'])) {
            $score += 5;
            $details['has_installation_instructions'] = true;
        }
        
        // Normalize score
        $result['score'] = max(0, min(100, $score));
        $result['details'] = $details;
        
        return $result;
    }
    
    /**
     * Analyze documentation dimension
     */
    private function analyzeDocumentation($skillData) {
        $result = [
            'dimension' => self::DIMENSION_DOCUMENTATION,
            'score' => 0,
            'issues' => [],
            'details' => []
        ];
        
        $score = 50; // Base score
        $details = [];
        
        // Check README
        $readme = $skillData['readme'] ?? ($skillData['skill_json']['readme'] ?? '');
        
        if (empty($readme)) {
            $result['issues'][] = [
                'type' => 'no_readme',
                'severity' => 'high',
                'message' => 'No README file'
            ];
            $score -= 25;
        } else {
            $readmeLength = strlen($readme);
            
            // Check for sections commonly found in good READMEs
            $sections = ['installation', 'usage', 'example', 'api', 'configuration', 'license', 'contributing'];
            $foundSections = 0;
            
            foreach ($sections as $section) {
                if (stripos($readme, $section) !== false) {
                    $foundSections++;
                }
            }
            
            $score += min(20, $foundSections * 4); // Up to 20 points for sections
            $details['sections_found'] = $foundSections;
            
            // Check README length
            if ($readmeLength > 1000) {
                $score += 15;
                $details['comprehensive_readme'] = true;
            } elseif ($readmeLength > 500) {
                $score += 10;
            } elseif ($readmeLength < 100) {
                $score -= 10;
                $result['issues'][] = [
                    'type' => 'short_readme',
                    'severity' => 'medium',
                    'message' => 'README is very short'
                ];
            }
        }
        
        // Check for code comments (in implementation)
        if (!empty($skillData['implementation_file'])) {
            // This would require actually reading the file
            // For now, mark as not checked
            $details['implementation_checked'] = false;
        }
        
        // Check for API documentation
        if (!empty($skillData['skill_json']['api']) || !empty($skillData['skill_json']['endpoints'])) {
            $score += 10;
            $details['has_api_docs'] = true;
        }
        
        // Check for changelog
        if (!empty($skillData['skill_json']['changelog']) || !empty($skillData['skill_json']['versions'])) {
            $score += 5;
            $details['has_changelog'] = true;
        }
        
        // Normalize score
        $result['score'] = max(0, min(100, $score));
        $result['details'] = $details;
        
        return $result;
    }
    
    /**
     * Generate recommendations based on audit results
     */
    private function generateRecommendations($dimensions) {
        $recommendations = [];
        
        // Code quality recommendations
        if (isset($dimensions[self::DIMENSION_CODE_QUALITY])) {
            $cq = $dimensions[self::DIMENSION_CODE_QUALITY];
            if ($cq['score'] < 70) {
                $recommendations[] = 'Improve code quality: Add proper structure, actions, and required fields';
            }
            if (empty($cq['details']['has_examples'])) {
                $recommendations[] = 'Add usage examples to your skill to improve usability';
            }
        }
        
        // Security recommendations
        if (isset($dimensions[self::DIMENSION_SECURITY])) {
            $sec = $dimensions[self::DIMENSION_SECURITY];
            if ($sec['score'] < 70) {
                $recommendations[] = 'Address security issues: Review permissions and remove dangerous functions';
            }
            if ($sec['details']['security_status'] === 'not_validated') {
                $recommendations[] = 'Run a security scan on your skill before publishing';
            }
        }
        
        // Usability recommendations
        if (isset($dimensions[self::DIMENSION_USABILITY])) {
            $usab = $dimensions[self::DIMENSION_USABILITY];
            if ($usab['score'] < 60) {
                $recommendations[] = 'Improve usability: Add categories, tags, and better description';
            }
            if (empty($usab['details']['has_good_readme'])) {
                $recommendations[] = 'Write a comprehensive README with installation and usage instructions';
            }
        }
        
        // Documentation recommendations
        if (isset($dimensions[self::DIMENSION_DOCUMENTATION])) {
            $doc = $dimensions[self::DIMENSION_DOCUMENTATION];
            if ($doc['score'] < 50) {
                $recommendations[] = 'Improve documentation: Add README with all standard sections';
            }
            if (empty($doc['details']['has_api_docs'])) {
                $recommendations[] = 'Consider adding API documentation if your skill exposes functions';
            }
        }
        
        return $recommendations;
    }
    
    /**
     * Cache audit result
     */
    private function cacheAuditResult($skillId, $audit) {
        $cache = [];
        
        if (file_exists($this->auditCacheFile)) {
            $cache = json_decode(file_get_contents($this->auditCacheFile), true) ?: [];
        }
        
        $cache[$skillId] = $audit;
        
        // Keep only last 1000 audits
        if (count($cache) > 1000) {
            $cache = array_slice($cache, -1000, null, true);
        }
        
        file_put_contents($this->auditCacheFile, json_encode($cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Get cached audit result
     */
    public function getCachedAudit($skillId) {
        if (!file_exists($this->auditCacheFile)) {
            return null;
        }
        
        $cache = json_decode(file_get_contents($this->auditCacheFile), true);
        return $cache[$skillId] ?? null;
    }
    
    /**
     * Batch audit multiple skills
     */
    public function batchAudit($skills) {
        $results = [];
        
        foreach ($skills as $skillId => $skillData) {
            $results[$skillId] = $this->auditSkill($skillId, $skillData);
        }
        
        return $results;
    }
}
?>
