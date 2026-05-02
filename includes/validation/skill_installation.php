<?php
/**
 * Skill Installation Service for FreeAgentSkills.com
 * 
 * This service handles simplified skill installation using marketplace.json format.
 */

require_once __DIR__ . '/skill_validation.php';

class SkillInstallationService 
{
    private $skillValidator;
    
    public function __construct() 
    {
        $this->skillValidator = new SkillValidationService();
    }

    /**
     * Validate marketplace.json file structure and content
     */
    public function validateMarketplaceJson($marketplaceJsonPath)
    {
        if (!file_exists($marketplaceJsonPath)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'FILE_NOT_FOUND',
                    'message' => "Marketplace JSON file not found: {$marketplaceJsonPath}"
                ]
            ];
        }

        $content = file_get_contents($marketplaceJsonPath);
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'INVALID_JSON',
                    'message' => "Invalid JSON in marketplace file: " . json_last_error_msg()
                ]
            ];
        }

        // Validate the structure of the marketplace.json
        if (!isset($data['skills']) || !is_array($data['skills'])) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'MISSING_SKILLS_ARRAY',
                    'message' => "Marketplace JSON must contain a 'skills' array"
                ]
            ];
        }

        // Validate each skill in the array
        foreach ($data['skills'] as $index => $skillDef) {
            // Validate required fields for each skill
            if (!isset($skillDef['id'])) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'MISSING_ID',
                        'message' => "Skill at index {$index} is missing required 'id' field"
                    ]
                ];
            }
            if (!isset($skillDef['name'])) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'MISSING_NAME',
                        'message' => "Skill at index {$index} is missing required 'name' field"
                    ]
                ];
            }
            if (!isset($skillDef['source'])) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'MISSING_SOURCE',
                        'message' => "Skill at index {$index} is missing required 'source' field"
                    ]
                ];
            }

            // Validate field types
            if (!is_string($skillDef['id'])) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_ID_TYPE',
                        'message' => "Skill at index {$index} has invalid 'id' type, must be string"
                    ]
                ];
            }
            if (!is_string($skillDef['name'])) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_NAME_TYPE',
                        'message' => "Skill at index {$index} has invalid 'name' type, must be string"
                    ]
                ];
            }
            if (!is_string($skillDef['source'])) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_SOURCE_TYPE',
                        'message' => "Skill at index {$index} has invalid 'source' type, must be string"
                    ]
                ];
            }

            // Validate URL format if source is a URL
            if (filter_var($skillDef['source'], FILTER_VALIDATE_URL) === false) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_SOURCE_URL',
                        'message' => "Skill at index {$index} has invalid source URL: {$skillDef['source']}"
                    ]
                ];
            }
        }

        return [
            'success' => true,
            'message' => 'Marketplace JSON is valid',
            'skill_count' => count($data['skills'])
        ];
    }

    /**
     * Parse marketplace.json file to extract skill definitions
     */
    public function parseMarketplaceJson($marketplaceJsonPath)
    {
        $validation = $this->validateMarketplaceJson($marketplaceJsonPath);

        if (!$validation['success']) {
            throw new Exception("Marketplace JSON validation failed: " . $validation['error']['message']);
        }

        $content = file_get_contents($marketplaceJsonPath);
        $data = json_decode($content, true);

        $parsedSkills = [];
        foreach ($data['skills'] as $index => $skillDef) {
            // Add default values if not provided
            $skillDef['version'] = $skillDef['version'] ?? '1.0.0';
            $skillDef['author'] = $skillDef['author'] ?? 'Unknown';
            $skillDef['description'] = $skillDef['description'] ?? 'No description provided';
            $skillDef['categories'] = $skillDef['categories'] ?? ['uncategorized'];
            $skillDef['tags'] = $skillDef['tags'] ?? [];
            $skillDef['dependencies'] = $skillDef['dependencies'] ?? [];

            $parsedSkills[] = $skillDef;
        }

        return $parsedSkills;
    }

    /**
     * Install skills from marketplace.json with a single command
     */
    public function installSkillsFromMarketplace($marketplaceJsonPath) 
    {
        try {
            $skillsToInstall = $this->parseMarketplaceJson($marketplaceJsonPath);
            $installationResults = [];
            
            foreach ($skillsToInstall as $skillDef) {
                $result = $this->installSingleSkill($skillDef);
                $installationResults[] = $result;
            }
            
            return [
                'success' => true,
                'message' => 'Skills installation completed',
                'results' => $installationResults,
                'total_processed' => count($skillsToInstall),
                'successful_installs' => count(array_filter($installationResults, function($result) {
                    return $result['success'];
                }))
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'INSTALLATION_ERROR',
                    'message' => $e->getMessage()
                ]
            ];
        }
    }

    /**
     * Install a single skill from its definition
     */
    private function installSingleSkill($skillDef) 
    {
        try {
            // Download the skill package
            $downloadResult = $this->downloadSkillPackage($skillDef['source'], $skillDef['id']);
            
            if (!$downloadResult['success']) {
                return [
                    'success' => false,
                    'skill_id' => $skillDef['id'],
                    'error' => $downloadResult['error']
                ];
            }
            
            $packagePath = $downloadResult['path'];
            
            // Validate the skill package
            $validationResult = $this->skillValidator->validateSkillSecurity($packagePath);
            
            if ($validationResult['security_status'] !== 'verified') {
                // Clean up the downloaded package
                if (file_exists($packagePath)) {
                    unlink($packagePath);
                }
                
                return [
                    'success' => false,
                    'skill_id' => $skillDef['id'],
                    'error' => [
                        'code' => 'SECURITY_VALIDATION_FAILED',
                        'message' => 'Skill failed security validation: ' . $validationResult['scan_summary']
                    ]
                ];
            }
            
            // Extract the skill package
            $extractPath = $this->extractSkillPackage($packagePath, $skillDef['id']);
            
            if (!$extractPath) {
                return [
                    'success' => false,
                    'skill_id' => $skillDef['id'],
                    'error' => [
                        'code' => 'EXTRACTION_FAILED',
                        'message' => 'Could not extract skill package'
                    ]
                ];
            }
            
            // Move the extracted skill to the appropriate location
            $installPath = $this->moveSkillToInstallationDirectory($extractPath, $skillDef['id']);
            
            if (!$installPath) {
                return [
                    'success' => false,
                    'skill_id' => $skillDef['id'],
                    'error' => [
                        'code' => 'INSTALLATION_FAILED',
                        'message' => 'Could not move skill to installation directory'
                    ]
                ];
            }
            
            // Add the skill to the skills registry
            $registryResult = $this->addToSkillsRegistry($skillDef, $installPath);
            
            if (!$registryResult['success']) {
                return [
                    'success' => false,
                    'skill_id' => $skillDef['id'],
                    'error' => $registryResult['error']
                ];
            }
            
            // Clean up temporary files
            $this->cleanupTempFiles($packagePath, $extractPath);
            
            return [
                'success' => true,
                'skill_id' => $skillDef['id'],
                'message' => 'Skill installed successfully',
                'install_path' => $installPath
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'skill_id' => $skillDef['id'],
                'error' => [
                    'code' => 'INSTALLATION_EXCEPTION',
                    'message' => $e->getMessage()
                ]
            ];
        }
    }

    /**
     * Download a skill package from a source URL
     */
    private function downloadSkillPackage($sourceUrl, $skillId) 
    {
        // Validate the source URL
        if (!filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'INVALID_SOURCE_URL',
                    'message' => "Invalid source URL: {$sourceUrl}"
                ]
            ];
        }
        
        // Create a temporary file to download the package
        $tempFile = tempnam(sys_get_temp_dir(), "skill_download_{$skillId}_");
        
        // Use cURL to download the file
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $sourceUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'DOWNLOAD_ERROR',
                    'message' => "cURL error: {$error}"
                ]
            ];
        }
        
        if ($httpCode !== 200) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'DOWNLOAD_FAILED',
                    'message' => "HTTP {$httpCode} when downloading: {$sourceUrl}"
                ]
            ];
        }
        
        // Write the downloaded data to the temporary file
        $bytesWritten = file_put_contents($tempFile, $data);
        
        if ($bytesWritten === false) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'WRITE_FAILED',
                    'message' => "Could not write downloaded data to temporary file"
                ]
            ];
        }
        
        return [
            'success' => true,
            'path' => $tempFile
        ];
    }

    /**
     * Extract a skill package (ZIP file)
     */
    private function extractSkillPackage($packagePath, $skillId) 
    {
        $extractPath = sys_get_temp_dir() . "/skill_extraction_{$skillId}_" . uniqid();
        
        if (!mkdir($extractPath, 0755, true)) {
            return false;
        }
        
        $zip = new ZipArchive();
        if ($zip->open($packagePath) === TRUE) {
            if ($zip->extractTo($extractPath)) {
                $zip->close();
                return $extractPath;
            }
            $zip->close();
        }
        
        // Clean up on failure
        $this->removeDirectory($extractPath);
        return false;
    }

    /**
     * Move extracted skill to installation directory
     */
    private function moveSkillToInstallationDirectory($extractPath, $skillId) 
    {
        $skillsDir = __DIR__ . '/../skills/';
        
        if (!file_exists($skillsDir)) {
            if (!mkdir($skillsDir, 0755, true)) {
                return false;
            }
        }
        
        $installPath = $skillsDir . $skillId;
        
        // If destination already exists, remove it first
        if (file_exists($installPath)) {
            $this->removeDirectory($installPath);
        }
        
        // Move the extracted content to the installation directory
        if (rename($extractPath, $installPath)) {
            return $installPath;
        }
        
        return false;
    }

    /**
     * Add skill to the skills registry
     */
    private function addToSkillsRegistry($skillDef, $installPath) 
    {
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            $skillsData = [
                'skills' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
        } else {
            $content = file_get_contents($skillsFile);
            $skillsData = json_decode($content, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_SKILLS_DATA',
                        'message' => 'Skills data file is corrupted'
                    ]
                ];
            }
        }
        
        // Check if skill already exists
        $existingIndex = null;
        foreach ($skillsData['skills'] as $index => $skill) {
            if ($skill['id'] === $skillDef['id']) {
                $existingIndex = $index;
                break;
            }
        }
        
        // Create or update skill record
        $newSkill = [
            'id' => $skillDef['id'],
            'name' => $skillDef['name'],
            'description' => $skillDef['description'] ?? 'No description provided',
            'categories' => $skillDef['categories'] ?? ['uncategorized'],
            'tags' => $skillDef['tags'] ?? [],
            'author' => $skillDef['author'] ?? 'Unknown',
            'version' => $skillDef['version'] ?? '1.0.0',
            'created_at' => date('c'),
            'updated_at' => date('c'),
            'downloads' => 0,
            'rating' => 0.0,
            'likes' => 0,
            'security_status' => 'verified', // Already validated
            'security_scan_date' => date('c'),
            'validation_results' => [],
            'implementation_file' => $installPath,
            'skill_json' => [],
            'readme' => 'No readme provided',
            'priority_bonus' => true // New skills get priority for 14 days
        ];
        
        if ($existingIndex !== null) {
            // Update existing skill
            $skillsData['skills'][$existingIndex] = $newSkill;
        } else {
            // Add new skill
            $skillsData['skills'][] = $newSkill;
        }
        
        // Update metadata
        $skillsData['metadata']['last_updated'] = date('c');
        $skillsData['metadata']['total_count'] = count($skillsData['skills']);
        
        // Write back to file
        $result = file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        if ($result === false) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'REGISTRY_UPDATE_FAILED',
                    'message' => 'Could not update skills registry'
                ]
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Skill added to registry successfully'
        ];
    }

    /**
     * Resolve dependencies for skills
     */
    public function resolveDependencies($skillDef) 
    {
        $dependencies = $skillDef['dependencies'] ?? [];
        $resolved = [];
        $failed = [];
        
        foreach ($dependencies as $dependency) {
            // Check if dependency already exists
            if ($this->skillExists($dependency['id'])) {
                $resolved[] = [
                    'id' => $dependency['id'],
                    'status' => 'already_installed',
                    'version' => $dependency['version'] ?? 'any'
                ];
            } else {
                // Attempt to install dependency
                $installResult = $this->installSingleSkill($dependency);
                if ($installResult['success']) {
                    $resolved[] = [
                        'id' => $dependency['id'],
                        'status' => 'installed',
                        'version' => $dependency['version'] ?? 'any'
                    ];
                } else {
                    $failed[] = [
                        'id' => $dependency['id'],
                        'status' => 'installation_failed',
                        'error' => $installResult['error']
                    ];
                }
            }
        }
        
        return [
            'success' => count($failed) === 0,
            'resolved' => $resolved,
            'failed' => $failed
        ];
    }

    /**
     * Check if a skill exists in the registry
     */
    private function skillExists($skillId) 
    {
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            return false;
        }
        
        $content = file_get_contents($skillsFile);
        $skillsData = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }
        
        foreach ($skillsData['skills'] as $skill) {
            if ($skill['id'] === $skillId) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Cleanup temporary files
     */
    private function cleanupTempFiles($packagePath, $extractPath) 
    {
        // Remove the downloaded package file
        if (file_exists($packagePath)) {
            unlink($packagePath);
        }
        
        // Remove the extracted directory
        if (file_exists($extractPath)) {
            $this->removeDirectory($extractPath);
        }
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
}

// Example usage:
/*
$installer = new SkillInstallationService();

// Parse a marketplace.json file
$skills = $installer->parseMarketplaceJson('/path/to/marketplace.json');
print_r($skills);

// Install skills from marketplace.json
$result = $installer->installSkillsFromMarketplace('/path/to/marketplace.json');
print_r($result);
*/
?>