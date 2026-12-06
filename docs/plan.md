# Plan

Working backlog for OVRLOAD v2. Update this as items ship or get deferred. Domain language stays in `CONTEXT.md`; hard decisions stay in `docs/adr/`.

**Grill cleanup:** when a grilled feature ships, delete its `## Grill: …` section. Move any still-open deferred bullets into **Backlog**; do not keep decided implementation notes here.

**Notion inbox:** after pulling bullets from Notion [Ovrload](https://app.notion.com/p/3aae5dd99f0c80ad928ade1a5c6b0749) into this file, clear **only** the list items under `## Backlog:` — leave that header and a single empty bullet (`-`). Do not replace the whole page or delete child pages / other sections.

## Now

-

## Backlog

Single triage list — reprioritize across buckets as needed. **Features (FAQ)** are listed on the public help/FAQ page for beta testers. Notion [inbox](https://app.notion.com/p/3aae5dd99f0c80ad928ade1a5c6b0749) → pull new bullets into the right bucket below.

-

### Features (FAQ)

Public order matches `/beta-tester-faqs`, including recently added items.

1. ~~**Exercise profiles**~~ — recently added
2. ~~**Add Historical Workouts**~~ — recently added
3. ~~**Custom user exercises**~~ — recently added
4. ~~**Add exercise in Play**~~ — recently added
5. ~~**Do groups later**~~ — recently added
6. ~~**Choose an alternate exercise for Deload sessions**~~ — recently added
7. **Gym dumbbell / rack inventory** — full rack range for run-the-rack / planning — deprioritized (low demand)
8. **Viewable Progression Data** — charts/tables/export; large feature, own grill later — deprioritized (low demand)
9. ~~**Circuit workouts**~~ — recently added
10. ~~**Skip a block and come back later in Play**~~ — shipped as **Do groups later**; kept on public FAQ as recently added
11. **Dropsets on supersets** — multi-segment dropsets inside a two-exercise superset round — deprioritized (low demand)
12. ~~**Routine Progression Style**~~ — recently added
13. ~~**Summary view of Routine**~~ — recently added (read-only `routines.show`; computed warm-up loads; entry from the Dashboard card)

### Parked (internal — not on public FAQ)

- ~~**Stepper controls for reps and sets**~~ — shipped (clearable +/− on sets/reps/floor; validate on save)
- ~~**Play quick-confirm (Target hit / Floor hit)**~~ — shipped (working: Target hit / Floor hit; warm-up: Done=target; Edit sheet; dropset/timed keep Done→sheet)
- ~~**Flexible block timing and entries**~~ — shipped (timed Singles + circuits ≥1 station; no new block type)
- **Strava integration** — OAuth / export / privacy grill later
- **Garmin sync** — after Strava
- **Ad-hoc / off-routine historical log (C2)** — log a lift not on a routine session; own grill (maybe after Play ad-hoc)
- **Benchmark exercises / 1RMs** — track reference lifts / estimated maxes
- **In-app product tour** — after the public `/tutorial` page; own grill
- **PT mode** — new user type; client roster; personal + client routines; PT→client share (includes client switching / former account switcher) — grill: [PT mode](#grill-pt-mode) (solo-lifter queue done; unpark when ready)
- **Exercise videos (PT)** — park until PT mode exists — grill: [Exercise videos](#grill-exercise-videos-pt)
- ~~**Routine Progression Style**~~ — shipped (per-routine style + mid-block; Training seeds new routines only)
- ~~**Per-profile Deload factors**~~ — shipped (weight/reps on Exercise Profile with auto-push; velocity on routine)

**Solo-lifter queue (updated 2026-10-28):** shipped Swap A↔B, Do groups later, Circuits, Progression Style, Stepper controls, timed Singles + 1-station circuits, Summary view. Dropped: Better History Edits, lbs, automatic circuit progression (reversed 2026-11-28 — rep-based circuit stations do carry forward and bump; CONTEXT/Tutorial/FAQ were aligned to the code), flaky-network drafts. Deprioritized (low demand): rack inventory, dropsets on supersets, Viewable Progression Data. Public FAQ feature list is clear of high-demand solo items.

### Code quality & security

- **PHP coverage baseline (advisory)** — Sail: `npm run sail:coverage` → `coverage/index.html`; local baseline **92.28%**; advisory **90%** floor via `test:coverage:threshold` (`continue-on-error`). Hard gates later.
- **Infection mutation baseline** — Sail: `npm run sail:infection` / `composer test:infection` (scope: `Support` + `Policies` + domain `Services` via `infection.json5` → `coverage/infection.html`). **Baseline 2026-09-16:** Covered MSI **79.53%** (1831 mutants; 1227 killed, 337 escaped, 82 timeouts, 178 skipped/slow, 7 ignored). Pilot Support/Policies escapes largely killed via policy/warm-up unit tests. **`WorkoutProgressionService` slice (2026-11-13):** filtered run Covered MSI **100%** (carry-forward via query + required `refresh()`, explicit `setGroup` check, PO empty-guard helpers). **`WorkoutSessionService` slice (2026-11-13):** Covered MSI **100%** (192 mutants; 109 killed, 0 escaped; dropped redundant pre-lock `removeAdHocBlock` guards that shadowed locked checks). **Routine block writers (2026-11-13):** `RoutineBlockExerciseWriter` + `RoutineBlockProfileGuard` Covered MSI **100%**; `RoutineBlockWriter` **100%** (was 89% — dropset index list, warm-up upper-only clamp, setup-after / fixed-weight asserts). **`ExerciseProfileService` slice (2026-11-13):** Covered MSI **100%** (119 mutants; 108 killed, 0 escaped, 11 ignored — preset stale fallback, archived assignment list, editor default list, slug suffix, warm-up storage shape, assignable status, update guards; dropped redundant `fresh()` before deload push). **`UserDataExporter` slice (2026-11-13):** Covered MSI **100%** (22 mutants; 15 killed, 0 escaped, 7 ignored — null profile enums/timestamps, profile name order, routine exercise and workout routine payloads). **Noise policy:** disable `PublicVisibility` / `UnwrapArrayValues` / `ReturnRemoval` / cast mutators / `ArrayItem`; ignore `ArrayItemRemoval`/`MethodCallRemoval` on `with|load|loadMissing|fresh` and `lockForUpdate`. Prefer killing real escapes with asserts. **PR diff Infection (2026-11-13):** pull requests run `--git-diff-lines` against the PR base SHA, reusing PHPUnit `--coverage-xml`, `continue-on-error`, no MSI minimum. Local: `composer test:infection:diff` (vs `origin/main`).
- ~~**Routine editor service seams (D3)**~~ — shipped (`RoutineEditorService` facade + block writers / profile guard / shape; see `docs/refactor/backend-tidy-plan.md`)
- ~~**Exercise-profile route auth (A4/A5)**~~ — shipped (policy `create` / `sync` / `archive`; `->can()` on settings routes; archive uses `archive` not `delete`)
- **Exercise profile assignment coverage (2026-11-28)** — filtered Infection on `ExerciseProfileAssignmentService`: 91 mutants / 20 escapes / Covered MSI **75%** → 100 mutants / 6 escapes / **93%** after `ExerciseProfileAssignmentServiceTest` (9 cases: ownership + archived guards, shared-recipe materialisation incl. warm-up positions and preserved setup-after flags, exercise ordering, derived vs explicit floor state, assigned-routine map, stale counts). `materializeSharedRecipe` now sets `set_count` from the steps it actually wrote (the raw recipe count disagreed when a step is skipped) and clears `has_setup_after_warm_up` when it wrote none. The remaining 6 escapes are behaviour-equivalent: the `whereHas` routine prefilter, the two empty-guard `return`s, the `&&`/`||` id guards (the swapped form differs only behind a fatal error) and the redundant `(bool)` cast on an already-boolean attribute.
- **RegistrationInviteService coverage (open)** — filtered Infection: 79 mutants, 10 escapes, Covered MSI **86%** (escapes at `:44` FalseValue, `:48` LogicalAnd, `:60` IfNegation, `:107`/`:111`/`:130` Increment/DecrementInteger, `:173` LogicalOr). Next coverage slice.
- **Workouts set-logging guards (2026-11-28)** — `WorkoutSetLogger`'s dropset guard was unreachable (`count(...) < 2` nested inside a `>= 2` branch); now a live up-front check, so a one-segment list fails instead of silently logging a zero-weight set. `deleteExistingSegments: false` documented as caller-cleared-only (`workout_set_segments` is unique per set + position). `WorkoutSnapshotService` delegates segment-length validation to the logger and keeps only its planned-dropset error. New `WorkoutSetLoggerTest` (13 tests) + `WorkoutSnapshotServiceTest` (3 tests). Changed-line Infection vs `main`: 19 mutants, 19 killed, Covered MSI **100%**.
- **Full-run Infection baseline (2026-11-28)** — 1598 mutants: 1016 killed, 125 escaped, 54 timeouts, 175 ignored, 228 slow; **Covered Code MSI 89%** (up from 79.53%). Full runs that produce timeouts die at the log-render stage ("Invalid position information" in `MutantExecutionResult::toColumn`, reached from `StrykerHtmlReportBuilder` for `MethodCallRemoval` mutants); `npm run sail:infection` now clears the previous reports first and prints the metrics itself, so a failed render warns instead of leaving stale HTML/JSON.
- **Infection report safety (2026-11-28)** — `npm run sail:infection` clears `coverage/infection.*` inside the container (infection writes them as root, so the host cannot unlink them), mirrors the whole run output while printing the Covered MSI itself, and exits 0 with an explanation when a run prints metrics but then dies writing its reports. Root cause of that crash: `StrykerHtmlReportBuilder` asks for a `MethodCallRemoval` mutant's ending column, and `toColumn()` throws when the recorded end offset is past the end of the file it re-reads — only seen after runs with timed-out mutants. **Next lever:** raise `timeout` in `infection.json5` (currently 30s) to cut the timeout count. No newer infection release to upgrade to (0.35.4 is latest as of 2026-11-28).
- **Routine-save N+1s (Sentry OVRLOAD-6 + OVRLOAD-5)** — saving a routine resolved every reference per block exercise and rewrote the block tree row by row, so `PUT /routines/{routine}` ran ~74 queries. Fixed: (1) the nested `#[Exists]` rules on `SyncBlockExerciseData` are gone, replaced by `RoutineBlockReferencesExist` (hooked through `SyncRoutineData::withValidator`), which resolves every `exercise_id` / `deload_exercise_id` / `exercise_profile_id` with one `whereIn` per table and keeps the original dotted error keys; (2) `RoutineReferenceSet` preloads the referenced exercises and profiles once per save, so the block writers assert against that set instead of running `Exercise::assertAvailableFor` plus a profile `find` per exercise; (3) `RoutineEditorService::sync` clears the old blocks with one mass delete (FK cascade drops the children); (4) `RoutineBlockWriter` plans the whole tree first (`PlannedRoutineBlock` / `PlannedRoutineSetGroup`) and writes it with one `insert` per table through `DB::table()` — enum/cast values are built explicitly and `created_at` / `updated_at` are set by hand, since bulk inserts bypass model casts and timestamps. `UpdateRoutineControllerTest` locks it in: dotted-key errors for unknown exercise/profile/deload ids, no per-item `exists` / `limit 1` queries, one delete, one insert per table, and the stored deload factors from the payload.
- **GDPR (public launch)** — re-grill retention, cookie CMP, and processor DPAs before open registration; beta: privacy page + Account export/delete + invite cascade done
- **Dependency sweep (2026-12-05)** — bumped everything in-range plus the majors that landed clean. **Composer:** `laravel/framework` 13.45, `inertiajs/inertia-laravel` 3.8, `phpunit` 13.5, `resend-php` 1.20, `sentry-laravel` 4.31, `laravel/boost` 2.11 (regenerated guidelines; added `infer-conventions` + `testing-best-practices` skills). `spatie/laravel-permission` **6.25 → 8.5**: v8 needs PHP ^8.3 / Laravel ^12|^13 and adds `spatie/laravel-package-tools`; **no DB change** (`teams` stays false, so the v8 migration stub is schema-identical), and the published config gained `models.team`, `models.default_model` plus the `RoleAttachedEvent`-style event names. **npm:** `vite` 8 (rolldown-based), `laravel-vite-plugin` 3, `vite-plugin-pwa` 2, `vitest` + `@vitest/coverage-v8` 5, `happy-dom` 21, `vue-tsc` 3, `eslint` 10 (+ `@eslint/js` 10, `eslint-plugin-vue` 10), `@vueuse/core` 15, `lucide-vue-next` 1.0, `concurrently` 10, `prettier-plugin-tailwindcss` 0.8, `reka-ui` 2.12, `tailwindcss` 4.3 (all verified by `typecheck` + `lint` + 404 Vitest tests + `build` + PHPUnit 729 + 22 Playwright e2e tests). **Forced code changes:** `restAlert.test.ts` `AudioContext` stubs are now constructible function mocks (vitest 5 no longer treats an arrow-function mock as `new`-able); `tsconfig.json` `types` gained `node` (happy-dom 21 stopped leaking ambient Node types); two files re-formatted by the newer Prettier; `e2e/workout.spec.ts` `clearInProgressWorkout` now asserts `toHaveCount(0)` on the Abandon button instead of `not.toBeVisible()` — the page button and the dialog's button briefly co-exist while the dialog unmounts, and the bumped stack shifted that window enough to trip Playwright strict mode (the app itself closes the dialog and discards correctly, confirmed in-browser). Cleared the critical `tinypool` advisory and the `minimatch` advisories that came via `vue-tsc`/`glob`. **Deliberately deferred:** `larastan` stays 3.10 / `rector` 2.5.7 / `phpstan` 2.2.5 — rector 2.9 (which the newer phpstan requires) rewrites 32 files (`!$x instanceof Foo`, `expectExceptionMessage` → `expectExceptionMessageIsOrContains`), and rector 2.5.7 cannot run against phpstan 2.4 at all (`RichParser::$container` gone), so the three move together in a follow-up; `typescript` stays 5.9 because the latest `typescript-eslint` peer caps at `<6.1.0` (TS 7 would break lint); `@types/node` stays 22 to match `.nvmrc`/`engines`; 7 moderate `minimatch`/`glob` advisories remain in dev-only tooling (`@vue/test-utils` → `js-beautify`, `workbox-build`, `eslint`) with no non-breaking fix upstream. **Residual:** root `optionalDependencies` still pin `@rollup/rollup-linux-x64-gnu` at `4.9.5`; that pin is inert (rollup resolves its own nested binary) and is a candidate cleanup.

- **Quality automation, tier 1 (2026-12-06)** — shipped on `chore/quality-automation-tier1`:
  - **PHPStan level 7 + `vue-tsc` are blocking** in `ci.yml` (were advisory). The 18 outstanding L7 errors were cleared first: prescription-mode reads now use a `PrescriptionMode` instance check instead of casting the enum to string, `ExerciseSeeder` sets the muscle-group FKs with `forceFill` (Larastan types the ids as plain `int`), `RoutineBlockWriter` annotates its `exercises` list, `RoutineSeeder` drops `array_values()` on an already-list parameter, `WarmUpStepSupport::normalize()` loses its inaccurate array docblock, and the touched tests annotate the session array / use `refresh()` / `forceFill` the nullable enums. **Level 8 is the next ratchet but reports ~992 errors**, almost all `Cannot access property … on …|null` in tests, so it is its own project.
  - **Frontend coverage floor** — `vitest.config.ts` thresholds (statements/lines 80, functions 84, branches 73) sit just under the 2026-12 baseline (80.58 / 80.06 / 84.62 / 73.67). CI runs `npm run test:coverage` so the floor gates.
  - **Security scanning** — `codeql.yml` (PHP is **not** a CodeQL language, so it scans JavaScript/TypeScript, which also picks up the `.vue` pages; PHP SAST stays PHPStan), `dependency-review.yml` on pull requests, a `security` job running `composer audit` + `npm audit --audit-level=high`, and a `gitleaks` staged scan in `.githooks/pre-commit`.
  - **CI speed + deploy safety** — Composer download and Playwright browser caches; the `deploy` job now **fails closed** (`exit 1` + `::error::`) when `LARAVEL_CLOUD_DEPLOY_HOOK` is unset instead of silently exiting 0.
  - **CI-only failures exposed by flipping advisories to blocking** — the `quality` job never generated the git-ignored Wayfinder helpers, so `vue-tsc` was always failing there (`Cannot find module '@/routes'`); it now runs the same `.env` + `wayfinder:generate` bootstrap as the test job. And `composer audit` needs `--locked` when nothing is installed, so the security job runs `composer audit --locked`.
  - **PR hygiene + DX** — `.github/pull_request_template.md` (mirrors the repo rules: one slice per commit, tests, tutorial/guide-image/FAQ follow-ups), `.github/CODEOWNERS`, `.vscode/extensions.json` + `settings.json` (now tracked via `.gitignore` negations), `composer check` and `npm run check` one-shot gates, and a faster pre-commit hook (staged-file lint only; CI owns the whole-repo check).
- **Laravel Cloud MCP** — registered as `laravel-cloud` (`https://cloud.laravel.com/mcp`, remote HTTP + OAuth) in `.cursor/mcp.json` and the workspace-root `.mcp.json`. This is the **management** MCP (apps, environments, deployments); the server at `laravel.com/cloud/docs/mcp` is a read-only Mintlify *docs* server and cannot change anything. Access is per-organization and OAuth-scoped (Full access / Read and write / Read only / No access) — pick **Read only** unless the agent should act, since Cloud bills for created resources and Full access allows deletions. The deploy hook can be turned on without the dashboard: the Cloud API's `PATCH /environments/{environment}` takes `uses_deploy_hook` and `uses_push_to_deploy`, so enabling the hook + disabling push-to-deploy is one call (or one prompt once the MCP is connected).
- **GitHub settings still to apply by hand (can't be committed):** require the `quality`, `test` and `security` checks on `main`; turn on the merge queue. `LARAVEL_CLOUD_DEPLOY_HOOK` (created 2026-07-27) and `CI_PUSH_TOKEN` are **already set**, so the deploy job's fail-closed branch is only a safety net — verify **Push to deploy is OFF** in Laravel Cloud (Settings > Deployments), otherwise every merge to `main` deploys twice (once from push-to-deploy, once from the CI hook). Secret scanning + push protection are already on (public repo). `dependency-review`, `composer audit --locked` and `npm audit --audit-level=high` all block now. The only remaining advisory gates are the PHP coverage threshold and the PR-diff Infection run (consider making PHP coverage hard next).

### Ops (internal)

- **Maintenance handoff plan** — reduce ongoing Cursor dependence so a human can keep the app running without constant AI spend
- **Storybook for components?** — component catalog to support human handover (from Notion inbox)
- ~~**Business card / flyer design, logo files somewhere**~~ — done
- ~~**Automated dependency updates**~~ — done: `.github/dependabot.yml` opens **daily** PRs for `composer`, `npm` and `github-actions` against `main` (no auto-merge; each PR runs `ci.yml`). Minor/patch are grouped per ecosystem, `larastan`/`rector`/`phpstan` are grouped so they move in lockstep, and `@types/node` / `typescript` majors stay ignored per the 2026-12-05 sweep (Node 22 pin, `typescript-eslint` peer cap). `compose.yaml` images are left out — Sail generates them.

**Note (not backlog):** soft host cap ~100 accounts — prod Laravel Cloud Flex **512 MiB** app (~17 concurrent HTTP per replica) + MySQL **512 MiB** / **5 GB**. Pause / slow Admin invites before upgrading or asking for money. Not advertised on public FAQ.

## Backlog: 121 Feedback (gym owner)

Triaged 2026-08-28. Source: Notion [121 Feedback](https://app.notion.com/p/3cae5dd99f0c8077bed9d976fb53af77).

| Raw note                                       | Feature                                                                      |
| ---------------------------------------------- | ---------------------------------------------------------------------------- |
| PT mode; contacts; account switcher            | [PT mode](#grill-pt-mode)                                                    |
| Share workouts                                 | [PT mode](#grill-pt-mode) (PT→client; low demand for 1-2-1 individual share) |
| Videos; custom videos with routines            | [Exercise videos](#grill-exercise-videos-pt)                                 |
| Time range rather than reps; rest 60s circuits | Circuit blocks (shipped)                                                     |

## Grill: PT mode

**Motivation:** Gym-owner 1:1 — PTs need to manage many clients and their programmes, not just their own training.

**Decided (2026-10-28, high level):**

- **Stance:** product extends to trainers; solo UX unchanged; lifters stay the core.
- **Target:** one pilot gym, invite-only. No billing.
- **PT** = flag on **User**, set by an admin toggle in Admin. No self-serve PT signup. PTs can still train personally.
- **Client** has two kinds:
  - **Managed** — a User row with no login, owned by exactly one PT. All routine/workout/progression logic reused.
  - **Linked** — a normal User who accepts a PT link (consent) and can unlink any time; history stays with the client.
- **Claim path:** a managed client can later gain a login and keep history (designed now, built later).
- **Acting as a client:** PT writes only to managed clients, via a context switch (stays signed in as self; persistent "Acting as <client>" banner; one-tap return). For linked clients the PT gets read-only history and can assign routine copies; never logs or edits as them.
- **Assigned routines:** one-way copy into the client's account; client owns and edits it; no sync back. Updates = assign a new copy.
- **Roster:** one PT per client. Managed clients count toward the ~100-account soft cap. Config limit **25 per PT** (no UI).
- **GDPR (beta):** PT confirms client consent when creating a managed client; PT can export/delete any managed client; deleting a PT prompts export first, then deletes their managed clients. Full retention/processor re-grill stays on the public-launch item.
- **Naming:** **PT** and **Client** in `CONTEXT.md` (UI copy: "Trainer" / "Client"). Avoid Athlete, Member, Customer.
- **Out of v1:** PT notes, messaging, scheduling, billing, videos, group clients (group = N individual assignments).
- **Public docs:** nothing on FAQ/tutorial until slice 1 ships; then document per the tutorial rule.

**Open:**

- **Slice order / implementation sequencing** — deferred. Proposed: (1) PT flag, roster, managed clients, switching; (2) link login clients with consent; (3) assign copies + read-only linked history.
- Unpark from Parked once slice order is agreed.

## Grill: Exercise videos (PT)

**Motivation:** Gym-owner 1:1 — attach demo/form videos to exercises or routines.

**Scope sketch (initial):**

- User-uploadable **video on an exercise** (or routine context TBD).
- Restrict to **PT mode** first — PTs film demos for clients; not a general social upload surface.
- Tied to routines the PT assigns (raw note: “save custom videos to go along with routines”).

**Open (grill later):**

- Storage and delivery: object storage, CDN, transcode, size/duration limits, cost at ~100 users
- Who uploads, who views (PT only vs client sees assigned video)
- Attach to shared catalog exercise vs custom exercise vs routine block
- Privacy, retention, delete on client unlink
- MVP: embed external URL (YouTube/Vimeo) vs hosted upload

## Grill: Routine Progression Style

**Motivation:** Notion inbox “Progression type override per workout” — one Training default is too coarse; programmes differ (e.g. strength vs accessories).

**Decided (2026-09-29):**

- Own **Progression Style** + Progressive Overload **mid-block** (Ask/Auto) on the **Routine**; snapshot onto the Workout at start (same as today, but source is the routine).
- Training keeps those two knobs as **seeds for new routines only** (edits do not rewrite existing routines).
- Domain name stays **Progression Style** (not “progression type”).
- Not a per-start chooser and not an edit of an already-snapshotted workout.

**Shipped:** columns on `routines`, backfill from user Training defaults, editor UI, create/duplicate/sync, WorkoutService reads from routine.
