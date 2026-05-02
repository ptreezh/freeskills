<?php
// FreeAgentSkills.com - AgentSkills Validator
// Validates skill packages against agentskills.io specification

class AgentSkillsValidator {
    private $agentskillsRequiredFields = [
        'name', 'version', 'description', 'entrypoint'
    ];

    /**
     * Validate a skill package against agentskills.io specification
     */
    public function validateSkillPackage($packagePath) {
        // Validate against agentskills.io specification (required)
        $result = $this->validateAgentskillsPackage($packagePath);

        // If agentskills.io validation passes, perform additional quality checks
        if ($result['valid']) {
            $qualityMetrics = $this->performQualityChecks($packagePath);
            $result['quality_metrics'] = $qualityMetrics;
        }

        return $result;
    }

    /**
     * Validate an agentskills.io-compliant skill package
     */
    public function validateAgentskillsPackage($packagePath) {
        $errors = [];
        $warnings = [];

        // Check for required files
        $requiredFiles = ['skill.json'];
        foreach ($requiredFiles as $requiredFile) {
            $filePath = $packagePath . '/' . $requiredFile;
            if (!file_exists($filePath)) {
                $errors[] = "Required file '$requiredFile' not found";
            }
        }

        // Validate skill.json structure
        $skillJsonPath = $packagePath . '/skill.json';
        if (file_exists($skillJsonPath)) {
            $skillJsonContent = file_get_contents($skillJsonPath);
            $skillData = json_decode($skillJsonContent, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $errors[] = "skill.json is not valid JSON: " . json_last_error_msg();
            } else {
                $requiredFields = $this->agentskillsRequiredFields;
                foreach ($requiredFields as $field) {
                    if (empty($skillData[$field])) {
                        $errors[] = "Required field '$field' is missing in skill.json";
                    }
                }

                // Validate version format
                if (!empty($skillData['version']) && !preg_match('/^\d+\.\d+\.\d+$/', $skillData['version'])) {
                    $warnings[] = "Version format should follow semantic versioning (x.y.z)";
                }

                // Validate entrypoint exists
                if (!empty($skillData['entrypoint'])) {
                    $entrypointPath = $packagePath . '/' . $skillData['entrypoint'];
                    if (!file_exists($entrypointPath)) {
                        $errors[] = "Entrypoint file '{$skillData['entrypoint']}' specified in skill.json does not exist";
                    }
                }

                // Validate parameters structure if present
                if (isset($skillData['parameters']) && !is_array($skillData['parameters'])) {
                    $errors[] = "Parameters field in skill.json must be an object/array";
                }

                // Validate returns structure if present
                if (isset($skillData['returns']) && !is_array($skillData['returns']) && !is_object($skillData['returns'])) {
                    $errors[] = "Returns field in skill.json must be an object";
                }
            }
        } else {
            $errors[] = "skill.json file is required for agentskills.io-compliant skills";
        }

        // Check for implementation file
        $hasImplementation = false;
        if (!empty($skillData['entrypoint'])) {
            $entrypointPath = $packagePath . '/' . $skillData['entrypoint'];
            if (file_exists($entrypointPath)) {
                $hasImplementation = true;
            }
        } else {
            // Check for common implementation files
            $possibleFiles = ['main.py', 'main.js', 'main.php', 'main.ts', 'main.go'];
            foreach ($possibleFiles as $file) {
                if (file_exists($packagePath . '/' . $file)) {
                    $hasImplementation = true;
                    break;
                }
            }
        }

        if (!$hasImplementation) {
            $errors[] = "Required implementation file (main.py, main.js, main.php, main.ts, or main.go) not found";
        }

        // Check for README.md
        if (!file_exists($packagePath . '/README.md')) {
            $warnings[] = "README.md file is recommended for documentation";
        }

        // Check for dependencies file based on language
        $hasDependencies = false;
        $possibleDependencyFiles = [
            'requirements.txt',  // Python
            'package.json',      // JavaScript/Node.js
            'composer.json',     // PHP
            'go.mod',            // Go
            'Cargo.toml',        // Rust
            'Gemfile',           // Ruby
            'pom.xml',           // Java (Maven)
            'build.gradle',      // Java (Gradle)
        ];

        foreach ($possibleDependencyFiles as $depFile) {
            if (file_exists($packagePath . '/' . $depFile)) {
                $hasDependencies = true;
                break;
            }
        }

        if (!$hasDependencies) {
            $warnings[] = "No dependency file found (requirements.txt, package.json, etc.)";
        }

        // Validate file names and paths
        $allFiles = $this->getAllFiles($packagePath);
        foreach ($allFiles as $file) {
            $filename = basename($file);

            // Check for potentially problematic filenames
            if (preg_match('/^\.|\.$|^\s+|\s+$/', $filename)) {
                $warnings[] = "File has potentially problematic name: $filename";
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'metadata' => $this->extractAgentskillsMetadata($packagePath),
            'details' => [
                'has_required_files' => $this->checkAgentskillsRequiredFiles($packagePath),
                'has_valid_json' => $this->checkValidAgentskillsJson($packagePath),
                'has_documentation' => file_exists($packagePath . '/README.md'),
                'has_dependencies' => $hasDependencies,
                'compliance_type' => 'agentskills_io'
            ]
        ];
    }

    /**
     * Extract agentskills.io metadata from skill.json
     */
    private function extractAgentskillsMetadata($packagePath) {
        $skillJsonPath = $packagePath . '/skill.json';
        if (!file_exists($skillJsonPath)) {
            return [];
        }

        $skillJsonContent = file_get_contents($skillJsonPath);
        $skillData = json_decode($skillJsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [];
        }

        return [
            'name' => $skillData['name'] ?? 'Unknown Skill',
            'version' => $skillData['version'] ?? '1.0.0',
            'description' => $skillData['description'] ?? 'No description provided',
            'author' => $skillData['author'] ?? 'Unknown Author',
            'entrypoint' => $skillData['entrypoint'] ?? 'main.py',
            'categories' => $skillData['categories'] ?? ['General'],
            'tags' => $skillData['tags'] ?? [],
            'language' => $this->detectLanguage($packagePath, $skillData),
            'validation_status' => 'agentskills_io_compliant'
        ];
    }

    /**
     * Detect the primary programming language of the skill
     */
    private function detectLanguage($packagePath, $skillData) {
        // If language is specified in skill data, use that
        if (!empty($skillData['language'])) {
            return $skillData['language'];
        }

        // Otherwise, detect based on file extensions
        $allFiles = $this->getAllFiles($packagePath);
        $extensions = [];

        foreach ($allFiles as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!empty($ext)) {
                $extensions[$ext] = ($extensions[$ext] ?? 0) + 1;
            }
        }

        if (empty($extensions)) {
            return 'Unknown';
        }

        // Sort by count and get the most common extension
        arsort($extensions);
        $primaryExt = key($extensions);

        // Map file extensions to language names
        $extToLang = [
            'py' => 'Python',
            'js' => 'JavaScript',
            'ts' => 'TypeScript',
            'php' => 'PHP',
            'go' => 'Go',
            'rs' => 'Rust',
            'java' => 'Java',
            'cpp' => 'C++',
            'c' => 'C',
            'rb' => 'Ruby',
            'swift' => 'Swift',
            'kt' => 'Kotlin',
            'scala' => 'Scala',
            'cs' => 'C#',
            'html' => 'HTML',
            'css' => 'CSS',
        ];

        return $extToLang[$primaryExt] ?? 'Unknown';
    }

