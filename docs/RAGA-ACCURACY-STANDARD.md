# RAGA Accuracy First — MVP standard

Approved product direction: prioritize Garmin, data integrity, physiological calculation accuracy and usable core workflows over legacy feature polish. Defer Suunto and non-core enhancements.

## Acceptance criteria

- Document each metric's source, units, formula, time window, assumptions and limitations.
- Distinguish missing, invalid, stale and measured zero data.
- Prevent future data leakage in historical analysis; compare observations against prior personal baseline.
- Test numerical examples, boundary cases and missing data; do not weaken assertions merely to pass CI.
- Separate data coverage from clinical confidence. Experimental scores and thresholds must be identified as such.
- Do not infer medical diagnoses or guarantee injury prevention from wearable metrics.
- Preserve account isolation, activity history and Garmin synchronization.
- Prioritize actionable daily guidance and simple mobile-first navigation.
- Non-core cosmetic issues may be deferred; accuracy, privacy and data-loss defects block release.
- Merge and production deployment require explicit approval. Main CI success can trigger automatic deployment.

## Sprint 03 next steps

Persist and expose coverage consistently, audit consumers of legacy scores, validate historical calculations, then implement subjective daily check-in and explainable athlete state. Do not present unsupported scores as readiness recommendations.
