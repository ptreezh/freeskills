<?php
/**
 * AppError Model
 * Represents an application error in the system
 * SOLID Principle: Single Responsibility - only stores error data
 *
 * Note: Named AppError to avoid conflict with PHP's built-in Error class
 */
class AppError
{
    private string $message;
    private string $code;
    private string $severity;
    private string $type;
    private int $timestamp;
    private array $context;

    public function __construct(
        string $message,
        string $code,
        string $severity,
        string $type,
        array $context = []
    ) {
        $this->message = $message;
        $this->code = $code;
        $this->severity = $severity;
        $this->type = $type;
        $this->timestamp = time();
        $this->context = $context;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function setContext(array $context): void
    {
        $this->context = $context;
    }

    /**
     * Compare severity levels
     */
    public function isMoreSevereThan(AppError $other): bool
    {
        return ErrorSeverity::getWeight($this->severity) > ErrorSeverity::getWeight($other->severity);
    }

    /**
     * Convert to array for serialization
     */
    public function toArray(): array
    {
        return [
            'message' => $this->message,
            'code' => $this->code,
            'severity' => $this->severity,
            'type' => $this->type,
            'timestamp' => $this->timestamp,
            'context' => $this->context
        ];
    }
}
