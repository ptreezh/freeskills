<?php
/**
 * Logging for user story 1 operations
 */

class UserStory1Logger
{
    private $logFile;
    
    public function __construct()
    {
        $this->logFile = __DIR__ . '/../../logs/user_story_1_operations.log';
        
        // Create logs directory if it doesn't exist
        $logDir = dirname($this->logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Log a bookmark operation
     */
    public function logBookmarkOperation($userId, $skillId, $action, $metadata = [])
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $userId,
            'skill_id' => $skillId,
            'action' => $action,
            'metadata' => $metadata,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
        ];
        
        $this->writeLog($logEntry);
    }
    
    /**
     * Log a user behavior tracking operation
     */
    public function logBehaviorTracking($userId, $skillId, $actionType, $actionValue = null)
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_id' => $userId,
            'skill_id' => $skillId,
            'action_type' => $actionType,
            'action_value' => $actionValue,
            'operation' => 'behavior_tracking'
        ];
        
        $this->writeLog($logEntry);
    }
    
    /**
     * Log an API request
     */
    public function logApiRequest($endpoint, $method, $userId = null, $status = 200)
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'endpoint' => $endpoint,
            'method' => $method,
            'user_id' => $userId,
            'status' => $status,
            'operation' => 'api_request'
        ];
        
        $this->writeLog($logEntry);
    }
    
    /**
     * Log an error
     */
    public function logError($error, $context = [])
    {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'error' => $error,
            'context' => $context,
            'operation' => 'error'
        ];
        
        $this->writeLog($logEntry);
    }
    
    /**
     * Write log entry to file
     */
    private function writeLog($logEntry)
    {
        $logLine = json_encode($logEntry) . "\n";
        file_put_contents($this->logFile, $logLine, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Get recent logs
     */
    public function getRecentLogs($limit = 50)
    {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $lines = array_slice(file($this->logFile, FILE_IGNORE_NEW_LINES), -$limit);
        $logs = [];
        
        foreach ($lines as $line) {
            $log = json_decode($line, true);
            if ($log) {
                $logs[] = $log;
            }
        }
        
        return array_reverse($logs); // Most recent first
    }
    
    /**
     * Rotate logs if file is too large
     */
    public function rotateLogs($maxSize = 10485760) // 10MB
    {
        if (file_exists($this->logFile) && filesize($this->logFile) > $maxSize) {
            $backupFile = $this->logFile . '.' . date('Y-m-d-H-i-s');
            rename($this->logFile, $backupFile);
        }
    }
}