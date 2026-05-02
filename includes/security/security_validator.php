<?php
/**
 * Security validation for personalization data
 * 
 * This implements basic security validation for personalization data as required by the project.
 */

class SecurityValidator
{
    private $logger;

    public function __construct($logger = null)
    {
        $this->logger = $logger;
    }

    /**
     * Validate user input to prevent injection attacks
     */
    public function validateInput($input, $type = 'string')
    {
        switch ($type) {
            case 'string':
                // Remove any potentially harmful code
                $clean = filter_var($input, FILTER_SANITIZE_STRING, FILTER_FLAG_STRIP_LOW | FILTER_FLAG_STRIP_BACKTICK);
                
                // Check for potential script tags or other malicious content
                if (preg_match('/<(script|iframe|embed|object|applet)/i', $clean)) {
                    throw new InvalidArgumentException('Potentially malicious content detected in input');
                }
                
                return $clean;
                
            case 'id':
                // For IDs, only allow alphanumeric characters, hyphens, and underscores
                if (!preg_match('/^[a-zA-Z0-9_-]+$/', $input)) {
                    throw new InvalidArgumentException('Invalid ID format');
                }
                return $input;
                
            case 'url':
                // Validate URL format
                if (!filter_var($input, FILTER_VALIDATE_URL)) {
                    throw new InvalidArgumentException('Invalid URL format');
                }
                return $input;
                
            case 'email':
                // Validate email format
                if (!filter_var($input, FILTER_VALIDATE_EMAIL)) {
                    throw new InvalidArgumentException('Invalid email format');
                }
                return $input;
                
            default:
                return $input;
        }
    }

    /**
     * Sanitize user data before storing
     */
    public function sanitizeData($data)
    {
        if (is_array($data)) {
            $sanitized = [];
            foreach ($data as $key => $value) {
                $sanitized[$this->validateInput($key, 'string')] = $this->sanitizeData($value);
            }
            return $sanitized;
        } elseif (is_string($data)) {
            return $this->validateInput($data, 'string');
        } else {
            return $data;
        }
    }

    /**
     * Validate skill data to ensure it meets security requirements
     */
    public function validateSkillData($skillData)
    {
        $requiredFields = ['skill_id', 'name', 'description'];
        
        foreach ($requiredFields as $field) {
            if (!isset($skillData[$field])) {
                throw new InvalidArgumentException("Missing required field: {$field}");
            }
        }

        // Validate skill ID format
        $skillData['skill_id'] = $this->validateInput($skillData['skill_id'], 'id');
        
        // Sanitize name and description
        $skillData['name'] = $this->validateInput($skillData['name'], 'string');
        $skillData['description'] = $this->validateInput($skillData['description'], 'string');
        
        // Validate category if present
        if (isset($skillData['category'])) {
            $skillData['category'] = $this->validateInput($skillData['category'], 'string');
        }
        
        // Validate tags if present
        if (isset($skillData['tags']) && is_array($skillData['tags'])) {
            foreach ($skillData['tags'] as &$tag) {
                $tag = $this->validateInput($tag, 'string');
            }
        }
        
        return $skillData;
    }

    /**
     * Validate user behavior data
     */
    public function validateUserBehavior($behaviorData)
    {
        $requiredFields = ['user_id', 'skill_id', 'action_type'];
        
        foreach ($requiredFields as $field) {
            if (!isset($behaviorData[$field])) {
                throw new InvalidArgumentException("Missing required field: {$field}");
            }
        }

        // Validate user ID format
        $behaviorData['user_id'] = $this->validateInput($behaviorData['user_id'], 'id');
        
        // Validate skill ID format
        $behaviorData['skill_id'] = $this->validateInput($behaviorData['skill_id'], 'id');
        
        // Validate action type
        $allowedActions = ['view', 'like', 'dislike', 'bookmark', 'time_spent', 'rating'];
        if (!in_array($behaviorData['action_type'], $allowedActions)) {
            throw new InvalidArgumentException('Invalid action type: ' . $behaviorData['action_type']);
        }
        
        // Validate action value if present
        if (isset($behaviorData['action_value'])) {
            if (!is_numeric($behaviorData['action_value'])) {
                throw new InvalidArgumentException('Action value must be numeric');
            }
        }
        
        // Sanitize metadata if present
        if (isset($behaviorData['metadata']) && is_array($behaviorData['metadata'])) {
            $behaviorData['metadata'] = $this->sanitizeData($behaviorData['metadata']);
        }
        
        return $behaviorData;
    }

    /**
     * Check for potentially dangerous functions in code
     */
    public function scanForDangerousPatterns($code)
    {
        $dangerousFunctions = [
            'exec', 'shell_exec', 'system', 'passthru', 
            'eval', 'assert', 'create_function',
            'file_get_contents', 'file_put_contents',
            'fopen', 'fwrite', 'fclose',
            'unlink', 'rmdir', 'mkdir',
            'include', 'include_once', 'require', 'require_once'
        ];

        foreach ($dangerousFunctions as $func) {
            if (stripos($code, $func . '(') !== false) {
                throw new InvalidArgumentException("Potentially dangerous function detected: {$func}");
            }
        }
        
        return true;
    }

    /**
     * Validate that user data doesn't expose other users' information
     */
    public function validatePrivacyProtection($userId, $requestedData)
    {
        // In a real implementation, this would check permissions
        // For now, we'll just log the access for auditing
        if ($this->logger) {
            $this->logger->info("Privacy check: User {$userId} requesting data", [
                'requested_data' => $requestedData
            ]);
        }
        
        // Basic check: ensure user can only access their own data
        if (isset($requestedData['user_id']) && $requestedData['user_id'] !== $userId) {
            throw new UnauthorizedAccessException('User can only access their own data');
        }
        
        return true;
    }
}

class UnauthorizedAccessException extends Exception {}

// Example usage:
// $validator = new SecurityValidator();
//
// try {
//     $cleanInput = $validator->validateInput($_POST['user_input'], 'string');
//     $cleanData = $validator->sanitizeData($_POST);
// } catch (InvalidArgumentException $e) {
//     error_log('Security validation failed: ' . $e->getMessage());
// }