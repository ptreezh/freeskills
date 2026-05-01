# Research: Phase 02 — OpenCode Adapter for SRW

**Date:** 2026-05-01  
**Phase:** 02-opencode-adapter  
**Status:** Complete — ready for planning  

---

## 1. OpenCode Plugin Architecture

### 1.1 Plugin Loading Mechanism

Plugins are loaded by OpenCode at startup from `opencode.json`'s `"plugin"` array:

```json
{
  "plugin": ["oh-my-opencode", "skill-runtime-wrapper"]
}
```

**Load order (highest priority first):**
1. Project plugin directory (`.opencode/plugins/`)
2. Local `opencode.json` plugins
3. Global plugin directory (`~/.config/opencode/plugins/`)
4. Global `opencode.json` plugins

Plugins can be npm packages or local JS/TS files. Local plugins are loaded directly; npm packages are auto-installed via `Bun` into `~/.cache/opencode/node_modules/`.

**Plugin shape** — a plugin exports a function (default or named) that receives `PluginInput` context and returns a hooks object:

```ts
import { Plugin } from "@opencode-ai/plugin";

export const SkillRuntimeWrapper: Plugin = async (ctx) => {
  return {
    "tool.execute.before": async (input, output) => { /* ... */ },
    "tool.execute.after": async (input, output) => { /* ... */ },
    event: async ({ event }) => { /* ... */ },
  };
};
```

### 1.2 Plugin Context (`PluginInput`)

The plugin initialization function receives:

| Field | Type | Description |
|-------|------|-------------|
| `client` | `OpencodeClient` | SDK client for API access |
| `project` | `string` | Project identifier |
| `worktree` | `string` | Git worktree root path |
| `directory` | `string` | Project directory path |
| `serverUrl` | `URL` | OpenCode server URL |
| `$` | `Bun.$` | Bun shell for command execution |

### 1.3 Relevant Hook Events

| Hook | Triggered When | Input Fields | Output Fields |
|------|----------------|---------------|---------------|
| `tool.execute.before` | Before every tool execution | `tool`, `sessionID`, `callID`, `args` | `args` (mutable) |
| `tool.execute.after` | After every tool execution | `tool`, `sessionID`, `callID`, `args` | `title`, `output`, `metadata` (mutable) |
| `event` | All system events | `event` (type + properties) | N/A (observer) |

