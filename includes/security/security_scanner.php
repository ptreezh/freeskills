<?php
// FreeAgentSkills.com - Security Scanner
// Scans skill packages for potential security issues

class SecurityScanner {
    private $dangerousPatterns;
    private $dangerousFunctions;
    private $dangerousFileExtensions;

    public function __construct() {
        // Define dangerous patterns to look for in code
        $this->dangerousPatterns = [
            // Command execution functions
            '/\b(exec|shell_exec|system|passthru|popen|proc_open)\s*\(/i',
            // Code evaluation functions
            '/\b(eval|assert|create_function)\s*\(/i',
            // File inclusion functions with variables
            '/\b(include|include_once|require|require_once)\s*\(\s*\$[a-zA-Z_]/i',
            // File system operations with variables
            '/\b(file_get_contents|file_put_contents|unlink|fopen|fwrite|copy|rename|move_uploaded_file)\s*\(\s*\$[a-zA-Z_]/i',
            // Database operations with variables (potential SQL injection)
            '/\b(mysql_query|mysqli_query|pg_query)\s*\(\s*\$[a-zA-Z_]/i',
            // Potential path traversal
            '/\.\.\//',
            // Potential remote code inclusion
            '/(http|https|ftp):\/\/\$[a-zA-Z_]/i',
        ];

        // Define specific dangerous functions to flag
        $this->dangerousFunctions = [
            'exec', 'shell_exec', 'system', 'passthru', 'popen', 'proc_open',
            'eval', 'assert', 'create_function', 'unserialize',
            'file_get_contents', 'file_put_contents', 'unlink', 'fopen', 'fwrite',
            'copy', 'rename', 'move_uploaded_file', 'rmdir', 'mkdir',
            'mysql_query', 'mysqli_query', 'pg_query', 'sqlite_query',
            'curl_exec', 'curl_multi_exec', 'fsockopen', 'pfsockopen'
        ];

        // Define dangerous file extensions that shouldn't be in skill packages
        $this->dangerousFileExtensions = [
            '.exe', '.bat', '.cmd', '.com', '.pif', '.scr', '.vbs', '.vbe',
            '.js', '.jse', '.wsf', '.wsh', '.msi', '.msp', '.hta', '.cpl',
            '.dll', '.so', '.dylib', '.app', '.bin', '.sh', '.php'
        ];
    }

    /**
     * Scan a skill package directory for security issues
     */
    public function scanSkillPackage($packagePath) {
        $issues = [];
        $score = 100; // Start with perfect score, subtract for issues found

        // Scan all files in the package
        $files = $this->getAllFiles($packagePath);

        foreach ($files as $file) {
            $relativePath = str_replace($packagePath, '', $file);
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            
            // Check for dangerous file extensions
            if (in_array('.' . $extension, $this->dangerousFileExtensions)) {
                $issues[] = [
                    'type' => 'dangerous_file_type',
                    'file' => $relativePath,
                    'description' => "File with potentially dangerous extension: .$extension"
                ];
                $score -= 20; // Significant deduction for dangerous file types
            }

            // Skip binary files for content scanning
            if ($this->isBinaryFile($file)) {
                continue;
            }

            $content = file_get_contents($file);

            // Check for dangerous patterns in file content
            foreach ($this->dangerousPatterns as $pattern) {
                if (preg_match($pattern, $content, $matches)) {
                    $issues[] = [
                        'type' => 'dangerous_pattern',
                        'file' => $relativePath,
                        'pattern' => $pattern,
                        'description' => "Dangerous pattern found in file: " . $matches[0] ?? 'pattern'
                    ];
                    $score -= 15; // Deduct for each dangerous pattern found
                }
            }

            // Check for dangerous function calls
            foreach ($this->dangerousFunctions as $function) {
                // Look for function calls that might be unsafe
                $pattern = '/\b' . preg_quote($function, '/') . '\s*\(\s*\$[a-zA-Z_]/i';
                if (preg_match($pattern, $content)) {
                    $issues[] = [
                        'type' => 'unsafe_function_call',
                        'file' => $relativePath,
                        'function' => $function,
                        'description' => "Potentially unsafe function call: $function with variable parameter"
                    ];
                    $score -= 10;
                }
            }
        }

        // Additional checks for common security issues
        $issues = array_merge($issues, $this->performAdditionalSecurityChecks($packagePath));
        
        // Ensure score doesn't go below 0
        $score = max(0, $score);

        return [
            'secure' => empty($issues),
            'issues' => $issues,
            'score' => $score,
            'scan_date' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Get all files in a directory recursively
     */
    private function getAllFiles($dir) {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $files[] = $file->getPathname();
            }
        }
        
        return $files;
    }

    /**
     * Check if a file is binary
     */
    private function isBinaryFile($file) {
        $content = file_get_contents($file, false, null, 0, 512); // Read first 512 bytes
        return preg_match('~[^\x20-\x7E\t\r\n]~', $content) > 0;
    }

    /**
     * Perform additional security checks
     */
    private function performAdditionalSecurityChecks($packagePath) {
        $issues = [];

        // Check for skill.json existence and validity (basic check)
        $skillJsonPath = $packagePath . '/skill.json';
        if (!file_exists($skillJsonPath)) {
            $issues[] = [
                'type' => 'missing_skill_json',
                'file' => 'skill.json',
                'description' => "Required skill.json file is missing"
            ];
        } else {
            $skillJsonContent = file_get_contents($skillJsonPath);
            $skillData = json_decode($skillJsonContent, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $issues[] = [
                    'type' => 'invalid_skill_json',
                    'file' => 'skill.json',
                    'description' => "skill.json is not valid JSON: " . json_last_error_msg()
                ];
            }
        }

        // Check for excessive directory traversal in file paths
        $allFiles = $this->getAllFiles($packagePath);
        foreach ($allFiles as $file) {
            $relativePath = str_replace($packagePath, '', $file);
            if (substr_count($relativePath, '../') > 0) {
                $issues[] = [
                    'type' => 'path_traversal',
                    'file' => $relativePath,
                    'description' => "File path contains directory traversal: $relativePath"
                ];
            }
        }

        return $issues;
    }
}