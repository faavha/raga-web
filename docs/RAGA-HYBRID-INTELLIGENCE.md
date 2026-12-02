# RAGA Hybrid Intelligence — approved 2026-12-03

Personal Performance Laboratory. Understand Your Body. Train Smarter. Perform Better.

## Architecture
Garmin-first ingestion and integrity → deterministic scientific metrics → medical safety screening → personal athlete context → configured AI API reasoning → deterministic recommendation validation → coach/UI. Preserve Suunto support without expanding it now. Race first, training second.

Scientific engine owns source, units, formulas, windows, missingness, coverage, provenance and reproducibility. AI consumes structured evidence, interprets trends, personalizes race strategy and drafts training plans; it must not invent measurements, override safety gates, diagnose, or claim medical clearance. Unknown remains unknown. No automatic plan activation without validation and athlete approval. Medical safety remains independent of AI availability. AI failure must leave core metrics usable.

## AI usage
No API calls for sync, charts or deterministic calculations. Daily Brief once daily or meaningful change; weekly review weekly; adaptive plan when adjustment is needed; race strategy when target/course changes; coach chat on demand. Cache by user, evidence version and input freshness; isolate users and minimize sensitive data. Audit existing provider/model/configuration, prompts, caching, privacy and costs before implementation; never expose credentials.

## Roadmap
V01 Data Integrity & Stability; V02 Medical Safety; V03 Recovery Science; V04 Training Load & Session RPE; V05 Aerobic & Trail Performance; V06 Adaptive Training & Strength; V07 Race Prediction Validation; V08 Nutrition & Hydration; V09 Evidence-Based AI Coach; V10 UI/UX. Begin structured AI integration at V03, not only V09. V01/V02 deterministic foundations; V03–V09 scientific engine plus AI; V10 presentation. Equal road/trail focus, GPX and athlete-specific preparation.

## Release gates
Verify evidence and clinical limitations, numeric tests, missing-data behavior, user isolation, historical replay, CI SQLite/MySQL, tested-SHA deployment and production smoke. Distinguish implemented, tested, deployed and validated. V01 historical reconciliation and load completeness remain open; V02 screening foundation is not clinical validation or integrated safety enforcement. This document records approved design, not a claim that all components are implemented.
