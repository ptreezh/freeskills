<?php
/**
 * Security hardening for the personalization feature
 * 
 * This implements additional security measures for the personalization system:
 * 1. Input validation and sanitization
 * 2. Rate limiting
 * 3. Session security
 * 4. Data access controls
 */

class SecurityHardener
{
    private $rateLimitStore = [];
    private $maxRequestsPerMinute = 60;
    private $securityLogger;
    
    public function __construct($logger = null)
    {
        $this->securityLogger = $logger;
    }
    
    /**
     * Implement rate limiting to prevent abuse
     */
    public function enforceRateLimit($identifier, $maxRequests = null)
    {
        $maxRequests = $maxRequests ?? $this->maxRequestsPerMinute;
        $currentTime = time();
        $minuteTimestamp = floor($currentTime / 60) * 60; // Round down to nearest minute
        
        if (!isset($this->rateLimitStore[$identifier])) {
            $this->rateLimitStore[$identifier] = [];
        }
        
        // Clean old entries (older than 1 minute)
        $this->rateLimitStore[$identifier] = array_filter(
            $this->rateLimitStore[$identifier],
            function($timestamp) use ($minuteTimestamp) {
                return $timestamp > ($minuteTimestamp - 60);
            }
        );
        
        // Add current request
        $this->rateLimitStore[$identifier][] = $currentTime;
        
        // Check if limit exceeded
        if (count($this->rateLimitStore[$identifier]) > $maxRequests) {
            $this->logSecurityEvent('RATE_LIMIT_EXCEEDED', [
                'identifier' => $identifier,
                'request_count' => count($this->rateLimitStore[$identifier])
            ]);
            
            throw new RuntimeException('Rate limit exceeded. Please try again later.', 429);
        }
    }
    
    /**
     * Validate and sanitize user input
     */
    public function validateAndSanitizeInput($input, $type = 'string', $options = [])
    {
        $validator = new SecurityValidator();
        
        // Use the existing validator for basic validation
        $cleanInput = $validator->validateInput($input, $type);
        
        // Additional security checks based on type
        switch ($type) {
            case 'id':
                // Additional checks for IDs
                if (strlen($cleanInput) > 100) {
                    throw new InvalidArgumentException('ID too long');
                }
                break;
                
            case 'string':
                // Additional checks for strings
                if (strlen($cleanInput) > ($options['max_length'] ?? 1000)) {
                    throw new InvalidArgumentException('String too long');
                }
                
                // Check for potential SQL injection patterns
                $sqlPatterns = ['/(\b(SELECT|INSERT|UPDATE|DELETE|DROP|CREATE|ALTER|EXEC|UNION|WAITFOR|DELAY)\b)/i'];
                foreach ($sqlPatterns as $pattern) {
                    if (preg_match($pattern, $cleanInput)) {
                        $this->logSecurityEvent('SQL_INJECTION_ATTEMPT', [
                            'input' => $cleanInput,
                            'pattern' => $pattern
                        ]);
                        throw new InvalidArgumentException('Potential SQL injection detected');
                    }
                }
                break;
                
            case 'json':
                // Validate JSON structure
                $decoded = json_decode($cleanInput, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new InvalidArgumentException('Invalid JSON format');
                }
                
                // Sanitize the decoded data
                $cleanInput = $validator->sanitizeData($decoded);
                break;
        }
        
        return $cleanInput;
    }
    
    /**
     * Secure session management
     */
    public function secureSessionStart()
    {
        // Regenerate session ID to prevent session fixation
        if (isset($_SESSION['user_id'])) {
            session_regenerate_id(true);
        }
        
        // Set secure session cookie parameters
        $isHTTPS = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
                   $_SERVER['SERVER_PORT'] == 443;
                   
        $params = session_get_cookie_params();
        session_set_cookie_params(
            $params['lifetime'],
            $params['path'],
            $params['domain'],
            $isHTTPS,  // Secure flag
            true       // HttpOnly flag
        );
        
        // Start session
        session_start();
        
        // Validate session integrity
        if (isset($_SESSION['user_ip']) && $_SESSION['user_ip'] !== $_SERVER['REMOTE_ADDR']) {
            // IP address changed, possible session hijacking
            $this->logSecurityEvent('SESSION_HIJACKING_ATTEMPT', [
                'original_ip' => $_SESSION['user_ip'],
                'current_ip' => $_SERVER['REMOTE_ADDR']
            ]);
            
            session_destroy();
            throw new RuntimeException('Session IP mismatch detected');
        }
        
        // Store user IP in session
        $_SESSION['user_ip'] = $_SERVER['REMOTE_ADDR'];
        
        // Validate user agent to prevent session hijacking
        if (isset($_SESSION['user_agent']) && 
            $_SESSION['user_agent'] !== $_SERVER['HTTP_USER_AGENT']) {
            $this->logSecurityEvent('USER_AGENT_MISMATCH', [
                'original_ua' => $_SESSION['user_agent'],
                'current_ua' => $_SERVER['HTTP_USER_AGENT']
            ]);
            
            session_destroy();
            throw new RuntimeException('User agent mismatch detected');
        }
        
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'];
    }
    
