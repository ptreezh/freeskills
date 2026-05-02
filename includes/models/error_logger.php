<?php
/**
 * ErrorLogger Model
 * Logs errors to JSON file with rotation and locking
 * SOLID Principle: Single Responsibility - only handles error logging
 */
class ErrorLogger
{
    private string $logPath;
    private int $maxLogSize;
    private float $rotationKeepPercent = 0.7; // Keep 70% when rotating

    /**
     * Constructor
     * @param string $logPath Path to the log file
     * @param int $maxLogSize Maximum size in bytes before rotation (default 10MB)
     */
    public function __construct(string $logPath, int $maxLogSize = 10485760)
    {
        $this->logPath = $logPath;
        $this->maxLogSize = $maxLogSize;

        // Ensure directory exists
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Initialize log file if it doesn't exist
        if (!file_exists($logPath)) {
            $this->initializeLogFile();
        }
    }

    /**
     * Log an error with context
     * @param Error $error The error to log
     * @param array $context Additional context information
     */
    public function log(AppError $error, array $context): void
    {
        // Build log entry
        $entry = $error->toArray();
        $entry['context'] = array_merge($entry['context'], $context);

        // Load existing entries
        $entries = $this->loadEntries();

        // Add new entry
        $entries[] = $entry;

        // Check if rotation needed
        $jsonSize = strlen(json_encode($entries));
        if ($jsonSize > $this->maxLogSize) {
            $entries = $this->rotateEntries($entries);
        }

        // Write to file with locking
        $this->writeEntries($entries);
    }

    /**
     * Get statistics about logged errors
     * @return array Statistics array
     */
    public function getStats(): array
    {
        $entries = $this->loadEntries();

        $stats = [
            'total' => count($entries),
            'by_severity' => [],
            'by_type' => []
        ];

        foreach ($entries as $entry) {
            $severity = $entry['severity'];
            $type = $entry['type'];

            if (!isset($stats['by_severity'][$severity])) {
                $stats['by_severity'][$severity] = 0;
            }
            $stats['by_severity'][$severity]++;

            if (!isset($stats['by_type'][$type])) {
                $stats['by_type'][$type] = 0;
            }
            $stats['by_type'][$type]++;
        }

        return $stats;
    }

    /**
     * Get recent log entries
     * @param int $limit Number of entries to return
     * @return array Recent entries (most recent first)
     */
    public function getRecent(int $limit = 50): array
    {
        $entries = $this->loadEntries();

        // Sort by timestamp descending (most recent first)
        usort($entries, function($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        // Return limited entries
        return array_slice($entries, 0, $limit);
    }

    /**
     * Get paginated log entries
     * @param int $page Page number (1-based)
     * @param int $perPage Entries per page
     * @return array Paginated entries
     */
    public function getPaginated(int $page = 1, int $perPage = 50): array
    {
        $entries = $this->loadEntries();
        $total = count($entries);
        $offset = ($page - 1) * $perPage;

        // Sort by timestamp descending
        usort($entries, function($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        $pagedEntries = array_slice($entries, $offset, $perPage);

        return [
            'entries' => $pagedEntries,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int)ceil($total / $perPage)
        ];
    }

    /**
     * Clear all log entries
     */
    public function clear(): void
    {
        $this->writeEntries([]);
    }

    /**
     * Initialize log file with empty array
     */
    private function initializeLogFile(): void
    {
        $this->writeEntries([]);
    }

    /**
     * Load entries from log file
     * @return array Log entries
     */
    private function loadEntries(): array
    {
        if (!file_exists($this->logPath)) {
            return [];
        }

        $content = file_get_contents($this->logPath);
        if ($content === false) {
            return [];
        }

        $entries = json_decode($content, true);
        if (!is_array($entries)) {
            return [];
        }

        return $entries;
    }

    /**
     * Write entries to log file with locking
     * @param array $entries Entries to write
     */
    private function writeEntries(array $entries): void
    {
        $json = json_encode($entries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        // Use LOCK_EX for exclusive lock (prevents concurrent write issues)
        file_put_contents($this->logPath, $json, LOCK_EX);
    }

    /**
     * Rotate entries to reduce size
     * Keeps the most recent entries based on percentage
     * @param array $entries Current entries
     * @return array Rotated entries
     */
    private function rotateEntries(array $entries): array
    {
        // Sort by timestamp (most recent first)
        usort($entries, function($a, $b) {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        // Keep only the most recent entries
        $keepCount = (int)(count($entries) * $this->rotationKeepPercent);
        return array_slice($entries, 0, max($keepCount, 1));
    }

    /**
     * Get log file path
     * @return string
     */
    public function getLogPath(): string
    {
        return $this->logPath;
    }

    /**
     * Get log file size in bytes
     * @return int
     */
    public function getLogSize(): int
    {
        if (!file_exists($this->logPath)) {
            return 0;
        }
        return filesize($this->logPath);
    }
}
