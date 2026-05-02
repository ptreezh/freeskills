<?php
/**
 * Error Severity Levels
 * KISS Principle: Simple class constants for severity levels
 */
class ErrorSeverity
{
    const INFO = 'INFO';
    const WARNING = 'WARNING';
    const ERROR = 'ERROR';
    const CRITICAL = 'CRITICAL';

    /**
     * Get severity weight for comparison
     */
    public static function getWeight(string $severity): int
    {
        $weights = [
            self::INFO => 1,
            self::WARNING => 2,
            self::ERROR => 3,
            self::CRITICAL => 4
        ];
        return $weights[$severity] ?? 0;
    }
}
