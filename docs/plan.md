# Plan

Working backlog for OVRLOAD v2. Update this as items ship or get deferred. Domain language stays in `CONTEXT.md`; hard decisions stay in `docs/adr/`.

**Shipped work is not recorded here.** When an item ships, delete its entry — git history and the public FAQ page are the record. The only shipped facts that stay are live gates, baselines and environment constraints that still bind future work.

**Grill cleanup:** when a grilled feature ships, delete its `## Grill: …` section. Move any still-open deferred bullets into **Backlog**; do not keep decided implementation notes here.

**Notion inbox:** after pulling bullets from Notion [Ovrload](https://app.notion.com/p/3aae5dd99f0c80ad928ade1a5c6b0749) into this file, clear **only** the list items under `## Backlog:` — leave that header and a single empty bullet (`-`). Do not replace the whole page or delete child pages / other sections.

## Now

-

## Backlog

Single triage list — reprioritize across buckets as needed. **Features (FAQ)** are listed on the public help/FAQ page for beta testers. Notion [inbox](https://app.notion.com/p/3aae5dd99f0c80ad928ade1a5c6b0749) → pull new bullets into the right bucket below.

-

### Features (FAQ)

Open items only — `/beta-tester-faqs` is the record for what already shipped.

1. **Viewable Progression Data** — charts/tables/export; large feature, own grill later — deprioritized (low demand)
2. **Dropsets on supersets** — multi-segment dropsets inside a two-exercise superset round — deprioritized (low demand)

### Parked (internal — not on public FAQ)

- **Strava integration** — OAuth / direct sync / privacy grill later (manual `.fit` export + copy summary shipped)
- **Garmin sync** — after Strava; the manual `.fit` payload generator is the foundation
- **Ad-hoc / off-routine historical log (C2)** — log a lift not on a routine session; own grill (maybe after Play ad-hoc)
- **Benchmark exercises / 1RMs** — track reference lifts / estimated maxes; would also let a Last Set Hint translate a weight across rep ranges (Epley-style), which stays out of the hint until that exists
- **In-app product tour** — after the public `/tutorial` page; own grill
- **PT mode** — new user type; client roster; personal + client routines; PT→client share (includes client switching / former account switcher) — grill: [PT mode](#grill-pt-mode) (unpark when ready)
- **Exercise videos (PT)** — park until PT mode exists — grill: [Exercise videos](#grill-exercise-videos-pt)

### Code quality & security

- **PHP coverage gate (blocking)** — Sail: `npm run sail:coverage` → `coverage/index.html`; local baseline **92.28%**; `test:coverage:threshold` enforces the **91%** floor as a hard gate in CI. Next lever: ratchet to **92%** once the baseline clears it with headroom.
- **PHPStan level 7 (blocking)** — `composer analyse` runs it over `app/`, `tests/` and `database/`. Level 8 is the next ratchet but reports ~992 `Cannot access property … on …|null` errors, almost all in tests, so it is its own project.
- **Larastan unsigned-column typing** — `phpstan.neon` points at `database/migrations`, so `unsigned*Integer` columns type as `int<0, max>`. Narrow the assignment (`max(0, $x)`) instead of adding an `ignoreErrors` entry — the columns genuinely cannot hold negatives.
- **Infection mutation baseline** — Sail: `npm run sail:infection` / `composer test:infection` (scope: `Support` + `Policies` + domain `Services` via `infection.json5` → `coverage/infection.html`). **Covered MSI 79.53%** (1831 mutants, 2026-09-16) and **89%** on the 2026-11-28 full run (1598 mutants). PRs run `composer test:infection:diff` (`--git-diff-lines` vs the PR base SHA, `continue-on-error`, no MSI minimum). **Noise policy:** disable `PublicVisibility` / `UnwrapArrayValues` / `ReturnRemoval` / cast mutators / `ArrayItem`; ignore `ArrayItemRemoval` / `MethodCallRemoval` on `with|load|loadMissing|fresh` and `lockForUpdate`. `timeout` in `infection.json5` is **120s** — timed-out mutants are what later break the HTML report render, so keep it generous. **SQLite-unobservable mutants:** where a mutant only changes behaviour MySQL would enforce but SQLite compiles away (e.g. `lockForUpdate()`), mark that single node with a `// @infection-ignore-all` comment instead of widening the mutator config — see `RegistrationInviteService::resolve`.
- **CI quality auto-commit pushes with `GITHUB_TOKEN`** — `stefanzweifel/git-auto-commit-action@v7` declares **no `token:` input**, so it pushes with the `actions/checkout` token and does **not** re-trigger CI. Accepted: the `test`/`security` jobs in the same run check out the branch tip. Do **not** re-add `token:` (ignored — logs `Unexpected input(s) 'token'`) and do **not** move `CI_PUSH_TOKEN` onto `actions/checkout` — a stale PAT fails checkout for every run (that is why `ci.yml` pins the commit step to `github.token`). `CI_PUSH_TOKEN` is set but unused. If a re-trigger is ever needed, rotate the PAT first; the cleaner alternative is a blocking format **check** instead of an auto-commit.
- **GDPR (public launch)** — re-grill retention, cookie CMP, and processor DPAs before open registration; beta: privacy page + Account export/delete + invite cascade done
- **Dependency pins & advisories** — `typescript` stays 5.9 (latest `typescript-eslint` peer caps below 6) and `@types/node` stays 22 (matches `.nvmrc` / `engines`); the static-analysis trio is current at `larastan` 3.15.0 / `phpstan` 2.4.0 / `rector` 2.9.2 and moves in lockstep (Rector 2.9 rewrote ~32 files when it landed, and its PHP 8.5 pipe-operator rules were dropped from `rector.php`); 7 moderate dev-only `minimatch`/`glob` advisories remain with no non-breaking fix upstream; `optionalDependencies` keep the `@tailwindcss/oxide-linux-x64-gnu` / `lightningcss-linux-x64-gnu` platform pins (npm optional-deps workaround for native binaries). `.github/dependabot.yml` opens daily grouped PRs per ecosystem against `main` — no auto-merge.
- **GitHub settings (applied by hand, cannot be committed):** `quality`, `test` and `security` are required on `main`, the merge queue is on, and Laravel Cloud **Push to deploy is OFF** (so the CI deploy hook is the only deploy path). **Actions policy:** the repo allows GitHub-owned actions plus an explicit allowlist — `shivammathur/setup-php@*`, `stefanzweifel/git-auto-commit-action@*` and `googleapis/release-please-action@*` are allowlisted; a new third-party action has to be added there or the workflow fails to start (`startup_failure`, zero jobs). `LARAVEL_CLOUD_DEPLOY_HOOK` (created 2026-07-27) and `CI_PUSH_TOKEN` are **already set**; with push-to-deploy off, the CI hook is the only deploy path. Secret scanning + push protection are already on (public repo). `dependency-review`, `composer audit --locked`, `npm audit --audit-level=high` and the PHP coverage threshold all block now. The only remaining advisory gate is the PR-diff Infection run.

### Ops (internal)

- **Maintenance handoff plan** — reduce ongoing Cursor dependence so a human can keep the app running without constant AI spend
- **Storybook for components?** — component catalog to support human handover (from Notion inbox)

**Note (not backlog):** soft host cap ~100 accounts — prod Laravel Cloud Flex **512 MiB** app (~17 concurrent HTTP per replica) + MySQL **512 MiB** / **5 GB**. Pause / slow Admin invites before upgrading or asking for money. Not advertised on public FAQ.

## Backlog: 121 Feedback (gym owner)

Triaged 2026-08-28. Source: Notion [121 Feedback](https://app.notion.com/p/3cae5dd99f0c8077bed9d976fb53af77).

| Raw note                                       | Feature                                                                      |
| ---------------------------------------------- | ---------------------------------------------------------------------------- |
| PT mode; contacts; account switcher            | [PT mode](#grill-pt-mode)                                                    |
| Share workouts                                 | [PT mode](#grill-pt-mode) (PT→client; low demand for 1-2-1 individual share) |
| Videos; custom videos with routines            | [Exercise videos](#grill-exercise-videos-pt)                                 |
| Time range rather than reps; rest 60s circuits | Circuit blocks (rep and duration stations both supported)                    |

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
