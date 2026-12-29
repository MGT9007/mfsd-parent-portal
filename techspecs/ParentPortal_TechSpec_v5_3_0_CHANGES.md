# Parent Portal 5.3.0: changes (#20, #21)

**From:** 5.2.0 · **Spec:** `handovers/specs-2026-10-23/HighPerformance_Wheel_Debate_TechSpec_v3_3_0_CHANGES.md` §10 · **Built:** 28 Dec 2026

- New `high_performance_wheel` and `high_performance_debate` entries; both link to the Wheel's page (`mfsd_hp_wheel_page_url()`, no week in the path).
- `get_high_performance_wheel_status()`: Ranking → Rating their top 4 → Completed; for a parent "Completed · your prediction is waiting" (gated) or "Completed · you guessed N of 4".
- `get_high_performance_debate_status()`: Debating (N of M) → Choosing their commitment → Completed; for a parent who hasn't predicted on the Wheel, gated ("Make your prediction on the Wheel to follow the Debate").
- Neither has a default week argument (C12). Pure parts `hp_wheel_status()` / `hp_debate_status()` tested (`tests/test-high-performance.php`, 5 tests; 7 in all).

Not done: #35 (Super Strengths status from the memory game) stays a separate item.
