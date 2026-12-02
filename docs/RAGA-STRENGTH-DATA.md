# Strength data contract

Garmin first. Observed activity type strength_training is confirmed in RAGA training output. The current importer preserves the activity type, duration and HR but does not import exercise sets, repetitions, weights or muscle groups. The Python sync retrieves activity details and splits for at most 15 activities per run; these are not evidence of exercise-set availability.

StrengthExposureService separates recorded session frequency and duration from running distance and physiological load. Zero recorded sessions does not prove no training; sync coverage is unknown. Duration is derived from stored start/end (Garmin duration field), not verified wall-clock elapsed time. Mechanical load remains null; HR and Garmin aerobic load cannot substitute for it.

Next: inspect installed Garmin client version and supported exercise-set endpoint, validate actual response with consent, document units and missing semantics, preserve stable external activity identity, import sets transactionally and test repeat sync. Never invent exercises, weights or RIR. Manual input only for missing details. Integrate strength into athlete profile, weekly plan and fatigue context after validation; avoid heavy novel exercise near race. Include cycling, walking, hiking and indoor cardio separately. No new strength prescription or production data migration in this step.
