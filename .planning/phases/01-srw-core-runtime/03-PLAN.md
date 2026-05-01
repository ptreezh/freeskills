# Plan 03: UUID Generation, Migration & Robustness

**Wave:** 2
**Depends On:** 01 (Hash Chain Core)
**Autonomous:** true

## Objective

Implement UUID v4 generation utility, schema migration framework, and robustness mechanisms (chain break handling, error recovery).

## Tasks

### Task 1: Create UUID Utility

<read_first>
- includes/skill_runtime/adapters/OpenCodeAdapter.php (Plan 02 - has generateUuid() inline)
- .planning/codebase/STACK.md (PHP 8.2, built-in functions)
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-05: error handling)
</read_first>

<action>
Create file `includes/skill_runtime/Utils.php`:

```php
<?php
/**
 * Utils - Common utility functions for SRW
 */
class SRW_Utils
{
    /**
     * Generate UUID v4
     * @return string UUID v4 format
     */
    public static function generateUuid(): string
    {
        // Try ext-uuid if available
        if (function_exists('uuid_create')) {
            return uuid_create(UUID_TYPE_RANDOM);
        }

        // Fallback: RFC 4122 v4 compliant
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // version 4
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // variant 10
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Calculate SHA-256 hash
     * @param mixed $data Data to hash
     * @return string Hex hash
     */
    public static function sha256($data): string
    {
        if (is_array($data) || is_object($data)) {
            $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        } elseif (!is_string($data)) {
            $data = (string) $data;
        }
        return hash('sha256', $data);
    }

    /**
     * Safe JSON encode (handles UTF-8)
     * @param mixed $data
     * @return string JSON string
     */
    public static function jsonEncode($data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Safe JSON decode
     * @param string $json
     * @return array|null
     */
    public static function jsonDecode(string $json): ?array
    {
        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }
}
```

Then refactor `OpenCodeAdapter::generateUuid()` to use `SRW_Utils::generateUuid()`.
</action>

<acceptance_criteria>
- `includes/skill_runtime/Utils.php` exists
- Class `SRW_Utils` has static methods: `generateUuid()`, `sha256()`, `jsonEncode()`, `jsonDecode()`
- `generateUuid()` returns valid UUID v4 (verifiable with regex: `/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i`)
- `sha256()` uses PHP built-in `hash('sha256', ...)` 
- `jsonEncode()` uses `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE`
- File ends with `?>`
</acceptance_criteria>

### Task 2: Create Schema Migration Framework

<read_first>
- .planning/skill-runtime/schema/call-record-v1.json (from Plan 01)
- docs/plans/2026-05-01-skill-runtime-wrapper-design.md §5.1 (versioning)
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-05: storage optimization)
</read_first>

<action>
Create file `includes/skill_runtime/Migration.php`:

```php
<?php
/**
 * Migration - Schema version migration for call records
 * Handles v1.0 → v2.0 upgrades
 */
class Migration
{
    private string $callsPath;

    public function __construct(string $callsPath = '.planning/skill-runtime/calls/')
    {
        $this->callsPath = rtrim($callsPath, '/') . '/';
    }

    /**
     * Run all pending migrations
     * @return array{migrated: int, errors: string[]}
     */
    public function run(): array
    {
        $result = ['migrated' => 0, 'errors' => []];

        $files = glob($this->callsPath . '*.json');
        foreach ($files as $file) {
            try {
                $record = json_decode(file_get_contents($file), true);
                if (!is_array($record)) {
                    $result['errors'][] = "Invalid JSON in $file";
                    continue;
                }

                $version = $record['schema_version'] ?? '1.0';
                
                if ($version === '1.0') {
                    $migrated = $this->migrateV1ToV2($record);
                    if ($migrated) {
                        file_put_contents($file, json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                        $result['migrated']++;
                    }
                }
            } catch (Exception $e) {
                $result['errors'][] = "Error processing $file: " . $e->getMessage();
            }
        }

        return $result;
    }

    /**
     * Migrate v1.0 → v2.0
     * @param array &$record
     * @return bool True if modified
     */
    private function migrateV1ToV2(array &$record): bool
    {
        $modified = false;

        // Example: Add new field in v2.0
        if (!isset($record['migrated_at'])) {
            $record['migrated_at'] = gmdate('c');
            $record['schema_version'] = '2.0';
            $modified = true;
        }

        return $modified;
    }

    /**
     * Get migration script path
     * @param string $fromVersion
     * @param string $toVersion
     * @return string
     */
    public static function getScriptPath(string $fromVersion, string $toVersion): string
    {
        $scriptName = "v{$fromVersion}_to_v{$toVersion}.php";
        return '.planning/skill-runtime/migrations/' . $scriptName;
    }
}
```

Create directory `.planning/skill-runtime/migrations/` for future migration scripts.
</action>

