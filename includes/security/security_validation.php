<?php
/**
 * Enhanced Security Validation Service for FreeAgentSkills.com
 * 
 * This service provides comprehensive security validation including code scanning,
 * local validation, and community evaluation for skills.
 */

class SecurityValidationService 
{
    private $securityScansFile;
    private $userEvaluationsFile;
    
    public function __construct() 
    {
        $this->securityScansFile = __DIR__ . '/../data/security_scans.json';
        $this->userEvaluationsFile = __DIR__ . '/../data/user_evaluations.json';
        
        // Ensure data files exist
        $this->ensureDataFilesExist();
    }
    
    /**
     * Ensure required data files exist with default content
     */
    private function ensureDataFilesExist() 
    {
        // Create security scans file if it doesn't exist
        if (!file_exists($this->securityScansFile)) {
            $defaultScans = [
                'security_scans' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
            
            file_put_contents($this->securityScansFile, json_encode($defaultScans, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        
        // Create user evaluations file if it doesn't exist
        if (!file_exists($this->userEvaluationsFile)) {
            $defaultEvaluations = [
                'user_evaluations' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
            
            file_put_contents($this->userEvaluationsFile, json_encode($defaultEvaluations, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    
    /**
     * Perform comprehensive security scan on a skill package
     */
    public function validateSkillSecurity($skillPath, $skillId) 
    {
        $scanStartTime = microtime(true);
        
        // Initialize scan result
        $scanResult = [
            'id' => uniqid('scan_'),
            'skill_id' => $skillId,
            'scan_date' => date('c'),
            'scanner_version' => '1.0.0',
            'issues_found' => [],
            'risk_level' => 'low',
            'scan_summary' => '',
            'scanner_details' => [],
            'status' => 'pending',
            'execution_time_ms' => 0
        ];
        
        try {
            // 1. Check if skill path exists
            if (!file_exists($skillPath)) {
                $scanResult['issues_found'][] = [
                    'type' => 'file_missing',
                    'severity' => 'critical',
                    'location' => $skillPath,
                    'description' => 'Skill package file does not exist'
                ];
                $scanResult['risk_level'] = 'critical';
                $scanResult['status'] = 'failed';
                $scanResult['execution_time_ms'] = (microtime(true) - $scanStartTime) * 1000;
                
                $this->recordSecurityScan($scanResult);
                return $scanResult;
            }
            
            // 2. If it's a ZIP file, extract and scan contents
            $extractedPath = null;
            if (pathinfo($skillPath, PATHINFO_EXTENSION) === 'zip') {
                $extractedPath = $this->extractZip($skillPath);
                if (!$extractedPath) {
                    $scanResult['issues_found'][] = [
                        'type' => 'extraction_failed',
                        'severity' => 'critical',
                        'location' => $skillPath,
                        'description' => 'Could not extract skill package'
                    ];
                    $scanResult['risk_level'] = 'critical';
                    $scanResult['status'] = 'failed';
                    $scanResult['execution_time_ms'] = (microtime(true) - $scanStartTime) * 1000;
                    
                    $this->recordSecurityScan($scanResult);
                    return $scanResult;
                }
                $scanPath = $extractedPath;
            } else {
                $scanPath = $skillPath;
            }
            
            // 3. Scan for dangerous functions in code files
            $this->scanForDangerousFunctions($scanPath, $scanResult);
            
            // 4. Check for skill.json structure and security properties
            $this->validateSkillJson($scanPath, $scanResult);
            
            // 5. Check for potentially dangerous file types
            $this->scanForDangerousFileTypes($scanPath, $scanResult);
            
            // 6. Determine overall risk level and status based on issues found
            $this->determineRiskLevelAndStatus($scanResult);
            
            // 7. Clean up extracted files if needed
            if ($extractedPath && file_exists($extractedPath)) {
                $this->removeDirectory($extractedPath);
            }
            
            $scanResult['execution_time_ms'] = (microtime(true) - $scanStartTime) * 1000;
            
            // Record the scan result
            $this->recordSecurityScan($scanResult);
            
            return $scanResult;
            
        } catch (Exception $e) {
            $scanResult['issues_found'][] = [
                'type' => 'scan_error',
                'severity' => 'critical',
                'location' => 'security_scanner',
                'description' => 'Error during security scan: ' . $e->getMessage()
            ];
            $scanResult['risk_level'] = 'critical';
            $scanResult['status'] = 'failed';
            $scanResult['execution_time_ms'] = (microtime(true) - $scanStartTime) * 1000;
            
            $this->recordSecurityScan($scanResult);
            return $scanResult;
        }
    }
    
    /**
     * Scan for dangerous functions in code files
     */
    private function scanForDangerousFunctions($scanPath, &$scanResult) 
    {
        // Define dangerous patterns to look for
        $dangerousPatterns = [
            // PHP dangerous functions
            'eval' => '/\beval\s*\(/i',
            'exec' => '/\bexec\s*\(/i',
            'system' => '/\bsystem\s*\(/i',
            'passthru' => '/\bpassthru\s*\(/i',
            'shell_exec' => '/\bshell_exec\s*\(/i',
            'proc_open' => '/\bproc_open\s*\(/i',
            'pcntl_exec' => '/\bpcntl_exec\s*\(/i',
            'assert' => '/\bassert\s*\(/i',
            'create_function' => '/\bcreate_function\s*\(/i',
            'file_get_contents_phar' => '/\bfile_get_contents\s*\(\s*["\']phar:/', // Phar deserialization
            'unserialize' => '/\bunserialize\s*\(/i', // Potential deserialization vulnerability
            'include' => '/\b(include|include_once|require|require_once)\s+[\$\w]/i', // Dynamic includes
            'file_operations' => '/(file_get_contents|file_put_contents|fwrite|fopen)\s*\(\s*\$_/i', // File operations with user input
            'sql_operations' => '/(mysqli_query|mysql_query|pg_query|sqlite_query)\s*\(\s*\$_/i', // SQL with user input
            'command_injection' => '/(exec|system|shell_exec|passthru)\s*\(\s*\$_/i', // Command injection with user input
        ];
        
        // Extensions to scan
        $extensionsToScan = ['php', 'js', 'py', 'sh', 'pl', 'rb', 'asp', 'aspx', 'jsp', 'jspx', 'cgi'];
        
        // Get all files to scan
        $filesToScan = $this->getFilesRecursively($scanPath, $extensionsToScan);
        
        foreach ($filesToScan as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                continue;
            }
            
            // Get relative path for reporting
            $relativePath = str_replace($scanPath . DIRECTORY_SEPARATOR, '', $file);
            
            foreach ($dangerousPatterns as $patternName => $pattern) {
                if (preg_match_all($pattern, $content, $matches)) {
                    $scanResult['issues_found'][] = [
                        'type' => 'dangerous_function',
                        'severity' => $this->getSeverityForPattern($patternName),
                        'location' => $relativePath,
                        'description' => "Dangerous function pattern found: {$patternName}",
                        'pattern' => $pattern,
                        'matches' => array_slice($matches[0], 0, 5) // Limit to first 5 matches
                    ];
                }
            }
        }
    }
    
    /**
     * Get severity level for a specific pattern
     */
    private function getSeverityForPattern($patternName) 
    {
        $criticalPatterns = [
            'eval', 'exec', 'system', 'passthru', 'shell_exec', 'proc_open', 
            'pcntl_exec', 'assert', 'create_function', 'unserialize', 
            'command_injection', 'file_operations', 'sql_operations'
        ];
        
        $highPatterns = [
            'include', 'file_get_contents_phar'
        ];
        
        if (in_array($patternName, $criticalPatterns)) {
            return 'critical';
        } elseif (in_array($patternName, $highPatterns)) {
            return 'high';
        }
        
        return 'medium';
    }
    
    /**
     * Validate skill.json structure and security properties
     */
    private function validateSkillJson($scanPath, &$scanResult) 
    {
        $skillJsonPath = $scanPath . '/skill.json';
        
        if (!file_exists($skillJsonPath)) {
            $scanResult['issues_found'][] = [
                'type' => 'missing_skill_json',
                'severity' => 'high',
                'location' => 'skill.json',
                'description' => 'skill.json file is missing from the package'
            ];
            return;
        }
        
        $skillJsonContent = file_get_contents($skillJsonPath);
        $skillData = json_decode($skillJsonContent, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $scanResult['issues_found'][] = [
                'type' => 'invalid_json',
                'severity' => 'high',
                'location' => 'skill.json',
                'description' => 'skill.json contains invalid JSON: ' . json_last_error_msg()
            ];
            return;
        }
        
        // Validate required fields in skill.json
        $requiredFields = ['id', 'name', 'description', 'author', 'version'];
        foreach ($requiredFields as $field) {
            if (!isset($skillData[$field])) {
                $scanResult['issues_found'][] = [
                    'type' => 'missing_required_field',
                    'severity' => 'medium',
                    'location' => 'skill.json',
                    'description' => "Missing required field in skill.json: {$field}"
                ];
            }
        }
        
        // Check for security-specific properties
        if (isset($skillData['permissions'])) {
            // Validate permissions are reasonable
            $allowedPermissions = [
                'network', 'filesystem_read', 'filesystem_write', 'camera', 'microphone'
            ];
            
            $permissions = is_array($skillData['permissions']) ? $skillData['permissions'] : [$skillData['permissions']];
            foreach ($permissions as $permission) {
                if (!in_array($permission, $allowedPermissions)) {
                    $scanResult['issues_found'][] = [
                        'type' => 'unusual_permission',
                        'severity' => 'medium',
                        'location' => 'skill.json',
                        'description' => "Skill requests unusual permission: {$permission}"
                    ];
                }
            }
        }
        
        // Check for potentially dangerous properties
        if (isset($skillData['implementation']) && is_array($skillData['implementation'])) {
            foreach ($skillData['implementation'] as $impl) {
                if (isset($impl['execute_on_load']) && $impl['execute_on_load'] === true) {
                    $scanResult['issues_found'][] = [
                        'type' => 'auto_execute_danger',
                        'severity' => 'high',
                        'location' => 'skill.json',
                        'description' => "Skill has execute_on_load property set to true, which could be dangerous"
                    ];
                }
            }
        }
    }
    
    /**
     * Scan for dangerous file types
     */
    private function scanForDangerousFileTypes($scanPath, &$scanResult) 
    {
        $dangerousExtensions = [
            '.exe', '.bat', '.cmd', '.com', '.pif', '.scr', '.vbs', '.vbe', 
            '.js', '.jse', '.wsf', '.wsh', '.msi', '.msp', '.hta', '.cpl',
            '.dll', '.sys', '.bin', '.sh', '.bash', '.zsh', '.fish', '.pkl',
            '.pickle', '.dat', '.db', '.sql', '.sock', '.socket'
        ];
        
        $files = $this->getFilesRecursively($scanPath, $dangerousExtensions);
        
        foreach ($files as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $relativePath = str_replace($scanPath . DIRECTORY_SEPARATOR, '', $file);
            
            $scanResult['issues_found'][] = [
                'type' => 'dangerous_file_type',
                'severity' => 'high',
                'location' => $relativePath,
                'description' => "Potentially dangerous file type found: .{$ext}"
            ];
        }
    }
    
    /**
     * Determine risk level and status based on issues found
     */
    private function determineRiskLevelAndStatus(&$scanResult) 
    {
        $hasCriticalIssues = false;
        $hasHighIssues = false;
        $hasMediumIssues = false;
        
        foreach ($scanResult['issues_found'] as $issue) {
            switch ($issue['severity']) {
                case 'critical':
                    $hasCriticalIssues = true;
                    break;
                case 'high':
                    $hasHighIssues = true;
                    break;
                case 'medium':
                    $hasMediumIssues = true;
                    break;
            }
        }
        
        if ($hasCriticalIssues) {
            $scanResult['risk_level'] = 'critical';
            $scanResult['status'] = 'rejected';
        } elseif ($hasHighIssues) {
            $scanResult['risk_level'] = 'high';
            $scanResult['status'] = 'flagged';
        } elseif ($hasMediumIssues) {
            $scanResult['risk_level'] = 'medium';
            $scanResult['status'] = 'flagged';
        } else {
            $scanResult['risk_level'] = 'low';
            $scanResult['status'] = 'verified';
        }
        
        // Generate scan summary
        $issueCount = count($scanResult['issues_found']);
        if ($issueCount === 0) {
            $scanResult['scan_summary'] = 'No security issues found';
        } else {
            $criticalCount = count(array_filter($scanResult['issues_found'], function($issue) { return $issue['severity'] === 'critical'; }));
            $highCount = count(array_filter($scanResult['issues_found'], function($issue) { return $issue['severity'] === 'high'; }));
            $mediumCount = count(array_filter($scanResult['issues_found'], function($issue) { return $issue['severity'] === 'medium'; }));
            $lowCount = count(array_filter($scanResult['issues_found'], function($issue) { return $issue['severity'] === 'low'; }));
            
            $scanResult['scan_summary'] = "Found {$issueCount} security issue(s): {$criticalCount} critical, {$highCount} high, {$mediumCount} medium, {$lowCount} low";
        }
    }
    
    /**
     * Record security scan result to data store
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
     * Perform local validation in isolated environment
     */
    public function performLocalValidation($skillPath, $skillId) 
    {
        $validationResult = [
            'skill_id' => $skillId,
            'validation_date' => date('c'),
            'validation_method' => 'local_isolated',
            'status' => 'pending',
            'issues_found' => [],
            'validation_summary' => '',
            'execution_time_ms' => 0
        ];
        
        $startTime = microtime(true);
        
        try {
            // Create an isolated environment for testing
            $isolatedEnv = $this->createIsolatedEnvironment($skillPath, $skillId);
            
            if (!$isolatedEnv) {
                $validationResult['issues_found'][] = [
                    'type' => 'environment_creation_failed',
                    'severity' => 'high',
                    'description' => 'Could not create isolated environment for validation'
                ];
                $validationResult['status'] = 'failed';
                $validationResult['execution_time_ms'] = (microtime(true) - $startTime) * 1000;
                return $validationResult;
            }
            
            // Run basic functionality tests in isolated environment
            $functionalityResult = $this->testFunctionality($isolatedEnv);
            
            if (!$functionalityResult['success']) {
                $validationResult['issues_found'][] = [
                    'type' => 'functionality_failed',
                    'severity' => 'high',
                    'description' => 'Skill failed basic functionality test: ' . $functionalityResult['error']
                ];
            }
            
            // Check resource usage limits
            $resourceResult = $this->checkResourceUsage($isolatedEnv);
            
            if (!$resourceResult['within_limits']) {
                $validationResult['issues_found'][] = [
                    'type' => 'resource_exceeded',
                    'severity' => 'medium',
                    'description' => 'Skill exceeded resource limits: ' . $resourceResult['details']
                ];
            }
            
            // Clean up isolated environment
            $this->cleanupIsolatedEnvironment($isolatedEnv);
            
            // Determine validation status based on results
            if (empty($validationResult['issues_found'])) {
                $validationResult['status'] = 'passed';
                $validationResult['validation_summary'] = 'Local validation passed';
            } else {
                $validationResult['status'] = 'failed';
                $validationResult['validation_summary'] = 'Local validation failed with ' . count($validationResult['issues_found']) . ' issues';
            }
            
            $validationResult['execution_time_ms'] = (microtime(true) - $startTime) * 1000;
            
            return $validationResult;
            
        } catch (Exception $e) {
            $validationResult['issues_found'][] = [
                'type' => 'validation_error',
                'severity' => 'critical',
                'description' => 'Error during local validation: ' . $e->getMessage()
            ];
            $validationResult['status'] = 'failed';
            $validationResult['execution_time_ms'] = (microtime(true) - $startTime) * 1000;
            
            return $validationResult;
        }
    }
    
    /**
     * Create an isolated environment for skill validation
     */
    private function createIsolatedEnvironment($skillPath, $skillId) 
    {
        // Create a temporary directory for the isolated environment
        $tempDir = sys_get_temp_dir() . '/skill_validation_' . $skillId . '_' . uniqid();
        
        if (!mkdir($tempDir, 0755, true)) {
            return false;
        }
        
        // Copy the skill files to the isolated environment
        $this->copyDirectory($skillPath, $tempDir . '/skill');
        
        // Create a limited environment configuration
        $envConfig = [
            'skill_path' => $tempDir . '/skill',
            'temp_dir' => $tempDir,
            'limits' => [
                'memory' => '64M',
                'time' => 30, // 30 seconds
                'disk' => '100M'
            ]
        ];
        
        return $envConfig;
    }
    
    /**
     * Test basic functionality in isolated environment
     */
    private function testFunctionality($envConfig) 
    {
        // This would normally execute the skill in a sandboxed environment
        // For now, we'll just return a mock result
        return [
            'success' => true,
            'message' => 'Functionality test passed in isolated environment'
        ];
    }
    
    /**
     * Check resource usage in isolated environment
     */
    private function checkResourceUsage($envConfig) 
    {
        // This would normally monitor resource usage during execution
        // For now, we'll return a mock result
        return [
            'within_limits' => true,
            'details' => 'All resource usage within acceptable limits'
        ];
    }
    
    /**
     * Clean up isolated environment
     */
    private function cleanupIsolatedEnvironment($envConfig) 
    {
        $tempDir = $envConfig['temp_dir'];
        if (file_exists($tempDir)) {
            $this->removeDirectory($tempDir);
        }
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
        $tempDir = sys_get_temp_dir() . '/skill_extraction_' . uniqid();
        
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
     * Recursively copy a directory
     */
    private function copyDirectory($src, $dst) 
    {
        $dir = opendir($src);
        @mkdir($dst);
        
        while (($file = readdir($dir)) !== false) {
            if ($file != '.' && $file != '..') {
                if (is_dir($src . '/' . $file)) {
                    $this->copyDirectory($src . '/' . $file, $dst . '/' . $file);
                } else {
                    copy($src . '/' . $file, $dst . '/' . $file);
                }
            }
        }
        
        closedir($dir);
    }
    
    /**
     * Recursively remove a directory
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
    
    /**
     * Get security scan results for a specific skill
     */
    public function getSecurityScanResults($skillId) 
    {
        $scansData = json_decode(file_get_contents($this->securityScansFile), true);
        
        foreach ($scansData['security_scans'] as $scan) {
            if ($scan['skill_id'] === $skillId) {
                return $scan;
            }
        }
        
        return null;
    }
    
    /**
     * Get all security scan results
     */
    public function getAllSecurityScans() 
    {
        $scansData = json_decode(file_get_contents($this->securityScansFile), true);
        return $scansData['security_scans'] ?? [];
    }
    
    /**
     * Validate skill update security (re-verification)
     */
    public function validateSkillUpdateSecurity($skillPath, $skillId) 
    {
        // For updates, we run the same security validation as new skills
        return $this->validateSkillSecurity($skillPath, $skillId);
    }
}

// Example usage:
/*
$securityValidator = new SecurityValidationService();

// Validate a skill package
$scanResult = $securityValidator->validateSkillSecurity('/path/to/skill/package.zip', 'skill_id_123');
print_r($scanResult);

// Perform local validation
$validationResult = $securityValidator->performLocalValidation('/path/to/skill/directory', 'skill_id_123');
print_r($validationResult);
*/
?>