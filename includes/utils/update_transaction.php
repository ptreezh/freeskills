<?php
/**
 * Update Transaction Service for FreeAgentSkills.com
 * 
 * This service manages the secure update process for skills, ensuring all updates
 * are re-verified for security before deployment.
 */

require_once __DIR__ . '/security_validation.php';
require_once __DIR__ . '/skill_validation.php';

class UpdateTransactionService 
{
    private $transactionsFile;
    private $securityValidator;
    private $skillValidator;
    
    public function __construct() 
    {
        $this->transactionsFile = __DIR__ . '/../data/update_transactions.json';
        $this->securityValidator = new SecurityValidationService();
        $this->skillValidator = new SkillValidationService();
        
        // Ensure the transactions file exists
        $this->ensureTransactionsFileExists();
    }
    
    /**
     * Ensure the update transactions file exists with proper structure
     */
    private function ensureTransactionsFileExists() 
    {
        if (!file_exists($this->transactionsFile)) {
            $defaultData = [
                'update_transactions' => [],
                'metadata' => [
                    'last_updated' => date('c'),
                    'total_count' => 0
                ]
            ];
            
            file_put_contents($this->transactionsFile, json_encode($defaultData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
    }
    
    /**
     * Process a skill update with security verification
     */
    public function processSkillUpdate($skillId, $newVersion, $updateSource, $userId = null) 
    {
        $transactionId = uniqid('update_');
        
        // Create the update transaction record
        $transaction = [
            'id' => $transactionId,
            'skill_id' => $skillId,
            'version_from' => null, // Will be populated after verification
            'version_to' => $newVersion,
            'update_source' => $updateSource,
            'initiated_by' => $userId,
            'initiated_at' => date('c'),
            'security_scan_id' => null,
            'verification_status' => 'pending',
            'deployment_status' => 'pending',
            'rollback_possible' => false,
            'notes' => [],
            'security_results' => null,
            'validation_results' => null,
            'updated_files' => [],
            'backup_created' => false
        ];
        
        // Download the update package
        $downloadResult = $this->downloadUpdatePackage($updateSource, $skillId, $newVersion);
        
        if (!$downloadResult['success']) {
            $transaction['verification_status'] = 'failed';
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'error',
                'message' => 'Failed to download update package: ' . $downloadResult['error']['message']
            ];
            $this->recordTransaction($transaction);
            return [
                'success' => false,
                'error' => $downloadResult['error']
            ];
        }
        
        $updatePackagePath = $downloadResult['path'];
        
        // Get current skill version to compare
        $currentSkill = $this->getSkillByVersion($skillId);
        if ($currentSkill) {
            $transaction['version_from'] = $currentSkill['version'];
        }
        
        // Perform security validation on the update
        $securityResult = $this->securityValidator->validateSkillSecurity($updatePackagePath, $skillId);
        
        $transaction['security_results'] = $securityResult;
        $transaction['security_scan_id'] = $securityResult['id'] ?? null;
        
        if ($securityResult['status'] !== 'verified') {
            $transaction['verification_status'] = 'rejected';
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'security_rejection',
                'message' => 'Update failed security validation: ' . $securityResult['scan_summary']
            ];
            $this->recordTransaction($transaction);
            return [
                'success' => false,
                'error' => [
                    'code' => 'SECURITY_VALIDATION_FAILED',
                    'message' => 'Update failed security validation: ' . $securityResult['scan_summary']
                ]
            ];
        }
        
        // Perform additional validation
        $validationResult = $this->skillValidator->validateSkill($updatePackagePath, $skillId);
        
        $transaction['validation_results'] = $validationResult;
        
        if (!$validationResult['isValid']) {
            $transaction['verification_status'] = 'rejected';
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'validation_rejection',
                'message' => 'Update failed validation: ' . $validationResult['errors'][0]['message'] ?? 'Unknown validation error'
            ];
            $this->recordTransaction($transaction);
            return [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_FAILED',
                    'message' => 'Update failed validation: ' . ($validationResult['errors'][0]['message'] ?? 'Unknown validation error')
                ]
            ];
        }
        
