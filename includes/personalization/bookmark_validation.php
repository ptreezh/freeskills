<?php
/**
 * Validation and error handling for bookmarking functionality
 */

class BookmarkValidator
{
    /**
     * Validate a bookmark request
     */
    public function validateBookmarkRequest($input)
    {
        $errors = [];
        
        // Validate skill_id
        if (!isset($input['skill_id']) || empty($input['skill_id'])) {
            $errors[] = 'skill_id is required';
        } elseif (!is_string($input['skill_id']) || strlen($input['skill_id']) > 255) {
            $errors[] = 'skill_id must be a valid string with maximum 255 characters';
        }
        
        // Validate any additional metadata
        if (isset($input['metadata']) && !is_array($input['metadata'])) {
            $errors[] = 'metadata must be an array if provided';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
    
    /**
     * Validate user ID
     */
    public function validateUserId($userId)
    {
        if (empty($userId)) {
            return [
                'valid' => false,
                'error' => 'User ID is required'
            ];
        }
        
        // For anonymous users, the ID should follow our pattern
        if (strpos($userId, 'anon_') === 0) {
            // Validate anonymous ID format
            if (!preg_match('/^anon_[a-zA-Z0-9_]+$/', $userId)) {
                return [
                    'valid' => false,
                    'error' => 'Invalid anonymous user ID format'
                ];
            }
        }
        
        return [
            'valid' => true,
            'error' => null
        ];
    }
    
    /**
     * Validate skill ID exists in the system
     */
    public function validateSkillExists($skillId)
    {
        // In a real implementation, this would check against the skill registry
        // For this implementation, we'll assume all skills are valid
        return true;
    }
}

class BookmarkErrorHandler
{
    /**
     * Handle validation errors
     */
    public function handleValidationErrors($errors)
    {
        http_response_code(400);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => false,
            'error' => 'Validation failed',
            'details' => $errors
        ]);
        
        exit;
    }
    
    /**
     * Handle general errors
     */
    public function handleGeneralError($message, $code = 500)
    {
        http_response_code($code);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => false,
            'error' => $message
        ]);
        
        exit;
    }
    
    /**
     * Log errors for debugging
     */
    public function logError($error, $context = [])
    {
        $logMessage = date('Y-m-d H:i:s') . " - ERROR: " . $error . 
                     " - CONTEXT: " . json_encode($context) . "\n";
        
        // In a real implementation, this would log to a proper logging system
        error_log($logMessage);
        
        // For this implementation, we'll also write to a specific log file
        $logFile = __DIR__ . '/../../logs/bookmark_errors.log';
        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }
}