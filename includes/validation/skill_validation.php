<?php
/**
 * Skill Validation Service for FreeAgentSkills.com
 * 
 * This service handles comprehensive validation of skills including security scanning,
 * specification compliance, and quality assessment.
 */

class SkillValidationService 
{
    private $securityScansFile;
    private $validationRules;
    
    public function __construct() 
    {
        $this->securityScansFile = __DIR__ . '/../data/security_scans.json';
        
        // Define validation rules based on agentskills.io specification
        $this->validationRules = [
            'required_fields' => [
                'id', 'name', 'description', 'author', 'version', 'skill_json'
            ],
            'security_patterns' => [
                // Dangerous PHP functions
                'eval' => '/\beval\s*\(/i',
                'exec' => '/\bexec\s*\(/i',
                'system' => '/\bsystem\s*\(/i',
                'passthru' => '/\bpassthru\s*\(/i',
                'shell_exec' => '/\bshell_exec\s*\(/i',
                'proc_open' => '/\bproc_open\s*\(/i',
                'pcntl_exec' => '/\bpcntl_exec\s*\(/i',
                'assert' => '/\bassert\s*\(/i',
                'create_function' => '/\bcreate_function\s*\(/i',
                'unserialize' => '/\bunserialize\s*\(/i',
                'file_get_contents_phar' => '/\bfile_get_contents\s*\(\s*["\']phar:/', // Phar deserialization
                'include_dynamic' => '/(include|include_once|require|require_once)\s+[\$\w]/i', // Dynamic includes
                'file_operations' => '/(file_get_contents|file_put_contents|fwrite|fopen)\s*\(\s*\$_/i', // File operations with user input
                'command_injection' => '/(exec|system|shell_exec|passthru)\s*\(\s*\$_/i', // Command injection with user input
            ],
            'file_types' => [
                'allowed' => ['php', 'js', 'py', 'json', 'txt', 'md', 'css', 'html', 'htm'],
                'forbidden' => ['exe', 'bat', 'cmd', 'com', 'pif', 'scr', 'vbs', 'vbe', 'js', 'jse', 'wsf', 'wsh', 'msi', 'msp', 'hta', 'cpl', 'dll', 'sys', 'bin', 'sh', 'bash', 'zsh', 'fish', 'pkl', 'pickle', 'dat', 'db', 'sql', 'sock', 'socket']
            ]
        ];
        
        // Ensure security scans file exists
        $this->ensureSecurityScansFileExists();
    }
    
