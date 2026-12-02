# RAGA Scientific and Technical Audit — 2026-12-03

Status: preliminary evidence review and code audit, not clinical validation or systematic literature review. Garmin first; preserve Suunto without expanding scope. Road and trail equally important.

## Evidence register
- Rebelo et al. 2026, Monitoring Training Effects in Athletes, https://doi.org/10.1007/s40279-026-02417-4 — individualized longitudinal monitoring, minimal adequate accurate metrics.
- Micheli et al. 2026, readiness systematic review, https://doi.org/10.1123/ijspp.2025-0699 — heterogeneous definitions and limited predictive validation.
- Osdal et al. 2026, endurance monitoring scoping review, https://doi.org/10.3390/sports14110503 — separate exposure and response; no universal action thresholds.
- HRV-guided endurance training review 2026, https://pmc.ncbi.nlm.nih.gov/articles/PMC13558445/ — HRV not a standalone decision rule.
- Norwegian coach practices 2025, https://pmc.ncbi.nlm.nih.gov/articles/PMC12031707/ — contextual periodization, low intensity emphasis; elite practices not directly transferable.
- Wang et al. 2023 taper meta-analysis, https://pubmed.ncbi.nlm.nih.gov/37163550/ — individualized taper; studied volume reductions not mandatory prescriptions.
- IOC respiratory illness consensus 2022, https://doi.org/10.1136/bjsports-2022-105759 — graded return to sport; clinical assessment when indicated.
- Lu et al. 2025 graded running review, https://pubmed.ncbi.nlm.nih.gov/41209300/ — distinguish uphill metabolic and downhill eccentric demands.
- Llanos-Lagos et al. 2024 strength meta-analysis, https://doi.org/10.1007/s40279-024-02018-z — strength training can support running performance.

## Technical status
CI 46989206859 success for 35c8de4; deploy 46989529319 success; deploy 46989502172 failure requires investigation. No authenticated production smoke test or independent clinical validation performed. Existing deployment resets latest main rather than tested SHA.

## Release-blocking backlog
P0: pin deployment to tested commit, serialize deployment, investigate failed run; backup/rollback and authenticated smoke tests.
P0: verify Garmin workout type mapping, external IDs, HRV definition, sleep date, missing vs zero, sync completeness, per-user isolation.
P0: audit legacy recovery displays and coach inputs; gate unvalidated scores, fix baseline latest vs evaluation date, prevent future leakage.
P0: structured safety screening, urgent symptom escalation, no automated medical clearance; clinician review.
P0: GPX parser hardening, elevation quality and smoothing validation, segment gaps, race ownership and upload tests; disclose route replacement and require reupload for old geometry.
P1: integrate actual workout samples for grade-specific performance, HR coverage and comparable intervals; separate road/trail/hiking.
P1: add session RPE with duration and source; keep Garmin load distinct. No ACWR injury prediction.
P1: adaptive plan needs weekly exposure, available days, athlete experience, race demands, intensity distribution, strength, recovery and review; current seven-day draft is conservative phase guidance only.
P1: historical time reference is not prediction; validate against held-out races, report error and uncertainty before forecasting.
P1: nutrition, hydration, heat/altitude, energy availability and return-to-sport evidence review pending; no individualized prescriptions until reviewed.
P1: simplify Program and surface daily check-in on Today; retain details on demand.
P1: coach must cite evidence, show data dates/quality and explain uncertainty, never diagnose.

## Acceptance criteria
Each metric documents construct, source, units, formula, window, missing/invalid semantics, limitations, evidence and version. Unit, integration, account isolation, historical replay and production smoke tests required. Separate scientific validity from software correctness. Prediction needs prospective or held-out evaluation; medical rules need qualified clinician review. Maintain evidence register and review periodically; newer does not automatically mean stronger. No claim of medical certification or validated coaching until supported.
