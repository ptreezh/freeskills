<?php
/**
 * ErrorHandler - Central error handling system
 * Integrates ErrorLogger and ErrorFormatter
 * SOLID Principle: Single Responsibility - coordinates error handling flow
 */
class ErrorHandler
{
    private ErrorLogger $logger;
    private ErrorFormatter $formatter;
    private ?array $lastFormattedError = null;

    /**
     * Constructor
     * @param ErrorLogger $logger Error logger instance
     * @param ErrorFormatter $formatter Error formatter instance
     */
    public function __construct(ErrorLogger $logger, ErrorFormatter $formatter)
    {
        $this->logger = $logger;
        $this->formatter = $formatter;
    }

    /**
     * Handle a Throwable (Exception or Error) or AppError
     * @param Throwable|AppError $errorOrThrowable The error to handle
     * @return void
     */
    public function handle($errorOrThrowable): void
    {
        // Convert to AppError if needed
        $error = $this->convertToAppError($errorOrThrowable);

        // Build context
        $context = $this->buildContextFromError($errorOrThrowable);

        // Log the error
        $this->logger->log($error, $context);

        // Format for display
        $this->lastFormattedError = $this->formatter->format($error);
    }

    /**
     * Handle an AppError directly
     * @param AppError $error The error to handle
     * @return void
     */
    public function handleAppError(AppError $error): void
    {
        // Build context
        $context = $this->buildContext($error);

        // Log the error
        $this->logger->log($error, $context);

        // Format for display
        $this->lastFormattedError = $this->formatter->format($error);
    }

    /**
     * Get formatted error for display
     * @param AppError $error The error to format
     * @return array Formatted error array
     */
    public function getFormattedError(AppError $error): array
    {
        return $this->formatter->format($error);
    }

    /**
     * Get the last formatted error
     * @return array|null Last formatted error or null
     */
    public function getLastFormattedError(): ?array
    {
        return $this->lastFormattedError;
    }

    /**
     * Format error for admin users (includes technical details)
     * @param AppError $error The error to format
     * @return array Formatted error with technical details
     */
    public function formatForAdmin(AppError $error): array
    {
        return $this->formatter->formatForAdmin($error);
    }

    /**
     * Get error statistics from logger
     * @return array Error statistics
     */
    public function getStatistics(): array
    {
        return $this->logger->getStats();
    }

    /**
     * Get recent errors
     * @param int $limit Number of errors to return
     * @return array Recent errors
     */
    public function getRecentErrors(int $limit = 50): array
    {
        return $this->logger->getRecent($limit);
    }

    /**
     * Clear error log
     * @return void
     */
    public function clearLogs(): void
    {
        $this->logger->clear();
    }

    /**
     * Build context information from environment
     * @param Throwable|AppError $errorOrThrowable The error
     * @return array Context array
     */
    private function buildContextFromError($errorOrThrowable): array
    {
        // Check if running in CLI mode
        $isCli = (php_sapi_name() === 'cli');

        $context = [
            'timestamp' => time(),
            'uri' => $isCli ? 'CLI' : ($_SERVER['REQUEST_URI'] ?? 'unknown'),
            'method' => $isCli ? 'CLI' : ($_SERVER['REQUEST_METHOD'] ?? 'unknown'),
            'ip' => $isCli ? '127.0.0.1' : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
            'user_agent' => $isCli ? 'CLI' : ($_SERVER['HTTP_USER_AGENT'] ?? null),
        ];

        // Only access session if not in CLI mode
        if (!$isCli && isset($_SESSION)) {
            $context['user_id'] = $_SESSION['user_id'] ?? $_SESSION['anonymous_id'] ?? null;
        } else {
            $context['user_id'] = null;
        }

        // Add file and line for Throwable objects
        if ($errorOrThrowable instanceof Throwable) {
            $context['file'] = $errorOrThrowable->getFile();
            $context['line'] = $errorOrThrowable->getLine();
        }

        return $context;
    }

    /**
     * Convert Throwable or AppError to AppError
     * @param Throwable|AppError $errorOrThrowable The error to convert
     * @return AppError Converted error
     */
    private function convertToAppError($errorOrThrowable): AppError
    {
        // If already AppError, return as-is
        if ($errorOrThrowable instanceof AppError) {
            return $errorOrThrowable;
        }

        // Must be Throwable (Exception or Error)
        if (!($errorOrThrowable instanceof Throwable)) {
            // Shouldn't happen, but handle gracefully
            return new AppError(
                'Unknown error',
                'ERR-999',
                ErrorSeverity::ERROR,
                ErrorType::VALIDATION
            );
        }

        $throwable = $errorOrThrowable;

        // Convert Exception/Error to AppError
        $code = 'ERR-999';
        $severity = ErrorSeverity::ERROR;
        $type = ErrorType::VALIDATION;

        // Map exception types
        if ($throwable instanceof InvalidArgumentException) {
            $code = 'ERR-001';
            $type = ErrorType::VALIDATION;
            $severity = ErrorSeverity::WARNING;
        } elseif ($throwable instanceof RuntimeException) {
            $code = 'ERR-003';
            $type = ErrorType::DATABASE;
            $severity = ErrorSeverity::ERROR;
        }

        // Check exception code for severity
        $exceptionCode = $throwable->getCode();
        if ($exceptionCode >= 500) {
            $severity = ErrorSeverity::CRITICAL;
        }

        return new AppError(
            $throwable->getMessage(),
            $code,
            $severity,
            $type
        );
    }

    /**
     * Register this handler as the global exception/error handler
     * @return void
     */
    public function register(): void
    {
        // Set as exception handler
        set_exception_handler([$this, 'handle']);

        // Set as error handler (convert errors to exceptions)
        set_error_handler(function($errno, $errstr, $errfile, $errline) {
            throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
        });

        // Register shutdown function for fatal errors
        register_shutdown_function([$this, 'handleShutdown']);
    }

    /**
     * Handle fatal errors on shutdown
     * @return void
     */
    public function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $this->handle(new ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line']
            ));
        }
    }
}