    /**
     * Check if agentskills.io required files exist
     */
    private function checkAgentskillsRequiredFiles($packagePath) {
        return [
            'skill.json' => file_exists($packagePath . '/skill.json')
        ];
    }

    /**
     * Check if skill.json is valid
     */
    private function checkValidAgentskillsJson($packagePath) {
        $skillJsonPath = $packagePath . '/skill.json';
        if (!file_exists($skillJsonPath)) {
            return false;
        }

        $content = file_get_contents($skillJsonPath);
        $data = json_decode($content, true);

        return json_last_error() === JSON_ERROR_NONE;
    }

    /**
     * Perform quality and security checks on a skill package
     */
    private function performQualityChecks($packagePath) {
        $qualityMetrics = [
            'documentation_score' => 0,
            'code_quality_score' => 0,
            'security_score' => 0,
            'overall_quality_score' => 0,
            'quality_issues' => [],
            'security_issues' => [],
            'recommendations' => []
        ];

        // Documentation quality check
        $readmePath = $packagePath . '/README.md';
        if (file_exists($readmePath)) {
            $readmeContent = file_get_contents($readmePath);
            $readmeLength = strlen($readmeContent);

            if ($readmeLength > 100) {
                $qualityMetrics['documentation_score'] += 10;
            }
            if ($readmeLength > 500) {
                $qualityMetrics['documentation_score'] += 10;
            }
            if (strpos($readmeContent, 'Usage') !== false || strpos($readmeContent, 'Example') !== false) {
                $qualityMetrics['documentation_score'] += 10;
            }
        } else {
            $qualityMetrics['quality_issues'][] = "README.md file is missing";
            $qualityMetrics['recommendations'][] = "Add a comprehensive README.md file with usage examples";
        }

        // Check for usage examples in the code
        $allFiles = $this->getAllFiles($packagePath);
        foreach ($allFiles as $file) {
            $content = file_get_contents($file);
            if (preg_match('/example|usage|demo/i', $content)) {
                $qualityMetrics['documentation_score'] += 5;
                break;
            }
        }

        // Code quality checks
        foreach ($allFiles as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, ['py', 'js', 'php', 'ts', 'go'])) {
                $content = file_get_contents($file);

                // Check for comments in the code
                if (preg_match_all('/(\/\/|#|\/\*|\*)/', $content) > 5) {
                    $qualityMetrics['code_quality_score'] += 5;
                }

                // Check for error handling patterns
                if (preg_match('/(try|except|catch|error|exception)/i', $content)) {
                    $qualityMetrics['code_quality_score'] += 10;
                }
            }
        }

        // Security checks
        $securityScanner = new SecurityScanner();
        $securityResult = $securityScanner->scanSkillPackage($packagePath);

        $qualityMetrics['security_score'] = $securityResult['score'];
        $qualityMetrics['security_issues'] = $securityResult['issues'];

        if ($securityResult['secure']) {
            $qualityMetrics['security_score'] += 20; // Bonus for passing security scan
        }

        // Overall quality calculation
        $qualityMetrics['overall_quality_score'] = min(100,
            $qualityMetrics['documentation_score'] +
            $qualityMetrics['code_quality_score'] +
            $qualityMetrics['security_score']
        );

        // Add recommendations based on issues found
        if ($qualityMetrics['security_score'] < 80) {
            $qualityMetrics['recommendations'][] = "Improve security by removing dangerous functions and validating inputs";
        }

        if ($qualityMetrics['documentation_score'] < 20) {
            $qualityMetrics['recommendations'][] = "Improve documentation with more detailed README and usage examples";
        }

        return $qualityMetrics;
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
}