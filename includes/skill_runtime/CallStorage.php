<?php
/**
 * CallStorage - Handles writing/reading call records to JSON files
 * Storage location: .planning/skill-runtime/calls/{call_id}.json
 */
class CallStorage
{
    private string $basePath;

    public function __construct(string $basePath = '.planning/skill-runtime/calls/')
    {
        $this->basePath = rtrim($basePath, '/') . '/';
        if (!is_dir($this->basePath)) {
            mkdir($this->basePath, 0755, true);
        }
    }

    /**
     * Save a call record
     * @param string $callId UUID v4
     * @param array $record Call record data
     * @return bool Success
     */
    public function save(string $callId, array $record): bool
    {
        $filePath = $this->basePath . $callId . '.json';
        $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        return file_put_contents($filePath, $json) !== false;
    }

    /**
     * Load a call record
     * @param string $callId UUID v4
     * @return array|null Record or null if not found
     */
    public function load(string $callId): ?array
    {
        $filePath = $this->basePath . $callId . '.json';
        if (!file_exists($filePath)) {
            return null;
        }
        $data = json_decode(file_get_contents($filePath), true);
        return is_array($data) ? $data : null;
    }

    /**
     * Get all call IDs (for chain traversal)
     * @return array Array of call_id strings
     */
    public function getAllCallIds(): array
    {
        $files = glob($this->basePath . '*.json');
        return array_map(fn($f) => basename($f, '.json'), $files);
    }

    /**
     * Check if a call record exists
     * @param string $callId
     * @return bool
     */
    public function exists(string $callId): bool
    {
        return file_exists($this->basePath . $callId . '.json');
    }
}
?>
