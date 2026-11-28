# Persist Bump Records on confirmed bumps

Finished-workout history can edit working-set weight/reps and, when that workout is still the latest non-deload finish for its routine, re-evaluate progression (including offering to undo a bump that no longer applies). Inferring “a bump came from this workout” from current routine weights is brittle after manual routine edits or later changes. Confirmed bumps are therefore stored as **Bump Records** (workout ↔ routine exercise ↔ from/to) at confirm time; undo uses that record, not inference.

A history edit re-evaluates in both directions: it can offer new bumps (e.g. reps raised to Target after a sub-target finish) and undo a confirmed bump that no longer applies. New bumps are suppressed only while an unconsumed finish proposal is still pending for that workout, so carry-forward cannot overwrite a proposal the user has not yet answered.
