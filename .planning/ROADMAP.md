# Roadmap

**Project:** FreeAgentSkills.com - Skill Runtime Wrapper (SRW) Integration  
**Version:** v2.0 (Milestone 1)  
**Created:** 2026-05-01  
**Last Updated:** 2026-05-01 after SRW design brainstorming  

## Phases

| # | Phase | Goal | Requirements | Success Criteria |
|---|-------|------|--------------|------------------|
| 1 | SRW Core Runtime | Build hash chain, call recording, and signature system | SRW-01, SRW-02, SRW-03, SRW-04, SRW-05, DATA-01, DATA-02, ROBUST-01 | [ ] Hash chain generates correctly<br>[ ] Call records stored in `.planning/skill-runtime/calls/`<br>[ ] SHA-256 signatures verify integrity<br>[ ] Schema v1.0 validates all records |
| 2 | OpenCode Adapter | Implement OpenCode adapter to intercept skill calls | ADPT-01, INTEG-05, ROBUST-04 | [ ] OpenCode adapter reads `opencode.json`<br>[ ] Intercepts all `Skill` tool calls<br>[ ] Call records generated for every skill invocation<br>[ ] Hash chain maintained across calls |
| 3 | Replay Engine | Build skill-replayer tool for replay and verification | REPLAY-01, REPLAY-02, DATA-03, ROBUST-03 | [ ] Reads call records and verifies hash chain<br>[ ] Re-executes skill and compares output hashes<br>[ ] Generates diff report (✓ match / ✗ mismatch)<br>[ ] Handles chain breaks gracefully |
| 4 | Reflection System | Implement skill-reflector agent for call tree analysis | REPLAY-03, REPLAY-04, REPLAY-05 | [ ] Analyzes complete call tree for a skill<br>[ ] Compares output consistency across invocations<br>[ ] Generates reflection reports in `.planning/skill-runtime/reflections/`<br>[ ] Evidence fingerprints included (call_id + hashes) |
| 5 | Cross-Platform Adapters | Build adapters for Claude Code, Cursor, Windsurf | ADPT-02, ADPT-03, ADPT-04, ADPT-05 | [ ] Claude Code adapter (~200-300 lines)<br>[ ] Cursor adapter (~200-300 lines)<br>[ ] Windsurf adapter (~200-300 lines)<br>[ ] All adapters output unified JSON format |
| 6 | Integration & Verification | Integrate SRW into GSD workflow, GBrain, and oh-my-opencode | INTEG-01, INTEG-02, INTEG-03, INTEG-04, INTEG-05 | [ ] GSD commands record execution automatically<br>[ ] `/gsd-verify-skill` command created<br>[ ] GBrain receives skill call edges for knowledge graph<br>[ ] `opencode.json` plugin config working<br>[ ] `skill-tree-viz` generates call tree diagrams |
| 7 | Testing & Hardening | Comprehensive testing, stress testing, and documentation | ROBUST-02, ROBUST-03, ROBUST-04, DATA-04, DATA-05 | [ ] Unit tests for hash chain, signatures, storage<br>[ ] Integration tests: invoke → record → replay → compare<br>[ ] Stress test: 10000+ call records<br>[ ] Concurrent call scenario tests<br>[ ] Snapshots and archive mechanism verified |

## Traceability

| Requirement ID | Mapped to Phase |
|----------------|---------------|
| SRW-01 | Phase 1 |
| SRW-02 | Phase 1 |
| SRW-03 | Phase 1 |
| SRW-04 | Phase 1 |
| SRW-05 | Phase 1 |
| ADPT-01 | Phase 2 |
| ADPT-02 | Phase 5 |
| ADPT-03 | Phase 5 |
| ADPT-04 | Phase 5 |
| ADPT-05 | Phase 5 |
| REPLAY-01 | Phase 3 |
| REPLAY-02 | Phase 3 |
| REPLAY-03 | Phase 4 |
| REPLAY-04 | Phase 4 |
| REPLAY-05 | Phase 4 |
| INTEG-01 | Phase 6 |
| INTEG-02 | Phase 6 |
| INTEG-03 | Phase 6 |
| INTEG-04 | Phase 6 |
| INTEG-05 | Phase 6 |
| DATA-01 | Phase 1 |
| DATA-02 | Phase 1 |
| DATA-03 | Phase 3 |
| DATA-04 | Phase 7 |
| DATA-05 | Phase 7 |
| ROBUST-01 | Phase 1 |
| ROBUST-02 | Phase 7 |
| ROBUST-03 | Phase 3 |
| ROBUST-04 | Phase 2 |

## Milestone Summary

**v2.0 Milestone Goals:**
- ✅ All 31 requirements mapped to 7 phases
- ✅ Each phase has 3-5 success criteria
- ✅ Dependencies: Phase 2+ depends on Phase 1 (core runtime)
- ✅ Integration in Phase 6 validates all components work together
- ✅ Testing in Phase 7 ensures production readiness

**Next:** `/gsd-discuss-phase 1` or `/gsd-plan-phase 1`
