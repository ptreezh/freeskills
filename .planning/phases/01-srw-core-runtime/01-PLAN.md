# Plan 01: Call Record Schema & Hash Chain Core

**Wave:** 1
**Depends On:** None
**Autonomous:** true

## Objective

Define the unified call record schema v1.0 and implement the hash chain core logic (SHA-256 hashing, chain linking, genesis block).

## Tasks

### Task 1: Define Call Record Schema v1.0

<read_first>
- docs/plans/2026-05-01-skill-runtime-wrapper-design.md §4.1 (unified call record format)
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-01: SHA-256, D-02: JSON storage)
- .planning/codebase/CONVENTIONS.md (PHP coding standards, JSON_PRETTY_PRINT pattern)
</read_first>

<action>
Create file `.planning/skill-runtime/schema/call-record-v1.json` with JSON Schema defining the call record structure:

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "SRW Call Record v1.0",
  "type": "object",
  "required": ["schema_version", "call_id", "timestamp", "platform", "skill", "input", "output", "prev_hash", "signature", "chain_valid"],
  "properties": {
    "schema_version": {"type": "string", "enum": ["1.0"]},
    "call_id": {"type": "string", "format": "uuid"},
    "timestamp": {"type": "string", "format": "date-time"},
    "platform": {"type": "string", "enum": ["opencode", "claude-code", "cursor", "windsurf"]},
    "caller": {
      "type": "object",
      "properties": {
        "agent_id": {"type": "string"},
        "skill_chain": {"type": "array", "items": {"type": "string"}}
      }
    },
    "skill": {
      "type": "object",
      "required": ["name"],
      "properties": {
        "name": {"type": "string"},
        "path": {"type": "string"},
        "version_hash": {"type": "string"}
      }
    },
    "input": {
      "type": "object",
      "properties": {
        "hash": {"type": "string", "pattern": "^[a-f0-9]{64}$"},
        "compressed": {"type": "string"}
      }
    },
    "output": {
      "type": "object",
      "properties": {
        "hash": {"type": "string", "pattern": "^[a-f0-9]{64}$"},
        "signature": {"type": "string", "pattern": "^[a-f0-9]{64}$"}
      }
    },
    "prev_hash": {"type": "string", "pattern": "^[a-f0-9]{64}$"},
    "chain_valid": {"type": "boolean"},
    "extensions": {"type": "object"}
  }
}
```

Create directory `.planning/skill-runtime/schema/` if not exists.
</action>

<acceptance_criteria>
- `.planning/skill-runtime/schema/call-record-v1.json` exists
- Schema validates required fields: schema_version, call_id, timestamp, platform, skill, input, output, prev_hash, signature, chain_valid
- Schema enforces SHA-256 pattern: `^[a-f0-9]{64}$` for hash fields
- JSON file is valid JSON (verifiable with `php -r "json_decode(file_get_contents('.planning/skill-runtime/schema/call-record-v1.json')); echo json_last_error() ? 'invalid' : 'valid';"`)
</acceptance_criteria>

### Task 2: Implement Hash Chain Core Class

<read_first>
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-01: SHA-256, D-05: Signature Structure)
- .planning/codebase/CONVENTIONS.md (PHP class naming: PascalCase, docblocks)
- .planning/codebase/STACK.md (PHP 8.2, built-in functions)
</read_first>

<action>
Create file `includes/skill_runtime/HashChain.php`:

```php
<?php
/**
 * HashChain - Core hash chain logic for SRW
 * Handles SHA-256 hashing, chain linking, signature generation
 */
class HashChain
{
    private string $genesisPrefix = 'genesis-';
    private ?string $lastCallId = null;
    private ?string $lastHash = null;

    /**
     * Initialize hash chain (genesis block)
     * @param string $platform Platform name (opencode, claude-code, etc.)
     * @return string Genesis hash
     */
    public function initialize(string $platform): string
    {
        $this->lastHash = hash('sha256', $this->genesisPrefix . $platform . '-' . date('Y-m-d'));
        $this->lastCallId = null;
        return $this->lastHash;
    }