    /**
     * Ensure the security scans file exists with proper structure
     */
    private function ensureSecurityScansFileExists() 
    {
        if (!file_exists($this->securityScansFile)) {
            $defaultData = [
                'security_scans' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
            
            file_put_contents($this->securityScansFile, json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    
    /**
     * Validate a skill package for security and compliance
     */
    public function validateSkillSecurity($skillPath, $skillId) 
    {
        $validationStartTime = microtime(true);
        
        $result = [
            'success' => false,
            'skill_id' => $skillId,
            'validation_start_time' => date('c', (int)$validationStartTime),
            'issues_found' => [],
            'security_status' => 'pending',
            'scan_summary' => '',
            'validation_results' => [],
            'execution_time_ms' => 0
        ];
        
        try {
            // Check if skill path exists
            if (!file_exists($skillPath)) {
                $result['issues_found'][] = [
                    'type' => 'file_not_found',
                    'severity' => 'critical',
                    'location' => $skillPath,
                    'description' => "Skill package file does not exist"
                ];
                $result['security_status'] = 'rejected';
                $result['scan_summary'] = 'Skill package file does not exist';
                $result['execution_time_ms'] = (microtime(true) - $validationStartTime) * 1000;
                return $result;
            }
            
            // If it's a ZIP file, extract it temporarily for scanning
            $extractedPath = null;
            if (pathinfo($skillPath, PATHINFO_EXTENSION) === 'zip') {
                $extractedPath = $this->extractZip($skillPath);
                if (!$extractedPath) {
                    $result['issues_found'][] = [
                        'type' => 'extraction_failed',
                        'severity' => 'critical',
                        'location' => $skillPath,
                        'description' => 'Could not extract skill package'
                    ];
                    $result['security_status'] = 'rejected';
                    $result['scan_summary'] = 'Could not extract skill package';
                    $result['execution_time_ms'] = (microtime(true) - $validationStartTime) * 1000;
                    return $result;
                }
                $scanPath = $extractedPath;
            } else {
                $scanPath = $skillPath;
            }
            
            // 1. Check for skill.json file and validate its structure
            $skillJsonPath = $scanPath . '/skill.json';
            if (!file_exists($skillJsonPath)) {
                $result['issues_found'][] = [
                    'type' => 'missing_skill_json',
                    'severity' => 'critical',
                    'location' => 'skill.json',
                    'description' => 'skill.json file is missing from the package'
                ];
            } else {
                $skillJsonContent = file_get_contents($skillJsonPath);
                $skillData = json_decode($skillJsonContent, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $result['issues_found'][] = [
                        'type' => 'invalid_json',
                        'severity' => 'critical',
                        'location' => 'skill.json',
                        'description' => 'skill.json contains invalid JSON: ' . json_last_error_msg()
                    ];
                } else {
                    // Validate required fields in skill.json
                    foreach ($this->validationRules['required_fields'] as $field) {
                        if (!isset($skillData[$field])) {
                            $result['issues_found'][] = [
                                'type' => 'missing_required_field',
                                'severity' => 'high',
                                'location' => 'skill.json',
                                'description' => "Missing required field in skill.json: {$field}"
                            ];
                        }
                    }
                }
            }
            
            // 2. Scan for dangerous functions in code files
            $this->scanForDangerousFunctions($scanPath, $result);
            
            // 3. Check for forbidden file types
            $this->checkForbiddenFileTypes($scanPath, $result);
            
            // 4. Check for potentially dangerous patterns in skill.json
            if (isset($skillData)) {
                $this->checkSkillJsonSecurity($skillData, $result);
            }
            
            // Determine security status based on issues found
            $this->determineSecurityStatus($result);
            
            // Record the security scan result
            $this->recordSecurityScan($result);
            
            $result['execution_time_ms'] = (microtime(true) - $validationStartTime) * 1000;
            $result['success'] = true;
            
            // Clean up extracted files if needed
            if ($extractedPath && file_exists($extractedPath)) {
                $this->removeDirectory($extractedPath);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $result['issues_found'][] = [
                'type' => 'validation_exception',
                'severity' => 'critical',
                'location' => 'validation_service',
                'description' => 'Exception during validation: ' . $e->getMessage()
            ];
            $result['security_status'] = 'rejected';
            $result['scan_summary'] = 'Validation failed with exception: ' . $e->getMessage();
            $result['execution_time_ms'] = (microtime(true) - $validationStartTime) * 1000;
            
            // Record the failed validation
            $this->recordSecurityScan($result);
            
            return $result;
        }
    }
    
    /**
     * Scan for dangerous functions in code files
     */
    private function scanForDangerousFunctions($scanPath, &$result) 
    {
        // Get all code files to scan
        $extensionsToScan = ['php', 'js', 'py', 'sh', 'pl', 'rb', 'asp', 'aspx', 'jsp', 'jspx', 'cgi'];
        $filesToScan = $this->getFilesRecursively($scanPath, $extensionsToScan);
        
        foreach ($filesToScan as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                continue;
            }
            
            // Get relative path for reporting
            $relativePath = str_replace($scanPath . DIRECTORY_SEPARATOR, '', $file);
            
            foreach ($this->validationRules['security_patterns'] as $patternName => $pattern) {
                if (preg_match_all($pattern, $content, $matches, PREG_OFFSET_CAPTURE)) {
                    foreach ($matches[0] as $match) {
                        $result['issues_found'][] = [
                            'type' => 'dangerous_function',
                            'severity' => $this->getSeverityForPattern($patternName),
                            'location' => $relativePath,
                            'description' => "Dangerous function pattern found: {$patternName} ('{$match[0]}')",
                            'pattern' => $patternName
                        ];
                    }
                }
            }
        }
    }
    
    /**
     * Check for forbidden file types
     */
    private function checkForbiddenFileTypes($scanPath, &$result) 
    {
        $forbiddenExtensions = $this->validationRules['file_types']['forbidden'];
        $files = $this->getFilesRecursively($scanPath, $forbiddenExtensions);
        
        foreach ($files as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $relativePath = str_replace($scanPath . DIRECTORY_SEPARATOR, '', $file);
            
            $result['issues_found'][] = [
                'type' => 'forbidden_file_type',
                'severity' => 'high',
                'location' => $relativePath,
                'description' => "Forbidden file type found: .{$ext}"
            ];
        }
    }
    
    /**
     * Check skill.json for security issues
     */
    private function checkSkillJsonSecurity($skillData, &$result) 
    {
        // Check for dangerous properties in skill.json
        if (isset($skillData['implementation']) && is_array($skillData['implementation'])) {
            foreach ($skillData['implementation'] as $impl) {
                if (isset($impl['execute_on_load']) && $impl['execute_on_load'] === true) {
                    $result['issues_found'][] = [
                        'type' => 'auto_execute_danger',
                        'severity' => 'high',
                        'location' => 'skill.json',
                        'description' => 'Skill has execute_on_load property set to true, which could be dangerous'
                    ];
                }
                
                if (isset($impl['file_path']) && strpos($impl['file_path'], '..') !== false) {
                    $result['issues_found'][] = [
                        'type' => 'path_traversal',
                        'severity' => 'critical',
                        'location' => 'skill.json',
                        'description' => 'Potential path traversal vulnerability in implementation file_path: ' . $impl['file_path']
                    ];
                }
            }
        }
        
        // Check for dangerous permissions
        if (isset($skillData['permissions'])) {
            $allowedPermissions = [
                'network', 'filesystem_read', 'camera', 'microphone', 'location', 
                'notifications', 'clipboard-read', 'clipboard-write'
            ];
            
            $permissions = is_array($skillData['permissions']) ? $skillData['permissions'] : [$skillData['permissions']];
            foreach ($permissions as $permission) {
                if (!in_array($permission, $allowedPermissions)) {
                    $result['issues_found'][] = [
                        'type' => 'unusual_permission',
                        'severity' => 'medium',
                        'location' => 'skill.json',
                        'description' => "Skill requests unusual permission: {$permission}"
                    ];
                }
            }
        }
    }
    
    /**
     * Determine security status based on issues found
     */
    private function determineSecurityStatus(&$result) 
    {
        $hasCriticalIssues = false;
        $hasHighIssues = false;
        
        foreach ($result['issues_found'] as $issue) {
            if ($issue['severity'] === 'critical') {
                $hasCriticalIssues = true;
            } elseif ($issue['severity'] === 'high') {
                $hasHighIssues = true;
            }
        }
        
        if ($hasCriticalIssues) {
            $result['security_status'] = 'rejected';
            $result['scan_summary'] = 'Critical security issues found';
        } elseif ($hasHighIssues) {
            $result['security_status'] = 'flagged';
            $result['scan_summary'] = 'High severity issues found';
        } else {
            $result['security_status'] = 'verified';
            $result['scan_summary'] = 'No critical or high severity issues found';
        }
    }
    
    /**
     * Record security scan result
     */
    private function recordSecurityScan($scanResult) 
    {
        $scansData = json_decode(file_get_contents($this->securityScansFile), true);
        
        // Remove any existing scan results for this skill
        $scansData['security_scans'] = array_filter(
            $scansData['security_scans'], 
            function($scan) use ($scanResult) {
                return $scan['skill_id'] !== $scanResult['skill_id'];
            }
        );
        
        // Add new scan result
        $scansData['security_scans'][] = $scanResult;
        $scansData['metadata']['last_updated'] = date('c');
        $scansData['metadata']['total_count'] = count($scansData['security_scans']);
        
        // Save the updated scans
        file_put_contents($this->securityScansFile, json_encode($scansData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Get severity level for a specific pattern
     */
    private function getSeverityForPattern($patternName) 
    {
        $criticalPatterns = [
            'eval', 'exec', 'system', 'passthru', 'shell_exec', 'proc_open', 
            'pcntl_exec', 'assert', 'create_function', 'unserialize', 
            'file_get_contents_phar', 'include_dynamic', 'command_injection'
        ];
        
        $highPatterns = [
            'file_operations'
        ];
        
        if (in_array($patternName, $criticalPatterns)) {
            return 'critical';
        } elseif (in_array($patternName, $highPatterns)) {
            return 'high';
        }
        
        return 'medium';
    }
    
    /**
     * Get all files with specified extensions recursively from a directory
     */
    private function getFilesRecursively($dir, $extensions) 
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $ext = strtolower($file->getExtension());
                if (in_array($ext, $extensions)) {
                    $files[] = $file->getPathname();
                }
            }
        }
        
        return $files;
    }
    
    /**
     * Extract a ZIP archive to a temporary directory
     */
    private function extractZip($zipPath) 
    {
        $tempDir = sys_get_temp_dir() . '/skill_validation_' . uniqid();
        
        if (!mkdir($tempDir, 0755, true)) {
            return false;
        }
        
        $zip = new ZipArchive();
        if ($zip->open($zipPath) === true) {
            if ($zip->extractTo($tempDir)) {
                $zip->close();
                return $tempDir;
            }
            $zip->close();
        }
        
        // Clean up on failure
        $this->removeDirectory($tempDir);
        return false;
    }
    
    /**
     * Remove directory recursively
     */
    private function removeDirectory($dir) 
    {
        if (!is_dir($dir)) {
            return false;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        
        foreach ($files as $file) {
            $path = $dir . DIRECTORY_SEPARATOR . $file;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        
        return rmdir($dir);
    }
}

// Example usage:
/*
$validator = new SkillValidationService();
$result = $validator->validateSkillSecurity('/path/to/skill/package.zip', 'skill_123');
print_r($result);
*/
?>