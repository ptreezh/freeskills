<?php
/**
 * ErrorFormatter
 * Formats errors into user-friendly messages
 * SOLID Principle: Single Responsibility - only handles error formatting
 */
class ErrorFormatter
{
    private I18n $i18n;

    // Error code to error type mapping
    private const ERROR_CODE_MAPPING = [
        'ERR-001' => ErrorType::VALIDATION,
        'ERR-002' => ErrorType::FILESYSTEM,
        'ERR-003' => ErrorType::DATABASE,
        'ERR-004' => ErrorType::AUTHENTICATION,
        'ERR-005' => ErrorType::NETWORK,
    ];

    // Retryable error types
    private const RETRYABLE_TYPES = [
        ErrorType::VALIDATION,
        ErrorType::NETWORK,
    ];

    /**
     * Constructor
     * @param I18n $i18n Internationalization service
     */
    public function __construct(I18n $i18n)
    {
        $this->i18n = $i18n;
    }

    /**
     * Format an error into user-friendly array
     * @param AppError $error The error to format
     * @return array Formatted error with keys: code, title, message, suggestion, can_retry, severity
     */
    public function format(AppError $error): array
    {
        $code = $error->getCode();

        // Try to get specific error message from i18n
        $title = $this->i18n->translate("error.{$code}.title");
        $message = $this->i18n->translate("error.{$code}.message");
        $suggestion = $this->i18n->translate("error.{$code}.suggestion");

        // Fallback to generic messages if translation returns the key itself
        if ($title === "error.{$code}.title") {
            $title = $this->i18n->translate('error.generic.title');
        }
        if ($message === "error.{$code}.message") {
            $message = $this->i18n->translate('error.generic.message');
        }
        if ($suggestion === "error.{$code}.suggestion") {
            $suggestion = $this->i18n->translate('error.generic.suggestion');
        }

        return [
            'code' => $code,
            'title' => $title,
            'message' => $message,
            'suggestion' => $suggestion,
            'can_retry' => $this->canRetry($error),
            'severity' => $error->getSeverity(),
            'type' => $error->getType()
        ];
    }

    /**
     * Format an exception into user-friendly array
     * @param Throwable $exception The exception to format
     * @return array Formatted error
     */
    public function formatException(Throwable $exception): array
    {
        // Convert exception to AppError
        $error = $this->exceptionToError($exception);

        // Format the error
        return $this->format($error);
    }

    /**
     * Format error for admin users (includes technical details)
     * @param AppError $error The error to format
     * @return array Formatted error with technical details
     */
    public function formatForAdmin(AppError $error): array
    {
        $formatted = $this->format($error);

        // Add technical details for admin
        $formatted['technical_details'] = [
            'code' => $error->getCode(),
            'type' => $error->getType(),
            'severity' => $error->getSeverity(),
            'timestamp' => $error->getTimestamp(),
            'context' => $error->getContext(),
        ];

        return $formatted;
    }

    /**
     * Format error with additional context
     * @param AppError $error The error to format
     * @param array $context Additional context
     * @return array Formatted error with context
     */
    public function formatWithContext(AppError $error, array $context): array
    {
        $formatted = $this->format($error);
        $formatted['context'] = array_merge($formatted['context'] ?? [], $context);

        return $formatted;
    }

    /**
     * Get error type from error code
     * @param string $code Error code
     * @return string Error type
     */
    public function getErrorType(string $code): string
    {
        return self::ERROR_CODE_MAPPING[$code] ?? ErrorType::VALIDATION;
    }

    /**
     * Check if an error is retryable
     * @param AppError $error The error to check
     * @return bool True if the error can be retried
     */
    private function canRetry(AppError $error): bool
    {
        $type = $error->getType();

        // Check if error type is retryable
        if (in_array($type, self::RETRYABLE_TYPES)) {
            return true;
        }

        // CRITICAL and ERROR severity are generally not retryable
        if (in_array($error->getSeverity(), [ErrorSeverity::CRITICAL, ErrorSeverity::ERROR])) {
            return false;
        }

        // INFO and WARNING are retryable
        return true;
    }

    /**
     * Convert a Throwable to AppError
     * @param Throwable $exception The exception
     * @return AppError Converted error
     */
    private function exceptionToError(Throwable $exception): AppError
    {
        $code = 'ERR-999';

        // Map common exception types to error codes
        if ($exception instanceof InvalidArgumentException) {
            $code = 'ERR-001'; // Validation
        } elseif ($exception instanceof RuntimeException) {
            $code = 'ERR-003'; // Database/Runtime
        }

        // Determine severity based on exception code
        $severity = ErrorSeverity::ERROR;
        $exceptionCode = $exception->getCode();
        if ($exceptionCode >= 500 || $exceptionCode === 0) {
            // If exception code is 0 (common for generic exceptions), treat as ERROR
            // If >= 500, treat as CRITICAL
            $severity = ($exceptionCode >= 500) ? ErrorSeverity::CRITICAL : ErrorSeverity::ERROR;
        }

        // Determine type
        $type = $this->getErrorType($code);

        return new AppError(
            $exception->getMessage(),
            $code,
            $severity,
            $type
        );
    }

    /**
     * Get all error codes that have specific translations
     * @return array Array of error codes
     */
    public static function getKnownErrorCodes(): array
    {
        return array_keys(self::ERROR_CODE_MAPPING);
    }

    /**
     * Check if an error code is known
     * @param string $code Error code to check
     * @return bool True if the error code is known
     */
    public static function isKnownErrorCode(string $code): bool
    {
        return isset(self::ERROR_CODE_MAPPING[$code]);
    }
}
