# Phase 1: SRW Core Runtime - Context

**Gathered:** 2026-05-01  
**Status:** Ready for planning  

## Phase Boundary

Build the core Skill Runtime Wrapper (SRW) system — hash chain generation, call recording, and output signature mechanism. This phase delivers the foundation that all other phases depend on.

**What this phase delivers:**
- Intercept layer for skill invocations
- Hash chain construction (each call links to previous)
- SHA-256 signature for outputs
- Storage in `.planning/skill-runtime/calls/{call_id}.json`

## Implementation Decisions

### D-01: Hash Algorithm — SHA-256
**Selected:** SHA-256 (Recommended)  
**Rationale:** PHP has built-in `hash('sha256', ...)` function, no external dependencies, industry standard for local integrity checking. Aligns with project's "no database, minimal dependencies" philosophy.

### D-02: Storage Format — JSON Files
**Selected:** JSON files in `.planning/skill-runtime/calls/`  
**Rationale:** Consistent with project architecture (all data in `data/*.json`). Human-readable for debugging, easy to version-control, no new database dependency.

### D-03: Call Interception — OpenCode Plugin
**Selected:** OpenCode plugin via `opencode.json`  
**Rationale:** Transparent to existing 68 skills, no modification needed. Plugin architecture fits project's `oh-my-openagent` setup. Minimal resistance path.

### D-04: Hash Chain Verification — On-Demand
**Selected:** Verify only during replay/audit (not every read)  
**Rationale:** Performance — 10,000+ records shouldn't slow down normal operations. Verification happens in `skill-replayer` and `skill-auditor`.

### D-05: Signature Structure
**Selected:** SHA-256(call_id + prev_hash + input_hash + output + timestamp)  
**Rationale:** Covers all critical fields. Output hash ensures output integrity. Call ID + prev_hash maintains chain linkage.

### Claude's Discretion
- **Hash chain initialization:** Genesis block format `genesis-<platform>-<date>` — Claude decides exact format
- **Storage optimization:** When to archive (>10,000 records) — Claude decides threshold and compression strategy
- **Error handling:** How to handle corrupted records — Claude decides recovery strategy (skip vs. flag vs. halt)

## Canonical References

**Downstream agents MUST read these before planning or implementing:**

### Core Design
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §2 — Hash chain design and signature mechanism
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §4.1 — Unified call record format (JSON schema)
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §5 — Extensibility and robustness mechanisms

### Project Context
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §1 — Architecture overview and transparency principle
- `.planning/codebase/CONVENTIONS.md` — PHP coding standards (naming, docblocks)
- `.planning/codebase/STACK.md` — PHP 8.2, JSON storage patterns

### External Specs
- None required for Phase 1 (using PHP built-in functions)

## Existing Code Insights

### Reusable Assets
- **Hash function:** PHP `hash('sha256', $data)` — no library needed
- **JSON handling:** Existing pattern in `includes/` (e.g., `skill_ranking.php` reads `data/skills.json`)
- **File storage:** Follow pattern from `data/sessions.json` (JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)

### Established Patterns
- **Config loading:** `config.php` constants (e.g., `TEMPLATE_ENGINE`)
- **Error handling:** `includes/error_handler.php` — use `ErrorFormatter` for consistency
- **File paths:** Use `dirname(__FILE__)` or `realpath()` for portability

### Integration Points
- **OpenCode config:** Add SRW plugin to `C:/Users/Zhang/.config/opencode/opencode.json`
- **Skill loading:** Intercept between `Skill` tool invocation and SKILL.md reading
- **Git tracking:** `.planning/skill-runtime/` should be committed (matches `commit_docs: true`)

## Specific Ideas

- **Genesis block:** First call record has `prev_hash: "genesis-opencode-2026-05-01"` — clear starting point
- **Chain visualization:** Simple CLI `skill-runtime --verify-chain` to print ✓/✗ for each link
- **Output capture:** Hook into skill execution to capture stdout/stderr before returning to agent

## Deferred Ideas

None yet — Phase 1 scope is clear and self-contained.

### Reviewed Todos (not folded)
None — no pending todos matched Phase 1 scope.

---
*Phase: 01-srw-core-runtime*  
*Context gathered: 2026-05-01*