<acceptance_criteria>
- `includes/skill_runtime/Migration.php` exists
- Class `Migration` has methods: `__construct()`, `run()`, `migrateV1ToV2()`, `getScriptPath()`
- `run()` returns array with keys `migrated` (int) and `errors` (array)
- Migration scans `.planning/skill-runtime/calls/*.json`
- `getScriptPath('1.0', '2.0')` returns `.planning/skill-runtime/migrations/v1.0_to_v2.0.php`
- File ends with `?>`
</acceptance_criteria>

### Task 3: Implement Robustness & Error Handling

<read_first>
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-05: error handling, corruption strategy)
- includes/error_handler.php (existing error handling pattern)
- .planning/codebase/CONVENTIONS.md (error handling: ErrorHandler, AppError)
</read_first>

<action>
Create file `includes/skill_runtime/ErrorHandler.php`:

```php
<?php
/**
 * SRW_ErrorHandler - Handles SRW-specific errors
 * Implements degradation strategy (chain break → mark invalid, preserve for analysis)
 */
class SRW_ErrorHandler
{
    private string $logPath;
    private bool $degradedMode = false;

    public function __construct(string $logPath = 'logs/skill-runtime.log')
    {
        $this->logPath = $logPath;
        $dir = dirname($logPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    /**
     * Handle corrupted record
     * @param string $callId
     * @param string $reason
     * @param array|null $record Record to mark (passed by reference)
     * @return void
     */
    public function handleCorruptedRecord(string $callId, string $reason, ?array &$record = null): void
    {
        $this->log("CORRUPTED", "call_id=$callId reason=$reason");

        if ($record !== null) {
            $record['chain_valid'] = false;
            $record['corruption_reason'] = $reason;
            $record['corruption_detected_at'] = gmdate('c');
        }

        // Enter degraded mode if too many corruptions
        // (configurable threshold, default: 10)
        $this->checkDegradedMode();
    }

    /**
     * Handle chain break
     * @param string $callId
     * @param string $expectedHash
     * @param string $actualHash
     * @param array|null $record
     * @return void
     */
    public function handleChainBreak(string $callId, string $expectedHash, string $actualHash, ?array &$record = null): void
    {
        $this->log("CHAIN_BREAK", "call_id=$callId expected=$expectedHash actual=$actualHash");

        if ($record !== null) {
            $record['chain_valid'] = false;
            $record['chain_break'] = [
                'expected_prev_hash' => $expectedHash,
                'actual_prev_hash' => $actualHash,
                'detected_at' => gmdate('c')
            ];
        }
    }

    /**
     * Log SRW event
     * @param string $level CORRUPTED|CHAIN_BREAK|ERROR|INFO
     * @param string $message
     * @return void
     */
    private function log(string $level, string $message): void
    {
        $line = sprintf("[%s] [%s] %s\n", gmdate('c'), $level, $message);
        file_put_contents($this->logPath, $line, FILE_APPEND);
    }

    /**
     * Check if should enter degraded mode
     * @return void
     */
    private function checkDegradedMode(): void
    {
        // Count recent corruptions (last 100 lines)
        if (!file_exists($this->logPath)) {
            return;
        }
        $lines = file($this->logPath);
        $recentCorruptions = 0;
        foreach (array_slice($lines, -100) as $line) {
            if (strpos($line, '[CORRUPTED]') !== false) {
                $recentCorruptions++;
            }
        }

        if ($recentCorruptions >= 10) {
            $this->degradedMode = true;
            $this->log('INFO', 'ENTERING DEGRADED MODE - too many corruptions');
        }
    }

    /**
     * Check if in degraded mode
     * @return bool
     */
    public function isDegraded(): bool
    {
        return $this->degradedMode;
    }
}
```

Also create `logs/` directory if not exists (for skill-runtime.log).
</action>

<acceptance_criteria>
- `includes/skill_runtime/ErrorHandler.php` exists
- Class `SRW_ErrorHandler` has methods: `__construct()`, `handleCorruptedRecord()`, `handleChainBreak()`, `log()`, `checkDegradedMode()`, `isDegraded()`
- `handleCorruptedRecord()` sets `chain_valid: false` and adds `corruption_reason` field
- `handleChainBreak()` sets `chain_valid: false` and adds `chain_break` object
- Log file created at `logs/skill-runtime.log` (verifiable: `file_exists('logs/skill-runtime.log')`)
- `isDegraded()` returns boolean
- File ends with `?>`
</acceptance_criteria>

## Verification

- [ ] `SRW_Utils::generateUuid()` produces valid UUID v4 (test with preg_match)
- [ ] `Migration::run()` correctly migrates records (test with sample v1.0 record)
- [ ] `SRW_ErrorHandler::handleCorruptedRecord()` marks record as `chain_valid: false`
- [ ] `SRW_ErrorHandler::handleChainBreak()` adds `chain_break` object to record
- [ ] Log file `logs/skill-runtime.log` receives entries

## Requirements Addressed

- SRW-03 (hash chain - robustness)
- DATA-02 (schema versioning with migration)
- ROBUST-01 (degradation strategy: chain break → mark invalid)
- D-05 from CONTEXT.md (error handling decisions)