    /**
     * Validate user permissions for data access
     */
    public function validateDataAccess($userId, $requestedData, $action = 'read')
    {
        $validator = new SecurityValidator();
        
        // Use the existing privacy protection validation
        return $validator->validatePrivacyProtection($userId, $requestedData);
    }
    
    /**
     * Sanitize output to prevent XSS
     */
    public function sanitizeOutput($data)
    {
        if (is_array($data)) {
            $sanitized = [];
            foreach ($data as $key => $value) {
                $sanitized[$this->sanitizeOutput($key)] = $this->sanitizeOutput($value);
            }
            return $sanitized;
        } elseif (is_string($data)) {
            // Use htmlspecialchars to prevent XSS
            return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        } else {
            return $data;
        }
    }
    
    /**
     * Log security events
     */
    private function logSecurityEvent($event, $context = [])
    {
        if ($this->securityLogger) {
            $this->securityLogger->warning("Security Event: {$event}", $context);
        } else {
            // Fallback to error log if no logger is provided
            error_log("Security Event: {$event} - Context: " . json_encode($context));
        }
    }
    
    /**
     * Validate CSRF tokens
     */
    public function validateCSRFToken($token)
    {
        if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
            $this->logSecurityEvent('CSRF_TOKEN_MISMATCH', [
                'provided_token' => $token,
                'session_token' => $_SESSION['csrf_token'] ?? 'none'
            ]);
            
            throw new RuntimeException('Invalid CSRF token', 403);
        }
        
        return true;
    }
    
    /**
     * Generate a new CSRF token
     */
    public function generateCSRFToken()
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
        return $token;
    }
    
    /**
     * Validate file uploads
     */
    public function validateFileUpload($fileInfo, $allowedTypes = ['json'])
    {
        // Check file type
        $extension = strtolower(pathinfo($fileInfo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowedTypes)) {
            $this->logSecurityEvent('INVALID_FILE_TYPE_UPLOAD', [
                'filename' => $fileInfo['name'],
                'extension' => $extension,
                'allowed_types' => $allowedTypes
            ]);
            
            throw new RuntimeException('Invalid file type');
        }
        
        // Check file size (limit to 10MB)
        if ($fileInfo['size'] > 10 * 1024 * 1024) {
            $this->logSecurityEvent('FILE_SIZE_LIMIT_EXCEEDED', [
                'filename' => $fileInfo['name'],
                'size' => $fileInfo['size']
            ]);
            
            throw new RuntimeException('File too large');
        }
        
        // Check for malicious content
        $content = file_get_contents($fileInfo['tmp_name']);
        if (preg_match('/<(script|iframe|embed|object|applet)/i', $content)) {
            $this->logSecurityEvent('MALICIOUS_CONTENT_DETECTED', [
                'filename' => $fileInfo['name']
            ]);
            
            throw new RuntimeException('Malicious content detected in file');
        }
        
        return true;
    }
}

// Example usage:
// $hardener = new SecurityHardener($logger);
// 
// try {
//     $hardener->enforceRateLimit($_SERVER['REMOTE_ADDR']);
//     $cleanInput = $hardener->validateAndSanitizeInput($_POST['data'], 'json');
//     $hardener->secureSessionStart();
// } catch (Exception $e) {
//     http_response_code($e->getCode() ?: 500);
//     echo json_encode(['error' => $e->getMessage()]);
//     exit;
// }

echo "Security hardening measures implemented.\n";