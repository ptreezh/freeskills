# FreeAgentSkills.com - Skill Runtime Wrapper (SRW) Integration

## What This Is

**Core Value:** Transform FreeAgentSkills.com into a trusted, auditable skill execution platform where every skill invocation is cryptographically verifiable, replayable, and composable — like building integrated circuits from diodes and transistors.

**Project:** Integrating Skill Runtime Wrapper (SRW) into FreeAgentSkills.com to enable:
- **Skill invocation credit chain** — Every skill call recorded with cryptographic hash chain
- **Replay & reflection** — Full context capture for replay and analysis
- **Hierarchical composition** — Skills can stack like circuit components
- **Cross-platform support** — Works with OpenCode, Claude Code, Cursor, Windsurf

## Why Now

FreeAgentSkills.com currently has 68+ skills (including 57 GSD skills) but **zero invocation tracking**:
- No record of which skill called which sub-skill
- No way to verify skill output integrity
- No replay capability for debugging
- No cross-skill composition tracking

The "skill integrated circuit" vision requires this foundation.

## Target Users

1. **Skill developers** — Need to debug skill chains, verify outputs
2. **Platform maintainers** — Need audit trails for skill execution
3. **End users** — Need confidence that skill outputs are trustworthy
4. **Cross-platform agents** — Need portable skill execution records

## Core Value (The ONE Thing)

**Every skill invocation must be cryptographically verifiable, recursively replayable, and composable into higher-order skills — like tracing signal flow through an integrated circuit.**

## Validated Requirements

(None yet — will be populated as features ship and validate)

## Active Requirements (v2.0)

### SRW Core
- [ ] **SRW-01**: Intercept all skill invocations via transparent middleware layer
- [ ] **SRW-02**: Generate unique `call_id` (UUID v4) for each skill invocation
- [ ] **SRW-03**: Build hash chain: each call record contains hash of previous call
- [ ] **SRW-04**: Sign outputs with SHA-256 signature (call_id + prev_hash + input_hash + output + timestamp)
- [ ] **SRW-05**: Store call records in `.planning/skill-runtime/calls/{call_id}.json`

### Cross-Platform Adapters
- [ ] **ADAPT-01**: OpenCode adapter — read `opencode.json`, intercept `Skill` tool calls
- [ ] **ADAPT-02**: Claude Code adapter — intercept skill invocations via Claude's mechanism
- [ ] **ADAPT-03**: Cursor adapter — thin adapter (~200-300 lines)
- [ ] **ADAPT-04**: Windsurf adapter — thin adapter (~200-300 lines)

### Replay & Reflection
- [ ] **REPLAY-01**: `skill-replayer` tool — read call record, verify hash chain, re-execute skill, compare output hashes
- [ ] **REPLAY-02**: Generate diff report: `✓ match` or `✗ mismatch (reason)`
- [ ] **REPLAY-03**: `skill-reflector` agent — analyze call tree, generate reflection report
- [ ] **REPLAY-04**: Reflection reports stored in `.planning/skill-runtime/reflections/{skill_name}.md`

### Integration & Verification
- [ ] **INTEG-01**: Integrate SRW into GSD workflow (record each plan execution)
- [ ] **INTEG-02**: Integrate SRW with GBrain (skill calls → knowledge graph edges)
- [ ] **INTEG-03**: New `/gsd-verify-skill` command — verify skill invocation chain integrity
- [ ] **INTEG-04**: Visual debugger: `skill-tree-viz` — generate call tree diagrams

## Out of Scope (v2.0)

- **Skill marketplace** — Not building monetization yet
- **Distributed skill execution** — Keep local-first
- **Blockchain integration** — Hash chain is sufficient, no need for distributed ledger
- **Skill versioning system** — Separate concern, handle in v2.1

## Key Decisions

| Decision | Rationale | Outcome |
|-----------|-----------|---------|
| Use hash chain (not digital signatures) | Lightweight, no key management, sufficient for local tamper-evidence | Chose A in brainstorming session |
| Platform adapter layer (not embedded SDK) | Minimal resistance path, don't need platform cooperation | Chose A in brainstorming session |
| Transparent middleware (not modify 68 skills) | Maintains backward compatibility, zero friction adoption | Core design principle |
| Schema versioning with extensions object | Future-proof without polluting core fields | v1.0 design complete |

## Evolution

This document evolves at phase transitions and milestone boundaries.

**After each phase transition** (via `/gsd-transition`):
1. Requirements validated? → Move to Validated with phase reference
2. Requirements invalidated? → Move to Out of Scope with reason
3. New requirements emerged? → Add to Active
4. Decisions to log? → Add to Key Decisions
5. "What This Is" still accurate? → Update if drifted

**After each milestone** (via `/gsd-complete-milestone`):
1. Full review of all sections
2. Core Value check — still the right priority?
3. Audit Out of Scope — reasons still valid?
4. Update Context with current state

---
*Last updated: 2026-05-01 after SRW design brainstorming session*
