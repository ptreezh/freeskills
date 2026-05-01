# Requirements

## Validated

(None yet — ship to validate)

## Active (v2.0)

### SRW Core
- [ ] **SRW-01**: System intercepts all skill invocations via transparent middleware layer (caller: agent/skill, params, upstream chain)
- [ ] **SRW-02**: Generate unique `call_id` (UUID v4) for each skill invocation
- [ ] **SRW-03**: Build hash chain: each call record contains SHA-256 hash of previous call record
- [ ] **SRW-04**: Sign outputs with SHA-256 signature (call_id + prev_hash + input_hash + output + timestamp)
- [ ] **SRW-05**: Store call records in `.planning/skill-runtime/calls/{call_id}.json`
- [ ] **SRW-06**: Maintain parent-child relationships (skill A → skill B → skill C) forming DAG
- [ ] **SRW-07**: Validate hash chain integrity on replay (break → mark `chain_valid: false`)

### Cross-Platform Adapters
- [ ] **ADPT-01**: OpenCode adapter — read `opencode.json`, intercept `Skill` tool calls (~200-300 lines)
- [ ] **ADPT-02**: Claude Code adapter — intercept skill invocations via Claude's mechanism
- [ ] **ADPT-03**: Cursor adapter — thin adapter (~200-300 lines)
- [ ] **ADPT-04**: Windsurf adapter — thin adapter (~200-300 lines)
- [ ] **ADPT-05**: Adapter base class with common interface (input normalization, output formatting)

### Replay & Reflection
- [ ] **REPLAY-01**: `skill-replayer` tool — read call record, verify hash chain, re-execute skill, compare output hashes
- [ ] **REPLAY-02**: Generate diff report: `✓ match` or `✗ mismatch (reason)`
- [ ] **REPLAY-03**: `skill-reflector` agent — analyze call tree, generate reflection report
- [ ] **REPLAY-04**: Reflection reports stored in `.planning/skill-runtime/reflections/{skill_name}.md`
- [ ] **REPLAY-05**: Reflection reports include "evidence fingerprints" (referenced call_ids + hashes)

### Integration & Verification
- [ ] **INTEG-01**: Integrate SRW into GSD workflow (record each plan execution automatically)
- [ ] **INTEG-02**: Integrate SRW with GBrain (skill calls → knowledge graph edges)
- [ ] **INTEG-03**: New `/gsd-verify-skill` command — verify skill invocation chain integrity
- [ ] **INTEG-04**: Visual debugger: `skill-tree-viz` — generate call tree diagrams
- [ ] **INTEG-05**: Integrate with oh-my-opencode via `opencode.json` plugin config

### Core Data & Schema
- [ ] **DATA-01**: Define unified call record schema v1.0 (JSON with schema_version, call_id, platform, caller, skill, input, output, prev_hash, signature)
- [ ] **DATA-02**: Implement schema versioning with migration support (v1_to_v2.js)
- [ ] **DATA-03**: Add extensions object for future-proofing (custom fields without polluting core)
- [ ] **DATA-04**: Implement snapshot mechanism (hourly snapshots to `.planning/skill-runtime/snapshots/`)
- [ ] **DATA-05**: Auto-archive >10000 records (compress + index)

### Robustness & Recovery
- [ ] **ROBUST-01**: Degradation strategy: hash chain break → mark `chain_valid: false`, preserve for analysis
- [ ] **ROBUST-02**: Data corruption recovery via hourly snapshots
- [ ] **ROBUST-03**: Stress testing: 10000+ call records hash chain performance
- [ ] **ROBUST-04**: Concurrent call scenarios (multiple subagents calling skills simultaneously)

## Out of Scope (v2.0)

- **Skill marketplace** — Not building monetization yet (deferred to v2.1+)
- **Distributed skill execution** — Keep local-first (deferred to v3.0+)
- **Blockchain integration** — Hash chain is sufficient, no need for distributed ledger (out of scope permanently)
- **Skill versioning system** — Separate concern, handle in v2.1 (deferred)
- **Plugin validator dynamic loading** — Keep static validators in v2.0, dynamic in v2.1+

---
*Last updated: 2026-05-01 after SRW design brainstorming session*