    /**
     * Generate call record hash chain values
     * @param string $callId UUID v4
     * @param array $input Input parameters
     * @param mixed $output Output data
     * @param string $timestamp ISO8601 timestamp
     * @return array{prev_hash: string, input_hash: string, output_hash: string, signature: string}
     */
    public function generateHashes(string $callId, array $input, $output, string $timestamp): array
    {
        $inputHash = hash('sha256', json_encode($input, JSON_UNESCAPED_UNICODE));
        $outputHash = hash('sha256', json_encode($output, JSON_UNESCAPED_UNICODE));
        $prevHash = $this->lastHash ?? hash('sha256', $this->genesisPrefix . 'opencode-' . date('Y-m-d'));

        $signature = hash('sha256', $callId . $prevHash . $inputHash . json_encode($output) . $timestamp);

        $this->lastCallId = $callId;
        $this->lastHash = hash('sha256', $callId . $prevHash . $inputHash . $outputHash . $timestamp);

        return [
            'prev_hash' => $prevHash,
            'input_hash' => $inputHash,
            'output_hash' => $outputHash,
            'signature' => $signature
        ];
    }

    /**
     * Verify a call record's integrity
     * @param array $record The call record to verify
     * @param string|null $expectedPrevHash Expected previous hash
     * @return bool True if valid
     */
    public function verifyRecord(array $record, ?string $expectedPrevHash): bool
    {
        // Verify prev_hash matches expected
        if ($expectedPrevHash !== null && ($record['prev_hash'] ?? '') !== $expectedPrevHash) {
            return false;
        }

        // Verify signature
        $expectedSig = hash('sha256',
            ($record['call_id'] ?? '') .
            ($record['prev_hash'] ?? '') .
            ($record['input']['hash'] ?? '') .
            json_encode($record['output'] ?? '') .
            ($record['timestamp'] ?? '')
        );

        return hash_equals($expectedSig, $record['output']['signature'] ?? '');
    }
}
```

Create directory `includes/skill_runtime/` if not exists.
</action>

<acceptance_criteria>
- `includes/skill_runtime/HashChain.php` exists
- Class `HashChain` has methods: `initialize()`, `generateHashes()`, `verifyRecord()`
- `generateHashes()` returns array with keys: prev_hash, input_hash, output_hash, signature
- `verifyRecord()` returns boolean
- File uses PHP docblocks for class and methods
- File ends with `?>` (follow existing pattern in includes/)
- Can be loaded with `require_once 'includes/skill_runtime/HashChain.php';`
</acceptance_criteria>

### Task 3: Create Call Record Storage Class

<read_first>
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-02: JSON files in `.planning/skill-runtime/calls/`)
- .planning/codebase/CONVENTIONS.md (JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE pattern)
- includes/auth.php (reads/writes data/sessions.json - follow pattern)
</read_first>

<action>
Create file `includes/skill_runtime/CallStorage.php`:

```php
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
```

Follow existing pattern from `includes/auth.php`: use `json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)` for writing.
</action>

<acceptance_criteria>
- `includes/skill_runtime/CallStorage.php` exists
- Class `CallStorage` has methods: `__construct()`, `save()`, `load()`, `getAllCallIds()`, `exists()`
- `save()` writes to `.planning/skill-runtime/calls/{call_id}.json`
- `save()` uses `JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE` flag
- `load()` returns `array` or `null`
- Directory creation in constructor: `.planning/skill-runtime/calls/` created if not exists
- File ends with `?>`
</acceptance_criteria>

## Verification

- [ ] Schema file `.planning/skill-runtime/schema/call-record-v1.json` is valid JSON
- [ ] `HashChain::generateHashes()` produces correct SHA-256 hashes
- [ ] `HashChain::verifyRecord()` correctly validates signatures
- [ ] `CallStorage::save()` writes readable JSON to `.planning/skill-runtime/calls/`
- [ ] `CallStorage::load()` correctly reads back saved records

## Requirements Addressed

- SRW-03 (hash chain)
- SRW-04 (SHA-256 signature)
- SRW-05 (storage in calls/{call_id}.json)
- DATA-01 (schema v1.0)
