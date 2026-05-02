<?php
/**
 * Privacy protection for user behavior data
 * 
 * This file implements privacy protection measures for user behavior data:
 * 1. Data anonymization for collaborative filtering
 * 2. Consent management
 * 3. Data access controls
 * 4. Right to deletion
 */

class PrivacyProtection
{
    /**
     * Anonymize user data for collaborative filtering
     * This ensures individual user data is not exposed when calculating similarities
     */
    public function anonymizeUserDataForCollaborativeFiltering($userBehaviors, $userId)
    {
        // Remove or obfuscate any directly identifying information
        $anonymizedBehaviors = [];
        
        foreach ($userBehaviors as $behavior) {
            $anonymizedBehavior = $behavior;
            
            // Replace the actual user ID with an anonymous identifier
            // In practice, this might involve more sophisticated techniques
            $anonymizedBehavior['user_id'] = $this->createAnonymousId($userId, $behavior['timestamp']);
            
            // Potentially add noise to values to prevent exact identification
            if (isset($anonymizedBehavior['action_value'])) {
                $anonymizedBehavior['action_value'] = $this->addDifferentialPrivacyNoise(
                    $anonymizedBehavior['action_value']
                );
            }
            
            $anonymizedBehaviors[] = $anonymizedBehavior;
        }
        
        return $anonymizedBehaviors;
    }

    /**
     * Create an anonymous ID for a user for a specific interaction
     */
    private function createAnonymousId($userId, $timestamp)
    {
        // Create a hash that includes the timestamp to make it different for each interaction
        return 'anon_' . hash('sha256', $userId . $timestamp . rand());
    }

    /**
     * Add differential privacy noise to a value
     */
    private function addDifferentialPrivacyNoise($value, $sensitivity = 1, $epsilon = 1.0)
    {
        // Simple implementation of Laplace mechanism
        // In practice, you'd want more sophisticated differential privacy implementations
        $b = $sensitivity / $epsilon;
        $noise = $this->sampleLaplace($b);
        
        return $value + $noise;
    }

    /**
     * Sample from Laplace distribution
     */
    private function sampleLaplace($b)
    {
        // Generate a random number between -1 and 1
        $u = (mt_rand(0, 10000) / 10000) * 2 - 1;
        
        // Apply the inverse CDF of Laplace distribution
        if ($u === 0) {
            return 0;
        }
        
        return $b * ($u > 0 ? 1 : -1) * log(1 - abs($u));
    }

    /**
     * Check if user has consented to collaborative filtering
     */
    public function hasUserConsentedToCollaborativeFiltering($userId)
    {
        // In a real implementation, this would check the user's privacy settings
        // For now, we'll implement a mock check
        $userSettings = $this->getUserPrivacySettings($userId);
        
        return $userSettings['allow_collaborative_filtering'] ?? true;
    }

    /**
     * Get user's privacy settings
     */
    private function getUserPrivacySettings($userId)
    {
        // In a real implementation, this would fetch from the user's profile
        // For now, we'll return default settings
        return [
            'allow_collaborative_filtering' => true,
            'allow_data_sharing' => false,
            'data_retention_days' => 365,
            'consent_given_at' => time()
        ];
    }

    /**
     * Apply privacy controls to user data access
     */
    public function applyPrivacyControls($data, $requestingUserId, $targetUserId)
    {
        // If requesting user is not the target user, limit what data they can see
        if ($requestingUserId !== $targetUserId) {
            // Remove sensitive information
            $filteredData = [];
            
            foreach ($data as $item) {
                $filteredItem = $item;
                
                // Remove any metadata that might identify the user
                if (isset($filteredItem['metadata'])) {
                    unset($filteredItem['metadata']);
                }
                
                // Only include necessary fields
                $filteredData[] = [
                    'skill_id' => $filteredItem['skill_id'] ?? null,
                    'action_type' => $filteredItem['action_type'] ?? null,
                    'action_value' => $filteredItem['action_value'] ?? null,
                    'timestamp' => $filteredItem['timestamp'] ?? null,
                    'relevance_score' => $filteredItem['relevance_score'] ?? null
                ];
            }
            
            return $filteredData;
        }
        
        // If requesting user is the target user, return full data
        return $data;
    }

    /**
     * Implement data retention policies
     */
    public function applyDataRetentionPolicy($userId, $data)
    {
        $userSettings = $this->getUserPrivacySettings($userId);
        $retentionDays = $userSettings['data_retention_days'] ?? 365;
        $cutoffTime = time() - ($retentionDays * 24 * 60 * 60);
        
        // Filter out data older than retention period
        return array_filter($data, function($item) use ($cutoffTime) {
            return ($item['timestamp'] ?? 0) > $cutoffTime;
        });
    }

    /**
     * Handle user data deletion request (right to be forgotten)
     */
    public function handleDataDeletionRequest($userId)
    {
        // In a real implementation, this would:
        // 1. Remove all user-specific data
        // 2. Remove user from collaborative filtering calculations
        // 3. Update any cached recommendations that included this user's data
        
        // For this implementation, we'll just return a success indicator
        return [
            'success' => true,
            'message' => 'User data marked for deletion',
            'deletion_scheduled' => time() + (24 * 60 * 60) // 24 hours from now
        ];
    }

    /**
     * Sanitize data before storing or processing
     */
    public function sanitizeUserData($userData)
    {
        $sanitized = [];
        
        foreach ($userData as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeUserData($value);
            } else {
                // Remove any potentially harmful content
                $sanitized[$key] = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        }
        
        return $sanitized;
    }

    /**
     * Log privacy-related events for audit purposes
     */
    public function logPrivacyEvent($userId, $eventType, $details = [])
    {
        $logEntry = [
            'timestamp' => time(),
            'user_id' => $userId,
            'event_type' => $eventType,
            'details' => $details,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
        
        // In a real implementation, this would log to a secure audit trail
        // For this implementation, we'll just return the log entry
        return $logEntry;
    }
}