**Critical:** As of commit `56ad2db` (Feb 2026), `tool.execute.after` now receives `args` in its input, and `tool.execute.before` can mutate `output.args` to replace tool arguments (PR #20053).

---

## 2. Intercepting the `skill` Tool

### 2.1 Identifying Skill Tool Calls

The `skill` tool is a native OpenCode tool. It is called with:

```ts
skill({ name: "skill-name" })
```

**Hook input for skill tool:**
```ts
// tool.execute.before / tool.execute.after input:
{
  tool: "skill",          // <-- check this to intercept only skill calls
  sessionID: "ses_...",
  callID: "toolu_...",
  args: { name: "skill-name" }  // skill name argument
}
```

**Interception pattern:**
```ts
"tool.execute.before": async (input, output) => {
  if (input.tool !== "skill") return;
  const skillName = input.args.name;
  // Capture input, compute input_hash, store for after hook
  output.args._srw_input_captured = { skillName, timestamp: Date.now() };
},

"tool.execute.after": async (input, output) => {
  if (input.tool !== "skill") return;
  const skillName = input.args.name;
  const resultOutput = output.output; // string output from skill load
  // Generate call record with input_hash, output_hash, prev_hash, signature
};
```

### 2.2 Capturing Input and Output

**Input capture (before hook):**
- `input.args` contains the skill name and any other arguments
- Compute `input_hash = SHA256(JSON.stringify(input.args))`

**Output capture (after hook):**
- `output.output` — string content returned to the agent (the skill content)
- `output.metadata` — additional metadata (use this to store SRW data)
- For MCP tools, `output.content` may be raw `{type, text}[]` array (see Issue #21145 — fixed in PR #21147, April 2026)

**Important:** MCP tool output format differs. For native tools like `skill`, `output.output` is reliably a string.

---

## 3. OpenCode Configuration: Reading `opencode.json`

### 3.1 Config Location

The active `opencode.json` is at: `C:/Users/Zhang/.config/opencode/opencode.json`

Current content:
```json
{
  "$schema": "https://opencode.ai/config.json",
  "mcp": { "gbrain": { "type": "local", "command": [...] } },
  "plugin": ["oh-my-opencode", "skill-runtime-wrapper"]
}
```

### 3.2 Reading Config at Plugin Runtime

**Method A: Via SDK client (recommended)**
```ts
export const SkillRuntimeWrapper = async ({ client, directory }) => {
  const config = await client.config.get();
  // config contains the merged config from all sources
  const srwConfig = config["skill-runtime"] || {};
  // srwConfig.enabled, srwConfig.record_path, etc.
};
```

**Method B: Direct file read**
```ts
import fs from 'fs';
import path from 'path';

const configPath = path.join(homeDir, '.config/opencode/opencode.json');
const config = JSON.parse(fs.readFileSync(configPath, 'utf8'));
```

**Method C: Plugin-specific config via `.opencode/plugin.json`** (per oh-my-opencode pattern):
```json
{
  "skill-runtime-wrapper": {
    "enabled": true,
    "record_path": ".planning/skill-runtime/calls/",
    "hash_chain": true
  }
}
```

### 3.3 Recommended Config Schema for SRW

Add to `opencode.json` under a top-level key:
```json
{
  "plugin": ["skill-runtime-wrapper"],
  "skill-runtime": {
    "enabled": true,
    "record_path": ".planning/skill-runtime/calls/",
    "hash_chain": true,
    "replay": true,
    "genesis_hash": "genesis-opencode-2026-05-01"
  }
}
```

---

## 4. Hash Chain Maintenance

### 4.1 Chain Structure

Each call record contains:
- `call_id`: UUID v4, unique per invocation
- `prev_hash`: SHA-256 hash of the previous call record (or genesis hash for first call)
- `input_hash`: SHA-256 of the input arguments
- `output_hash`: SHA-256 of the output
- `signature`: SHA-256(call_id + prev_hash + input_hash + output_hash + timestamp)

### 4.2 Reading Previous Call Record

**Storage location:** `.planning/skill-runtime/calls/` (relative to project directory)

**To get `prev_hash`:**
1. Read all files in the calls directory
2. Sort by file modification time (or by reading a `latest.json` pointer file)
3. Parse the most recent call record
4. Compute its hash: `SHA256(JSON.stringify(record))`
5. Use that as `prev_hash` for the new call

**Optimization — pointer file approach:**
Maintain `.planning/skill-runtime/latest_call_id.txt` with the most recent `call_id`. This avoids directory scanning.

```ts
// Get prev_hash
let prevHash = "genesis-opencode-2026-05-01"; // default genesis
const latestPath = path.join(worktree, '.planning/skill-runtime/latest_call_id.txt');
if (fs.existsSync(latestPath)) {
  const latestId = fs.readFileSync(latestPath, 'utf8').trim();
  const prevRecordPath = path.join(worktree, '.planning/skill-runtime/calls', `${latestId}.json`);
  if (fs.existsSync(prevRecordPath)) {
    const prevRecord = JSON.parse(fs.readFileSync(prevRecordPath, 'utf8'));
    prevHash = computeHash(prevRecord);
  }
}
```

### 4.3 Hash Computation in Bun/Node

```ts
// UUID v4 generation
const callId = Bun.randomUUID(); // Bun built-in, or use crypto.randomUUID()

// SHA-256 hash
function sha256(data: string): string {
  const hasher = new Bun.CryptoHasher("sha-256");
  hasher.update(data);
  return hasher.digest("hex");
}

function computeHash(record: object): string {
  return sha256(JSON.stringify(record));
}
```

---

## 5. Call Record Generation

### 5.1 Unified Call Record Schema (from Design Doc §4.2)

```json
{
  "schema_version": "1.0",
  "call_id": "uuid-v4",
  "timestamp": "2026-05-01T08:30:00.000Z",
  "platform": "opencode",
  "caller": {
    "agent_id": "main|subagent-xxx",
    "skill_chain": ["gsd-map-codebase", "gsd-codebase-mapper"]
  },
  "skill": {
    "name": "gsd-codebase-mapper",
    "path": "/path/to/SKILL.md",
    "version_hash": "sha256 of SKILL.md content"
  },
  "input": {
    "hash": "sha256 of input JSON",
    "compressed": "base64 gzip of input"
  },
  "output": {
    "hash": "sha256 of output",
    "signature": "SHA256(call_id + prev_hash + input_hash + output + timestamp)"
  },
  "prev_hash": "hash of previous call in chain",
  "chain_valid": true,
  "extensions": {},
  "validation_rules": ["hash-chain"]
}
```

### 5.2 Generation in Adapter

The adapter generates the call record in the `tool.execute.after` hook (after skill execution completes):

```ts
"tool.execute.after": async (input, output) => {
  if (input.tool !== "skill") return;
  
  const callId = Bun.randomUUID();
  const timestamp = new Date().toISOString();
  const skillName = input.args.name;
  
  // Get prev_hash (see §4.2)
  const prevHash = await getPreviousHash(worktree);
  
  // Compute hashes
  const inputHash = sha256(JSON.stringify(input.args));
  const outputHash = sha256(output.output || "");
  
  // Compute signature
  const signature = sha256(callId + prevHash + inputHash + (output.output || "") + timestamp);
  
  const record = {
    schema_version: "1.0",
    call_id: callId,
    timestamp,
    platform: "opencode",
    caller: { agent_id: "main", skill_chain: [] }, // TODO: get from session context
    skill: { name: skillName, path: "", version_hash: "" },
    input: { hash: inputHash, compressed: "" },
    output: { hash: outputHash, signature },
    prev_hash: prevHash,
    chain_valid: true,
    extensions: {},
    validation_rules: ["hash-chain"]
  };
  
  // Save record
  const callsDir = path.join(worktree, '.planning/skill-runtime/calls');
  fs.mkdirSync(callsDir, { recursive: true });
  fs.writeFileSync(
    path.join(callsDir, `${callId}.json`),
    JSON.stringify(record, null, 2)
  );
  
  // Update latest pointer
  fs.writeFileSync(
    path.join(worktree, '.planning/skill-runtime/latest_call_id.txt'),
    callId
  );
}
```

---

## 6. Integration with SRW Core (Phase 1)

### 6.1 SRW Core Assumptions

Phase 1 delivers the core SRW as a JavaScript/TypeScript module (not PHP — the adapter is a JS plugin). The core provides:

| Function | Purpose | Module |
|----------|---------|--------|
| `hashChain.computeHash(record)` | SHA-256 of record | `srw-core/hash-chain.js` |
| `hashChain.getPreviousHash(callsDir)` | Read prev hash | `srw-core/hash-chain.js` |
| `signature.sign(callId, prevHash, inputHash, output, timestamp)` | Compute signature | `srw-core/signature.js` |
| `storage.saveCallRecord(record, callsDir)` | Write JSON file | `srw-core/storage.js` |
| `storage.readCallRecord(callId)` | Read record | `srw-core/storage.js` |

### 6.2 Adapter-to-Core Integration Pattern

The adapter imports core functions from the Phase 1 deliverables:

```ts
// In adapter plugin
import { computeHash, getPreviousHash } from '../../skill-runtime/src/core/hash-chain.js';
import { sign } from '../../skill-runtime/src/core/signature.js';
import { saveCallRecord } from '../../skill-runtime/src/core/storage.js';

// Or: if Phase 1 publishes as npm package
// import { SRW } from 'skill-runtime-wrapper';
```

**Important:** The adapter and core must agree on:
1. Call record schema version
2. Hash algorithm (SHA-256)
3. Signature formula
4. Storage path convention

### 6.3 Project Directory Resolution

The adapter needs the project's worktree to store call records. Use the `worktree` from plugin context:

```ts
export const SkillRuntimeWrapper = async ({ worktree, directory, client }) => {
  // worktree = git root (e.g., D:\freeagentskills)
  // directory = project working directory
  const callsDir = path.join(worktree, '.planning', 'skill-runtime', 'calls');
  // ...
};
```

---

## 7. Error Handling

### 7.1 Plugin Loading Failures

If the plugin fails to load (e.g., Phase 1 core modules not found):

```ts
export const SkillRuntimeWrapper = async (ctx) => {
  try {
    // Attempt to load core modules
    const core = await import(path.join(ctx.worktree, 'skill-runtime/src/core/index.js'));
  } catch (err) {
    console.error('SRW: Failed to load core modules:', err.message);
    // Return no-op hooks — graceful degradation
    return {
      "tool.execute.before": async () => {},
      "tool.execute.after": async () => {},
    };
  }
  // Normal initialization...
};
```

### 7.2 `opencode.json` Missing or Malformed

```ts
let srwConfig = { enabled: true, record_path: '.planning/skill-runtime/calls/' };
try {
  const config = await client.config.get();
  if (config['skill-runtime']) {
    srwConfig = { ...srwConfig, ...config['skill-runtime'] };
  }
} catch (err) {
  console.warn('SRW: Could not read config, using defaults:', err.message);
}
```

### 7.3 Hash Chain Breakage

If `prev_hash` doesn't match the actual previous record:

```ts
const record = { /* ... */ };
if (prevHash !== "genesis-..." && !verifyHash(prevRecord, prevHash)) {
  record.chain_valid = false;
  console.warn(`SRW: Hash chain break detected at ${callId}`);
}
```

### 7.4 Concurrent Call Handling

`callID` is unique per tool invocation (provided by OpenCode). Use it as a mutex key:

```ts
const lockMap = new Map<string, Promise<void>>();

async function withLock(callId: string, fn: () => Promise<void>) {
  while (lockMap.has(callId)) {
    await lockMap.get(callId);
  }
  const promise = fn().finally(() => lockMap.delete(callId));
  lockMap.set(callId, promise);
  await promise;
}
```

**Simpler approach:** Since each call record is independent (linked by hash, not file position), concurrent writes are safe as long as `latest_call_id.txt` uses atomic write. Use a temp file + rename:

```ts
fs.writeFileSync(`${latestPath}.tmp`, callId);
fs.renameSync(`${latestPath}.tmp`, latestPath);
```

---

## 8. Testing Approach

### 8.1 Unit Testing (Phase 1 Core)

Test hash chain logic, signature computation, and storage independently:

```ts
// test/hash-chain.test.ts
import { computeHash, getPreviousHash } from '../src/core/hash-chain.js';

test('computeHash produces SHA-256 hex string', () => {
  const record = { call_id: 'test', prev_hash: 'genesis' };
  const hash = computeHash(record);
  expect(hash).toMatch(/^[a-f0-9]{64}$/);
});
```

### 8.2 Integration Testing (Adapter + Core)

**Manual test with OpenCode:**
1. Start OpenCode in test project
2. Load a skill: `skill({ name: "brainstorming" })`
3. Check `.planning/skill-runtime/calls/` for new record
4. Verify `prev_hash` chains to previous record

**Automated test with Bun test runner:**
```ts
// test/adapter.test.ts
import { SkillRuntimeWrapper } from '../src/adapters/opencode.js';

test('adapter intercepts skill tool calls', async () => {
  const mockCtx = { worktree: '/tmp/test', client: { config: { get: async () => ({}) } } };
  const hooks = await SkillRuntimeWrapper(mockCtx);
  
  // Simulate tool.execute.before
  const beforeInput = { tool: 'skill', sessionID: 's1', callID: 'c1', args: { name: 'test-skill' } };
  const beforeOutput = { args: beforeInput.args };
  await hooks['tool.execute.before'](beforeInput, beforeOutput);
  
  // Simulate tool.execute.after
  const afterInput = { tool: 'skill', sessionID: 's1', callID: 'c1', args: { name: 'test-skill' } };
  const afterOutput = { output: 'Skill content here', title: 'skill', metadata: {} };
  await hooks['tool.execute.after'](afterInput, afterOutput);
  
  // Verify call record was created
  // ...
});
```

### 8.3 Verification Script

Create a CLI tool `skill-runtime --verify-chain` that:
1. Reads all records in `.planning/skill-runtime/calls/`
2. Sorts by timestamp
3. Verifies each `prev_hash` matches the hash of the previous record
4. Reports `✓ valid` or `✗ invalid at {call_id}`

---

## 9. Key Code Examples

### 9.1 Minimal Adapter Skeleton

```ts
// .opencode/plugins/skill-runtime-wrapper.js (or npm package)
import path from 'path';
import fs from 'fs';

export const SkillRuntimeWrapper = async ({ worktree, client, directory }) => {
  // Load config
  let srwConfig = { enabled: true, record_path: '.planning/skill-runtime/calls/' };
  try {
    const config = await client.config.get();
    if (config['skill-runtime']) {
      srwConfig = { ...srwConfig, ...config['skill-runtime'] };
    }
  } catch {}

  if (!srwConfig.enabled) {
    return { "tool.execute.before": async () => {}, "tool.execute.after": async () => {} };
  }

  const callsDir = path.resolve(worktree, srwConfig.record_path);

  // Ensure directory exists
  fs.mkdirSync(callsDir, { recursive: true });

  return {
    "tool.execute.before": async (input, output) => {
      if (input.tool !== "skill") return;
      // Tag the call with a unique ID for correlation in after hook
      output.args._srw_call_id = Bun.randomUUID();
    },

    "tool.execute.after": async (input, output) => {
      if (input.tool !== "skill") return;
      
      const callId = Bun.randomUUID();
      const timestamp = new Date().toISOString();
      
      // Get previous hash
      let prevHash = srwConfig.genesis_hash || "genesis-opencode-2026-05-01";
      const latestPath = path.join(worktree, '.planning/skill-runtime/latest_call_id.txt');
      if (fs.existsSync(latestPath)) {
        const latestId = fs.readFileSync(latestPath, 'utf8').trim();
        const prevRecordPath = path.join(callsDir, `${latestId}.json`);
        if (fs.existsSync(prevRecordPath)) {
          const prevRecord = JSON.parse(fs.readFileSync(prevRecordPath, 'utf8'));
          prevHash = sha256(JSON.stringify(prevRecord));
        }
      }
      
      const inputHash = sha256(JSON.stringify(input.args));
      const outputHash = sha256(output.output || "");
      const signature = sha256(callId + prevHash + inputHash + (output.output || "") + timestamp);
      
      const record = {
        schema_version: "1.0",
        call_id: callId,
        timestamp,
        platform: "opencode",
        caller: { agent_id: "main", skill_chain: [] },
        skill: { name: input.args.name, path: "", version_hash: "" },
        input: { hash: inputHash, compressed: "" },
        output: { hash: outputHash, signature },
        prev_hash: prevHash,
        chain_valid: true,
        extensions: {},
        validation_rules: ["hash-chain"]
      };
      
      fs.writeFileSync(
        path.join(callsDir, `${callId}.json`),
        JSON.stringify(record, null, 2)
      );
      
      // Update latest pointer (atomic)
      const latestTmp = `${latestPath}.tmp`;
      fs.writeFileSync(latestTmp, callId);
      fs.renameSync(latestTmp, latestPath);
    },
  };
};

function sha256(data: string): string {
  const hasher = new Bun.CryptoHasher("sha-256");
  hasher.update(data);
  return hasher.digest("hex");
}
```

### 9.2 Plugin Registration in `opencode.json`

```json
{
  "$schema": "https://opencode.ai/config.json",
  "plugin": ["oh-my-opencode", "skill-runtime-wrapper"],
  "skill-runtime": {
    "enabled": true,
    "record_path": ".planning/skill-runtime/calls/",
    "hash_chain": true,
    "genesis_hash": "genesis-opencode-2026-05-01"
  }
}
```

---

## 10. Summary of Decisions Needed for Planning

| # | Decision | Context | Recommended |
|---|-----------|---------|-------------|
| 1 | Adapter file location | Local plugin vs npm package | Local `.opencode/plugins/skill-runtime-wrapper.js` for development; npm package for distribution |
| 2 | Call record storage path | Relative to worktree | `.planning/skill-runtime/calls/{call_id}.json` |
| 3 | Genesis hash format | First call has no previous | `genesis-opencode-2026-05-01` (platform + date) |
| 4 | Concurrent call strategy | Multiple subagents calling skills | Atomic `latest_call_id.txt` via temp+rename; each record independently linked by hash |
| 5 | Error recovery | If core module not found | Graceful no-op fallback; warn to console |
| 6 | Config schema | Where to put SRW settings | Top-level `"skill-runtime": {}` in `opencode.json` |
| 7 | Signature formula | What fields to include | `SHA256(call_id + prev_hash + input_hash + output + timestamp)` |

---

## 11. References

| Source | URL |
|--------|-----|
| OpenCode Plugin Docs | https://dev.opencode.ai/docs/plugins/ |
| OpenCode Tools Docs | https://dev.opencode.ai/docs/tools/ |
| OpenCode Skills Docs | https://dev.opencode.ai/docs/skills/ |
| Hook Reference (Manual) | https://github.com/joshuadavidthomas/opencode-plugins-manual/blob/main/docs/04-hooks-reference.md |
| OpenCode Plugin Source | https://github.com/anomalyco/opencode/blob/main/packages/plugin/src/index.ts |
| SRW Design Doc | `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` |
| Phase 1 Context | `.planning/phases/01-srw-core-runtime/01-CONTEXT.md` |
| Requirements | `.planning/REQUIREMENTS.md` (ADPT-01, INTEG-05, ROBUST-04) |

---

*Research completed: 2026-05-01*  
*Next: /gsd-plan-phase 2*
