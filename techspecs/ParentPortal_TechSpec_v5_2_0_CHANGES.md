# Parent Portal 5.2.0: changes (#18)

**From:** 5.1.0 · **Spec:** `handovers/specs-2026-10-23/WEEK1_RETROFITS_16_19_CHANGES_v1_0_1.md` §4 · **Built:** 7 Dec 2026

- **Who Am I card:** "MBTI type: XXXX · DISC: X" is replaced by "Their character: **The Defender** (Sentinel family)", from `mfsd_get_personality_profile()`. Without a usable profile (not done, or Who Am I in test mode) the card says "Personality assessment complete".
- `get_personality_test_mbti_status()` no longer returns `mbti_type`, `disc_scores` or `disc_primary`; it returns `character` instead.
- New: `MFSD_Parent_Portal_Data::character_line()`, `tests/run.php`, `tests/test-personality.php` (2 tests).

Not changed: the "of 12 questions" progress text is hard-coded (already there).
