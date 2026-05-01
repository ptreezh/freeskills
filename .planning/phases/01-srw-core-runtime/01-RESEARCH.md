# Phase 1: SRW Core Runtime - Research

**Researched:** 2026-05-01
**Status:** Complete

## Technical Approach

### Hash Chain Implementation

**PHP SHA-256:** Use built-in `hash('sha256', $data)` function — no external dependencies required.

**Chain Structure:**
```php
$record = [
    'schema_version' => '1.0',
    'call_id' => $uuid,
    'prev_hash' => $previousHash,
    'input_hash' => hash('sha256', json_encode($input)),
    'output' => $output,
    'output_hash' => hash('sha256', json_encode($output)),
    'timestamp' => gmdate('c'),
    'signature' => hash('sha256', $call_id . $prev_hash . $input_hash . json_encode($output) . $timestamp)
];
```

**Genesis Block:** First record uses `prev_hash: "genesis-opencode-2026-05-01"`

### Storage Layer

**Location:** `.planning/skill-runtime/calls/{call_id}.json`

**Pattern (from existing codebase):**
```php
// Reading
$data = json_decode(file_get_contents($path), true);

// Writing (follow existing pattern from data/sessions.json)
file_put_contents(
    $path,
    json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);
```

**Directory Creation:** Use `mkdir($dir, 0755, true)` with error checking.

### OpenCode Plugin Integration

**Config Location:** `C:/Users/Zhang/.config/opencode/opencode.json`

**Plugin Structure:**
```json
{
  "plugins": ["skill-runtime-wrapper"],
  "skill-runtime": {
    "enabled": true,
    "record_path": ".planning/skill-runtime/calls/",
    "hash_chain": true,
    "signature": true
  }
}
```

**Interception Point:** Hook into `Skill` tool invocation — between tool call and SKILL.md reading.

### UUID Generation

**PHP 8.2+:** Use `uuid_create(UUID_TYPE_RANDOM)` if ext-uuid available, otherwise:
```php
function generate_uuid(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}
```

### Error Handling

**Follow Pattern:** Use `includes/error_handler.php` — `ErrorFormatter` for consistent responses.

**Corruption Strategy (D-05):**
- Detect invalid JSON → mark `chain_valid: false`
- Log to `logs/skill-runtime.log`
- Continue recording (degraded mode) — preserve for analysis

### File Locking for Concurrency

**Challenge:** Multiple subagents calling skills simultaneously (ROBUST-04).

**Solution:** Use `flock()` for file writes:
```php
$fp = fopen($file, 'c');
if (flock($fp, LOCK_EX)) {
    fwrite($fp, $content);
    flock($fp, LOCK_UN);
}
fclose($fp);
```

## Existing Code Patterns

### Hash/Signature Examples
- None in current codebase (new functionality)

### JSON Storage Examples
- `includes/auth.php` — reads/writes `data/sessions.json`
- `includes/skill_ranking.php` — reads `data/skills.json`
- Pattern: `json_decode(file_get_contents(...), true)`

### Config Loading Examples
- `config.php` — defines constants (`TEMPLATE_ENGINE`, etc.)
- `includes/i18n.php` — reads from `config.php`

### Error Handling Examples
- `includes/error_handler.php` — `ErrorHandler`, `ErrorFormatter`, `AppError`

## Dependencies

**PHP Extensions Required:**
- `json` (built-in)
- `hash` (built-in)
- `fileinfo` (built-in)

**No Additional Packages Required** — aligns with project's "database-free, minimal dependencies" philosophy.

## Risks & Mitigations

| Risk | Impact | Mitigation |
|------|--------|------------|
| Hash chain breaks (corrupted record) | Loss of integrity verification | Mark `chain_valid: false`, preserve for analysis |
| Concurrent writes (multiple subagents) | Data corruption | File locking with `flock()` |
| >10,000 records performance | Slow reads/writes | Phase 7 handles archiving (DATA-05) |
| OpenCode plugin API changes | Interception fails | Adapter pattern (Phase 5) isolates platform-specific code |

## Validation Strategy

**Dimension 8 (Nyquist Validation):**
- Hash chain integrity: Traverse from genesis to latest, verify each `prev_hash`
- Signature verification: Recalculate SHA-256 and compare
- Storage: Each record independently verifiable via JSON schema v1.0

**Test Approach:**
1. Unit: Hash generation, signature creation, UUID generation
2. Integration: Full call → record → verify cycle
3. Stress: 100+ concurrent writes (Phase 7)

## References

- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §2 — Hash chain design
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §4.1 — Unified call record format
- `.planning/codebase/CONVENTIONS.md` — PHP coding standards
- `.planning/codebase/STACK.md` — PHP 8.2, JSON storage patterns
