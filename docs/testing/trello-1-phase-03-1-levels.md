# 03.1 — player levels

- Reuse existing Options levels map. Level 1 is the lowest threshold; higher ordinals follow ascending distinct thresholds. Numeric score constraints remain independent and intersect with levels.
- Missing score, invalid thresholds, and unavailable configuration deny level-constrained admission. Thresholds and current score rechecked at acceptance.
- Ordinal semantics are an internal design decision; labels/order and behavior if administrator changes level definitions require review before public activation. No migration required.
- Real parallel database connection testing remains outstanding; no merge or public activation.
