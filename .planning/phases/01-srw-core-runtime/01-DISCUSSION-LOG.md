# Phase 1: SRW Core Runtime - Discussion Log

> **Audit trail only.** Do not use as input to planning, research, or execution agents.  
> Decisions are captured in CONTEXT.md — this log preserves the alternatives considered.

**Date:** 2026-05-01  
**Phase:** 1 - SRW Core Runtime  
**Areas discussed:** Hash Algorithm, Storage Format, Call Interception, Verification Frequency  
**Mode:** Auto (all recommended options selected)  

---

## Hash Algorithm

| Option | Description | Selected |
|--------|-------------|----------|
| SHA-256 (Recommended) | PHP built-in `hash('sha256', ...)`, no dependencies, community standard | ✓ |
| SHA-3 | More secure but needs `sodium` extension polyfill | |
| BLAKE2 | Faster but PHP needs `sodium` support | |

**User's choice:** SHA-256 (auto-selected in --auto mode)  
**Notes:** Aligns with project's "no database, minimal dependencies" philosophy. PHP 8.2 has built-in support.

---

## Storage Format

| Option | Description | Selected |
|--------|-------------|----------|
| JSON files (Recommended) | Consistent with `data/*.json` architecture, human-readable | ✓ |
| SQLite | More efficient but new dependency, conflicts with "database-free" philosophy | |
| Append-only log | Like git objects, append-only, strongest tamper evidence | |

**User's choice:** JSON files (auto-selected in --auto mode)  
**Notes:** Follows existing pattern in project (skills.json, sessions.json, etc.). Easy to debug and version-control.

---

## Call Interception Mechanism

| Option | Description | Selected |
|--------|-------------|----------|
| OpenCode plugin (Recommended) | Transparent via `opencode.json`, no skill modification | ✓ |
| Wrap Skill tool | Create `skill-runtime` replacing native `Skill` tool, needs opencode source mod | |
| Proxy process layer | Insert local proxy between agent and skill, high complexity | |

**User's choice:** OpenCode plugin (auto-selected in --auto mode)  
**Notes:** Fits project's `oh-my-openagent` plugin architecture. Zero friction adoption — 68 skills remain untouched.

---

## Hash Chain Verification Frequency

| Option | Description | Selected |
|--------|-------------|----------|
| On-demand (Recommended) | Verify only during replay/audit, good performance | ✓ |
| Every read | Strongest guarantee but impacts performance | |
| Periodic batch | Hourly batch verification, balance performance and security | |

**User's choice:** On-demand (auto-selected in --auto mode)  
**Notes:** 10,000+ records shouldn't slow normal ops. Verification in `skill-replayer` and `skill-auditor` only.

---

## Claude's Discretion

- **Genesis block format:** Claude decides exact format for `prev_hash: "genesis-<platform>-<date>"`
- **Archive threshold:** Claude decides when to compress >10,000 records
- **Error recovery:** Claude decides strategy for corrupted records (skip/flag/halt)

---

## Deferred Ideas

None — discussion stayed within Phase 1 scope.

---
*Auto-generated during /gsd-discuss-phase 1 --auto*