        // Create backup of current version
        $backupResult = $this->createSkillBackup($skillId);
        if ($backupResult['success']) {
            $transaction['backup_created'] = true;
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'backup',
                'message' => 'Backup created successfully before update'
            ];
        } else {
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'warning',
                'message' => 'Warning: Could not create backup: ' . $backupResult['error']['message']
            ];
        }
        
        // Proceed with deployment
        $deploymentResult = $this->deployUpdate($updatePackagePath, $skillId, $newVersion);
        
        if ($deploymentResult['success']) {
            $transaction['deployment_status'] = 'completed';
            $transaction['rollback_possible'] = true;
            $transaction['updated_files'] = $deploymentResult['updated_files'];
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'success',
                'message' => 'Update deployed successfully'
            ];
            
            // Update the skill registry with the new version
            $this->updateSkillRegistry($skillId, $newVersion);
        } else {
            $transaction['deployment_status'] = 'failed';
            $transaction['notes'][] = [
                'timestamp' => date('c'),
                'type' => 'error',
                'message' => 'Deployment failed: ' . $deploymentResult['error']['message']
            ];
            
            // Attempt rollback if backup was created
            if ($transaction['backup_created']) {
                $rollbackResult = $this->rollbackUpdate($skillId, $transaction);
                if ($rollbackResult['success']) {
                    $transaction['notes'][] = [
                        'timestamp' => date('c'),
                        'type' => 'rollback',
                        'message' => 'Rollback performed successfully after deployment failure'
                    ];
                } else {
                    $transaction['notes'][] = [
                        'timestamp' => date('c'),
                        'type' => 'error',
                        'message' => 'Rollback failed after deployment failure: ' . $rollbackResult['error']['message']
                    ];
                }
            }
        }
        
        $transaction['verification_status'] = 'completed';
        $transaction['completed_at'] = date('c');
        
        // Record the final transaction
        $this->recordTransaction($transaction);
        
        return [
            'success' => $deploymentResult['success'],
            'transaction_id' => $transactionId,
            'deployment_result' => $deploymentResult,
            'security_result' => $securityResult,
            'validation_result' => $validationResult
        ];
    }
    
    /**
     * Download update package from source
     */
    private function downloadUpdatePackage($source, $skillId, $version) 
    {
        $tempDir = sys_get_temp_dir();
        $packageName = "skill_update_{$skillId}_v{$version}_" . uniqid() . ".zip";
        $packagePath = $tempDir . DIRECTORY_SEPARATOR . $packageName;
        
        // Handle different source types
        if (filter_var($source, FILTER_VALIDATE_URL)) {
            // Download from URL
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $source);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 60); // 1 minute timeout
            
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
                        'message' => "HTTP {$httpCode} when downloading: {$source}"
                    ]
                ];
            }
            
            $bytesWritten = file_put_contents($packagePath, $data);
            
            if ($bytesWritten === false) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'WRITE_FAILED',
                        'message' => "Could not write downloaded data to temporary file"
                    ]
                ];
            }
        } elseif (file_exists($source)) {
            // Copy from local file
            if (!copy($source, $packagePath)) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'COPY_FAILED',
                        'message' => "Could not copy update package from: {$source}"
                    ]
                ];
            }
        } else {
            return [
                'success' => false,
                'error' => [
                    'code' => 'SOURCE_INVALID',
                    'message' => "Invalid update source: {$source}"
                ]
            ];
        }
        
        return [
            'success' => true,
            'path' => $packagePath
        ];
    }
    
    /**
     * Deploy the update to the skill directory
     */
    private function deployUpdate($packagePath, $skillId, $version) 
    {
        $skillsDir = __DIR__ . '/../skills/';
        $skillDir = $skillsDir . $skillId;
        
        // Extract the update package
        $extractPath = sys_get_temp_dir() . "/skill_update_extraction_{$skillId}_" . uniqid();
        
        if (!mkdir($extractPath, 0755, true)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'EXTRACT_DIR_CREATE_FAILED',
                    'message' => 'Could not create extraction directory'
                ]
            ];
        }
        
        $zip = new ZipArchive();
        if ($zip->open($packagePath) !== true) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'EXTRACT_FAILED',
                    'message' => 'Could not extract update package'
                ]
            ];
        }
        
        if (!$zip->extractTo($extractPath)) {
            $zip->close();
            return [
                'success' => false,
                'error' => [
                    'code' => 'EXTRACT_CONTENT_FAILED',
                    'message' => 'Could not extract update package contents'
                ]
            ];
        }
        
        $zip->close();
        
        // Get list of files to be updated
        $updatedFiles = $this->getFilesRecursively($extractPath);
        
        // Remove the existing skill directory
        if (file_exists($skillDir)) {
            $this->removeDirectory($skillDir);
        }
        
        // Move extracted content to skill directory
        if (!rename($extractPath, $skillDir)) {
            $this->removeDirectory($extractPath); // Clean up on failure
            return [
                'success' => false,
                'error' => [
                    'code' => 'MOVE_FAILED',
                    'message' => 'Could not move extracted content to skill directory'
                ]
            ];
        }
        
        return [
            'success' => true,
            'updated_files' => $updatedFiles,
            'message' => 'Update deployed successfully'
        ];
    }
    
    /**
     * Create a backup of the current skill version
     */
    private function createSkillBackup($skillId) 
    {
        $skillsDir = __DIR__ . '/../skills/';
        $skillDir = $skillsDir . $skillId;
        $backupDir = __DIR__ . '/../backups/';
        
        if (!file_exists($backupDir)) {
            if (!mkdir($backupDir, 0755, true)) {
                return [
                    'success' => false,
                    'error' => [
                        'code' => 'BACKUP_DIR_CREATE_FAILED',
                        'message' => 'Could not create backup directory'
                    ]
                ];
            }
        }
        
        if (!file_exists($skillDir)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'SKILL_DIR_NOT_FOUND',
                    'message' => 'Skill directory does not exist for backup'
                ]
            ];
        }
        
        $backupName = "skill_{$skillId}_" . date('Y-m-d_H-i-s') . ".zip";
        $backupPath = $backupDir . $backupName;
        
        $zip = new ZipArchive();
        if ($zip->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'BACKUP_ZIP_CREATE_FAILED',
                    'message' => 'Could not create backup ZIP file'
                ]
            ];
        }
        
        $this->addFilesToZip($zip, $skillDir, $skillDir);
        $zip->close();
        
        return [
            'success' => true,
            'backup_path' => $backupPath,
            'message' => 'Backup created successfully'
        ];
    }
    
    /**
     * Rollback an update using the backup
     */
    private function rollbackUpdate($skillId, $transaction) 
    {
        $backupDir = __DIR__ . '/../backups/';
        $skillsDir = __DIR__ . '/../skills/';
        $skillDir = $skillsDir . $skillId;
        
        // Find the most recent backup for this skill
        $backupFiles = glob($backupDir . "skill_{$skillId}_*.zip");
        
        if (empty($backupFiles)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'NO_BACKUP_FOUND',
                    'message' => 'No backup found for rollback'
                ]
            ];
        }
        
        // Get the most recent backup
        $latestBackup = array_pop($backupFiles);
        
        // Remove the current (problematic) skill directory
        if (file_exists($skillDir)) {
            $this->removeDirectory($skillDir);
        }
        
        // Extract the backup
        $extractPath = sys_get_temp_dir() . "/rollback_extraction_{$skillId}_" . uniqid();
        
        if (!mkdir($extractPath, 0755, true)) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'ROLLBACK_EXTRACT_DIR_CREATE_FAILED',
                    'message' => 'Could not create extraction directory for rollback'
                ]
            ];
        }
        
        $zip = new ZipArchive();
        if ($zip->open($latestBackup) !== true) {
            return [
                'success' => false,
                'error' => [
                    'code' => 'ROLLBACK_EXTRACT_FAILED',
                    'message' => 'Could not extract backup package'
                ]
            ];
        }
        
        if (!$zip->extractTo($extractPath)) {
            $zip->close();
            return [
                'success' => false,
                'error' => [
                    'code' => 'ROLLBACK_EXTRACT_CONTENT_FAILED',
                    'message' => 'Could not extract backup package contents'
                ]
            ];
        }
        
        $zip->close();
        
        // Move extracted content back to skill directory
        if (!rename($extractPath, $skillDir)) {
            $this->removeDirectory($extractPath); // Clean up on failure
            return [
                'success' => false,
                'error' => [
                    'code' => 'ROLLBACK_MOVE_FAILED',
                    'message' => 'Could not restore backup to skill directory'
                ]
            ];
        }
        
        return [
            'success' => true,
            'message' => 'Rollback completed successfully'
        ];
    }
    
    /**
     * Record the update transaction
     */
    private function recordTransaction($transaction) 
    {
        $transactionsData = json_decode(file_get_contents($this->transactionsFile), true);
        
        // Add the new transaction
        $transactionsData['update_transactions'][] = $transaction;
        $transactionsData['metadata']['last_updated'] = date('c');
        $transactionsData['metadata']['total_count'] = count($transactionsData['update_transactions']);
        
        // Save the updated transactions
        file_put_contents($this->transactionsFile, json_encode($transactionsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    
    /**
     * Get update history for a specific skill
     */
    public function getSkillUpdateHistory($skillId) 
    {
        $transactionsData = json_decode(file_get_contents($this->transactionsFile), true);
        $skillTransactions = array_filter($transactionsData['update_transactions'], function($trans) use ($skillId) {
            return $trans['skill_id'] === $skillId;
        });
        
        // Sort by initiation time (newest first)
        usort($skillTransactions, function($a, $b) {
            return strtotime($b['initiated_at']) - strtotime($a['initiated_at']);
        });
        
        return [
            'success' => true,
            'skill_id' => $skillId,
            'update_history' => $skillTransactions,
            'total_updates' => count($skillTransactions)
        ];
    }
    
    /**
     * Get all pending updates
     */
    public function getPendingUpdates() 
    {
        $transactionsData = json_decode(file_get_contents($this->transactionsFile), true);
        $pendingTransactions = array_filter($transactionsData['update_transactions'], function($trans) {
            return $trans['verification_status'] === 'pending' || $trans['deployment_status'] === 'pending';
        });
        
        return [
            'success' => true,
            'pending_updates' => $pendingTransactions,
            'total_pending' => count($pendingTransactions)
        ];
    }
    
    /**
     * Get security status of updates
     */
    public function getUpdateSecurityStatus($skillId = null) 
    {
        $transactionsData = json_decode(file_get_contents($this->transactionsFile), true);
        
        if ($skillId) {
            $skillTransactions = array_filter($transactionsData['update_transactions'], function($trans) use ($skillId) {
                return $trans['skill_id'] === $skillId;
            });
        } else {
            $skillTransactions = $transactionsData['update_transactions'];
        }
        
        $securityStats = [
            'total_updates' => count($skillTransactions),
            'verified_updates' => 0,
            'rejected_updates' => 0,
            'pending_updates' => 0,
            'failed_deployments' => 0,
            'successful_deployments' => 0
        ];
        
        foreach ($skillTransactions as $trans) {
            switch ($trans['verification_status']) {
                case 'verified':
                    $securityStats['verified_updates']++;
                    break;
                case 'rejected':
                    $securityStats['rejected_updates']++;
                    break;
                case 'pending':
                    $securityStats['pending_updates']++;
                    break;
            }
            
            switch ($trans['deployment_status']) {
                case 'completed':
                    $securityStats['successful_deployments']++;
                    break;
                case 'failed':
                    $securityStats['failed_deployments']++;
                    break;
            }
        }
        
        return [
            'success' => true,
            'security_stats' => $securityStats
        ];
    }
    
    /**
     * Get files recursively from a directory
     */
    private function getFilesRecursively($dir) 
    {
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
     * Add files to a ZIP archive recursively
     */
    private function addFilesToZip($zip, $dir, $baseDir) 
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relativePath = substr($file->getPathname(), strlen($baseDir) + 1);
                $zip->addFile($file->getPathname(), $relativePath);
            }
        }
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
    
    /**
     * Get skill by ID from skills.json
     */
    private function getSkillByVersion($skillId) 
    {
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            return null;
        }
        
        $skillsData = json_decode(file_get_contents($skillsFile), true);
        
        foreach ($skillsData['skills'] as $skill) {
            if ($skill['id'] === $skillId) {
                return $skill;
            }
        }
        
        return null;
    }
    
    /**
     * Update skill registry with new version
     */
    private function updateSkillRegistry($skillId, $newVersion) 
    {
        $skillsFile = __DIR__ . '/../data/skills.json';
        
        if (!file_exists($skillsFile)) {
            return false;
        }
        
        $skillsData = json_decode(file_get_contents($skillsFile), true);
        
        foreach ($skillsData['skills'] as &$skill) {
            if ($skill['id'] === $skillId) {
                $skill['version'] = $newVersion;
                $skill['updated_at'] = date('c');
                break;
            }
        }
        
        return file_put_contents($skillsFile, json_encode($skillsData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

// Example usage:
/*
$updateService = new UpdateTransactionService();

// Process a skill update
$result = $updateService->processSkillUpdate(
    'skill_123', 
    '2.0.0', 
    'https://example.com/skill_updates/skill_123_v2.0.0.zip', 
    'user_456'
);
print_r($result);

// Get update history for a skill
$history = $updateService->getSkillUpdateHistory('skill_123');
print_r($history);

// Get security status of updates
$securityStatus = $updateService->getUpdateSecurityStatus();
print_r($securityStatus);
*/
?>