# Phase 2: OpenCode Adapter - Context

**Gathered:** 2026-05-01  
**Status:** Ready for planning  

## Phase Boundary

Implement the OpenCode adapter to intercept all skill invocations. This phase delivers the platform-specific integration that makes SRW transparently capture every skill call.

**What this phase delivers:**
- OpenCode adapter reads `opencode.json` configuration
- Intercepts all `Skill` tool calls
- Generates call records for every skill invocation
- Maintains hash chain across calls

## Implementation Decisions

### D-01: Adapter Type — OpenCode Plugin
**Selected:** OpenCode plugin via `opencode.json`  
**Rationale:** Consistent with Phase 1 decision D-03. Transparent to existing 68+ skills, no modification needed. Plugin architecture fits project's `oh-my-openagent` setup.

### D-02: Configuration Path — `C:/Users/Zhang/.config/opencode/opencode.json`
**Selected:** Standard OpenCode config location  
**Rationale:** Follows OpenCode convention. Plugin configuration includes SRW middleware settings.

### D-03: Interception Method — Skill Tool Wrapper
**Selected:** Wrap the `Skill` tool to intercept before/after execution  
**Rationale:** Minimal resistance path. Intercept at the tool level captures all skill invocations (direct calls, subagent calls, etc.).

### D-04: Call Record Generation — Automatic on Intercept
**Selected:** Generate call record immediately when skill invocation is intercepted  
**Rationale:** Ensure no calls are missed. Call record includes `call_id`, `prev_hash`, `input_hash`, `timestamp`.

### D-05: Hash Chain Maintenance — Link to Previous Call
**Selected:** Read previous call record, extract `hash`, set as `prev_hash`  
**Rationale:** Maintains chain integrity. Each call references the previous call's hash.

### Claude's Discretion
- **Error handling:** What if `opencode.json` is missing or malformed? Claude decides recovery strategy.
- **Concurrent calls:** How to handle multiple skill calls happening simultaneously? Claude decides locking/queueing strategy.
- **Plugin registration:** Exact format for `opencode.json` plugin entry — Claude decides based on OpenCode docs.

## Canonical References

**Downstream agents MUST read these before planning or implementing:**

### Core Design
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §3.1 — OpenCode adapter design
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §4.1 — Unified call record format (JSON schema)
- `docs/plans/2026-05-01-skill-runtime-wrapper-design.md` §5 — Extensibility and robustness mechanisms

### Project Context
- `.planning/phases/01-srw-core-runtime/01-CONTEXT.md` — Phase 1 decisions (D-01 to D-05)
- `.planning/codebase/CONVENTIONS.md` — PHP coding standards
- `.planning/codebase/STACK.md` — PHP 8.2, JSON storage patterns

### External Specs
- OpenCode plugin specification (to be discovered during research) — `opencode.json` format and plugin loading mechanism

## Existing Code Insights

### Reusable Assets
- **Hash function:** PHP `hash('sha256', $data)` — no library needed (from Phase 1)
- **JSON handling:** Existing pattern in `includes/` (e.g., `skill_ranking.php` reads `data/skills.json`)
- **File storage:** Follow pattern from `data/sessions.json` (JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)

### Established Patterns
- **Config loading:** `config.php` constants (e.g., `TEMPLATE_ENGINE`)
- **Error handling:** `includes/error_handler.php` — use `ErrorFormatter` for consistency
- **File paths:** Use `dirname(__FILE__)` or `realpath()` for portability

### Integration Points
- **OpenCode config:** Read/modify `C:/Users/Zhang/.config/opencode/opencode.json`
- **Skill tool:** Intercept between `Skill` tool invocation and SKILL.md reading
- **Hash chain:** Read previous call from `.planning/skill-runtime/calls/` to get `prev_hash`

## Specific Ideas

- **Plugin entry point:** `opencode.json` registers SRW as a middleware plugin
- **Call capture:** Wrap `Skill` tool to capture input params, execute skill, capture output
- **Chain initialization:** First call in session has `prev_hash: "genesis-opencode-2026-05-01"`

## Deferred Ideas

None yet — Phase 2 scope is clear and self-contained.

### Reviewed Todos (not folded)
None — no pending todos matched Phase 2 scope.

---
*Phase: 02-opencode-adapter*  
*Context gathered: 2026-05-01*
