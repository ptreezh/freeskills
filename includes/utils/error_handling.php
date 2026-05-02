<?php
/**
 * Error handling and logging infrastructure for the personalization feature
 * 
 * This implements the error handling and logging infrastructure as required by the project.
 */

class Logger
{
    private $logFile;
    private $logLevel;

    const LOG_LEVEL_ERROR = 'ERROR';
    const LOG_LEVEL_WARNING = 'WARNING';
    const LOG_LEVEL_INFO = 'INFO';
    const LOG_LEVEL_DEBUG = 'DEBUG';

    public function __construct($logFile = null, $logLevel = self::LOG_LEVEL_INFO)
    {
        $this->logFile = $logFile ?: __DIR__ . '/data/logs/application.log';
        $this->logLevel = $logLevel;

        // Ensure log directory exists
        $logDir = dirname($this->logFile);
        if (!file_exists($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    public function log($level, $message, $context = [])
    {
        if (!$this->isLogLevelEnabled($level)) {
            return;
        }

        $timestamp = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' Context: ' . json_encode($context) : '';
        $logEntry = "[{$timestamp}] {$level}: {$message}{$contextStr}" . PHP_EOL;

        // Write to log file
        file_put_contents($this->logFile, $logEntry, FILE_APPEND | LOCK_EX);
        
        // Also output to error log if it's an error
        if ($level === self::LOG_LEVEL_ERROR) {
            error_log($message);
        }
    }

    public function error($message, $context = [])
    {
        $this->log(self::LOG_LEVEL_ERROR, $message, $context);
    }

    public function warning($message, $context = [])
    {
        $this->log(self::LOG_LEVEL_WARNING, $message, $context);
    }

    public function info($message, $context = [])
    {
        $this->log(self::LOG_LEVEL_INFO, $message, $context);
    }

    public function debug($message, $context = [])
    {
        $this->log(self::LOG_LEVEL_DEBUG, $message, $context);
    }

    private function isLogLevelEnabled($level)
    {
        $levels = [
            self::LOG_LEVEL_ERROR => 4,
            self::LOG_LEVEL_WARNING => 3,
            self::LOG_LEVEL_INFO => 2,
            self::LOG_LEVEL_DEBUG => 1
        ];

        $currentLevel = $levels[$this->logLevel] ?? $levels[self::LOG_LEVEL_INFO];
        $checkLevel = $levels[$level] ?? $levels[self::LOG_LEVEL_INFO];

        return $checkLevel >= $currentLevel;
    }
}

class ErrorHandler
{
    private $logger;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    public function register()
    {
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleFatalError']);
    }

    public function handleError($severity, $message, $file, $line)
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $context = [
            'severity' => $severity,
            'file' => $file,
            'line' => $line
        ];

        $this->logger->error("PHP Error: {$message}", $context);

        // For development, you might want to show errors, but for production, log only
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            echo "Error: {$message} in {$file} on line {$line}\n";
        }

        return true;
    }

    public function handleException($exception)
    {
        $context = [
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString()
        ];

        $this->logger->error("Uncaught Exception: " . $exception->getMessage(), $context);

        // For development, you might want to show exceptions, but for production, log only
        if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
            echo "Exception: " . $exception->getMessage() . "\n";
            echo $exception->getTraceAsString() . "\n";
        }
    }

    public function handleFatalError()
    {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            $context = [
                'type' => $error['type'],
                'file' => $error['file'],
                'line' => $error['line']
            ];

            $this->logger->error("Fatal Error: " . $error['message'], $context);
        }
    }
}

// Initialize the logger and error handler
$logger = new Logger();
$errorHandler = new ErrorHandler($logger);
$errorHandler->register();

// Example usage:
// $logger->info('Application started');
// $logger->error('Sample error message', ['user_id' => 123, 'action' => 'login']);

echo "Error handling and logging infrastructure configured.\n";