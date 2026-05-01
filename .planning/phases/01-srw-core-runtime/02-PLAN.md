# Plan 02: OpenCode Plugin Integration

**Wave:** 2
**Depends On:** 01 (Hash Chain Core)
**Autonomous:** true

## Objective

Create the OpenCode adapter plugin that intercepts `Skill` tool calls and records them via the hash chain system.

## Tasks

### Task 1: Create OpenCode Adapter Class

<read_first>
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-03: OpenCode plugin via opencode.json)
- C:/Users/Zhang/.config/opencode/opencode.json (current plugin config)
- includes/skill_runtime/HashChain.php (from Plan 01)
- includes/skill_runtime/CallStorage.php (from Plan 01)
</read_first>

<action>
Create file `includes/skill_runtime/adapters/OpenCodeAdapter.php`:

```php
<?php
/**
 * OpenCodeAdapter - Intercepts Skill tool calls in OpenCode
 * Reads from opencode.json config, hooks into Skill invocation
 */
class OpenCodeAdapter
{
    private HashChain $hashChain;
    private CallStorage $storage;
    private array $config;
    private string $platform = 'opencode';

    public function __construct(HashChain $hashChain, CallStorage $storage, array $config = [])
    {
        $this->hashChain = $hashChain;
        $this->storage = $storage;
        $this->config = $config;
    }

    /**
     * Initialize from opencode.json
     * @param string $configPath Path to opencode.json
     * @return self
     */
    public static function fromConfigFile(string $configPath): self
    {
        $config = json_decode(file_get_contents($configPath), true);
        $srwConfig = $config['skill-runtime'] ?? [];

        $hashChain = new HashChain();
        $hashChain->initialize('opencode');

        $storagePath = $srwConfig['record_path'] ?? '.planning/skill-runtime/calls/';
        $storage = new CallStorage($storagePath);

        return new self($hashChain, $storage, $srwConfig);
    }

    /**
     * Intercept a skill call
     * @param string $skillName
     * @param array $input
     * @param mixed $output
     * @return array Call record
     */
    public function interceptCall(string $skillName, array $input, $output): array
    {
        $callId = $this->generateUuid();
        $timestamp = gmdate('c');

        $hashes = $this->hashChain->generateHashes($callId, $input, $output, $timestamp);

        $record = [
            'schema_version' => '1.0',
            'call_id' => $callId,
            'timestamp' => $timestamp,
            'platform' => $this->platform,
            'caller' => [
                'agent_id' => $this->config['agent_id'] ?? 'main',
                'skill_chain' => $this->config['skill_chain'] ?? []
            ],
            'skill' => [
                'name' => $skillName,
                'path' => $this->config['skill_path'] ?? '',
                'version_hash' => $this->config['version_hash'] ?? ''
            ],
            'input' => [
                'hash' => $hashes['input_hash'],
                'compressed' => base64_encode(gzencode(json_encode($input)))
            ],
            'output' => [
                'hash' => $hashes['output_hash'],
                'signature' => $hashes['signature']
            ],
            'prev_hash' => $hashes['prev_hash'],
            'chain_valid' => true,
            'extensions' => []
        ];

        $this->storage->save($callId, $record);
        return $record;
    }

    /**
     * Generate UUID v4
     * @return string
     */
    private function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
```

Create directory `includes/skill_runtime/adapters/` if not exists.
</action>

<acceptance_criteria>
- `includes/skill_runtime/adapters/OpenCodeAdapter.php` exists
- Class `OpenCodeAdapter` has methods: `__construct()`, `fromConfigFile()`, `interceptCall()`, `generateUuid()`
- `fromConfigFile()` reads from `opencode.json` and initializes HashChain with `initialize('opencode')`
- `interceptCall()` returns array matching schema v1.0 (verifiable with `jq '.schema_version' .planning/skill-runtime/calls/*.json`)
- `generateUuid()` returns valid UUID v4 format (32 hex chars + 4 hyphens)
- File ends with `?>`
</acceptance_criteria>

### Task 2: Update opencode.json with SRW Plugin Config

<read_first>
- C:/Users/Zhang/.config/opencode/opencode.json (current config)
- .planning/phases/01-srw-core-runtime/01-CONTEXT.md (D-03: OpenCode plugin)
- docs/plans/2026-05-01-skill-runtime-wrapper-design.md §9.3 (opencode.json config example)
</read_first>

<action>
Read `C:/Users/Zhang/.config/opencode/opencode.json` and add SRW plugin configuration:

Add to the `"plugins"` array: `"skill-runtime-wrapper"`

Add new key at root level:
```json
"skill-runtime": {
  "enabled": true,
  "record_path": ".planning/skill-runtime/calls/",
  "hash_chain": true,
  "signature": true,
  "replay": true
}
```

Use PHP to update (preserve existing config):
```php
$configPath = 'C:/Users/Zhang/.config/opencode/opencode.json';
$config = json_decode(file_get_contents($configPath), true);

// Add plugin if not present
if (!in_array('skill-runtime-wrapper', $config['plugins'] ?? [])) {
    $config['plugins'][] = 'skill-runtime-wrapper';
}

// Add skill-runtime config
$config['skill-runtime'] = [
    'enabled' => true,
    'record_path' => '.planning/skill-runtime/calls/',
    'hash_chain' => true,
    'signature' => true,
    'replay' => true
];

file_put_contents($configPath, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
```
</action>

<acceptance_criteria>
- `C:/Users/Zhang/.config/opencode/opencode.json` contains `"skill-runtime-wrapper"` in `plugins` array
- `opencode.json` has `"skill-runtime"` object with keys: `enabled`, `record_path`, `hash_chain`, `signature`, `replay`
- JSON is valid (verifiable: `php -r "json_decode(file_get_contents('C:/Users/Zhang/.config/opencode/opencode.json')); echo json_last_error() ? 'invalid' : 'valid';"`)
- `record_path` value is `.planning/skill-runtime/calls/`
</acceptance_criteria>

## Verification

- [ ] `OpenCodeAdapter::interceptCall()` creates valid call record (schema v1.0)
- [ ] Call record saved to `.planning/skill-runtime/calls/{call_id}.json`
- [ ] `opencode.json` updated with plugin config
- [ ] Hash chain links correctly (prev_hash matches previous record's hash)

## Requirements Addressed

- SRW-01 (transparent middleware)
- SRW-02 (UUID v4 call_id)
- ADPT-01 (OpenCode adapter)
- INTEG-05 (oh-my-opencode integration)
