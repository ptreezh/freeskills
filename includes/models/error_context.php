<?php
/**
 * Error Context Model
 * Captures contextual information when an error occurs
 * SOLID Principle: Single Responsibility - only manages context data
 */
class ErrorContext
{
    private array $data = [];

    public function setUserId(string $userId): void
    {
        $this->data['user_id'] = $userId;
    }

    public function setUri(string $uri): void
    {
        $this->data['uri'] = $uri;
    }

    public function setMethod(string $method): void
    {
        $this->data['method'] = $method;
    }

    public function setIp(string $ip): void
    {
        $this->data['ip'] = $ip;
    }

    public function setMetadata(array $metadata): void
    {
        $this->data['metadata'] = $metadata;
    }

    public function toArray(): array
    {
        return $this->data;
    }
}
