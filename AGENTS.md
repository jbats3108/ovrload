# AGENTS.md

## Cursor Cloud specific instructions

This is **OVRLOAD** (repo: ovrload): a Laravel 13 (PHP 8.5) backend with an Inertia + Vue 3 + TypeScript frontend bundled by Vite. Local development runs via **Laravel Sail** (Docker): PHP app, MySQL, Redis, Mailpit, queue worker, and Vite.

### Running the app (development)
- Primary: `npm run sail:up` — laptop-first Sail (`sail up -d --wait`, localhost Vite HMR). App http://localhost:8000; Vite HMR http://localhost:5173; Mailpit http://localhost:8025.
- First-time: copy `.env.example` → `.env` if needed, `php artisan key:generate`, then `./vendor/bin/sail build`, `npm run sail:up`, `./vendor/bin/sail npm install` (if `node_modules` missing), `./vendor/bin/sail artisan migrate --seed`.
- Artisan / Composer / npm inside Sail: `./vendor/bin/sail artisan …`, `./vendor/bin/sail composer …`, `./vendor/bin/sail npm …`. Optional shell alias: `alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'`.
- Phone / LAN (opt-in): `npm run sail:up -- --lan` or `npm run sail:lan` when Sail is already up (re-detects LAN IP into `VITE_DEV_HOST`; Laravel follows browser Host via `UseRequestRootUrl`). Back to laptop-only: `npm run sail:localhost`. Override: `VITE_DEV_HOST=192.168.x.x npm run sail:lan`.
- Prefer `npm run sail:up` over raw `./vendor/bin/sail up -d` — it normalises `.env`, waits for healthy MySQL/Redis, and restarts Vite so `public/hot` matches.
- Host fallback (no Docker app stack): `composer run dev` / `dev:lan` — prints a Sail preference notice; uses host PHP + Vite. Point `.env` at SQLite / `127.0.0.1` Redis/mail as needed (see comments in `.env.example`).
- Without Vite running, the app expects a production build (`npm run build` / `sail npm run build`, output in `public/build/`).
- **Linux Sail gotchas:** (1) Docker Desktop: `docker context use default` if containers fail to start. (2) Permission errors on `storage/` / `bootstrap/cache`: set `SUPERVISOR_PHP_USER=root` in `.env`. (3) Free host ports 8000 / 3306 / 6379 / 5173 / 1025 / 8025; remove old ad-hoc `ovrload-mailpit` container if present. (4) Do not run Compose as root — Sail maps `WWWUSER`/`WWWGROUP` from your UID/GID. (5) Phone access needs host firewall allowing :8000 and :5173 on the LAN.
- Seeded login (from `database/seeders/UserSeeder.php`): `admin1@test.com` / `password` (admin) and `user1@test.com` / `password` (regular user). `user2@test.com` / `password` has **no default exercise profile**, no demo routines, and one unused custom profile (**Deletable Test**) for Preferences / create-routine testing. Registration is invite-only: leave `REGISTRATION_INVITE` empty locally (no public signup). Admins create one-time links under **Admin → Invites** (email via Resend in prod; Copy / Resend). Optional master bootstrap secret: set `REGISTRATION_INVITE` in prod `.env` manually if needed.
- Demo routines (from `RoutineSeeder`, owned by `user1@test.com`): **Barbell Strength** (plates + WU first block only; progressive auto), **Dumbbell Accessories** (DB + 28.75 dip, WU all blocks; progressive ask), **Superset Pump** (supersets, WU on some; straight), **Dropset Finishers** (mixed dropsets; straight), **Circuit Conditioning** (mixed reps/duration stations; straight). The same seeder also backdates one finished workout per demo routine — **Barbell Strength** (~58 min real window), **Circuit Conditioning** (~32 min, rep + timed stations) and **Superset Pump** (historical: `started_at == finished_at`) — so History, progression and the `.fit` export have data without playing a session. Sets are logged one rep under target so the seeded routine weights never bump or carry forward. Re-seed with `./vendor/bin/sail artisan db:seed --class=RoutineSeeder`.
- Shared exercise catalog: default `database/data/exercises.json` (174 curated commercial-gym lifts from the original short list + selective free-exercise-db picks). Loaded by `ExerciseSeeder` on re-seed (upsert / restore soft-deleted shared rows; does not prune extras). Edit the JSON and re-seed to refresh local/shared catalog data.

### Testing / linting / building (see `composer.json`, `package.json`, CI in `.github/workflows/`)
- Tests: `./vendor/bin/phpunit` (or `composer test`). Uses an in-memory SQLite DB.
- Gotcha: several feature tests render Inertia pages and require the Vite manifest. Run `npm run build` at least once before `phpunit`, otherwise ~8 tests fail with "Vite manifest not found". CI builds assets before running tests.
- Coverage (Sail / PCOV): with Sail up, `npm run sail:coverage` or `composer test:coverage` writes HTML/Clover/Crap4j under `coverage/` (open `coverage/index.html` / `coverage/dashboard.html` for CRAP). `composer test:coverage:check` / `npm run sail:coverage -- --check` enforces a **91%** floor. CI prints coverage, uploads the HTML artifact, and runs `composer test:coverage:threshold` as a **blocking** gate (same 91% floor; below-floor fails the test job).
- Mutation testing (Sail / Infection): `npm run sail:infection` / `composer test:infection` mutates `Support` + `Policies` + domain `Services` (`infection.json5`); HTML/log under `coverage/infection*`. Covered MSI baseline **79.53%** (2026-09-16; 1831 mutants). `composer test:infection:diff` mutates lines changed vs `origin/main`. Pull requests run that diff filter against the PR base SHA (`continue-on-error`, no MSI minimum).
- Backend quality: `composer quality-fix` (Rector→Pint×2) / `composer quality` (fix then PHPStan) / `composer analyse` / `composer refactor` / `composer refactor:dry`. CI applies fixes (Rector→Pint×2, ESLint→Prettier) and auto-commits; **PHPStan (level 7), `vue-tsc` and the PHP coverage threshold block CI**, while only the PR-diff Infection run stays advisory (`continue-on-error`). Larastan level 7 with `parseModelCastsMethod: true` and `databaseMigrationsPath`, so `unsigned*Integer` columns type as `int<0, max>` — narrow those assignments with `max(0, ...)` rather than adding an `ignoreErrors` entry. Rector skips coding-style rules so Pint owns formatting. Level 8 is the next ratchet but currently reports ~992 nullable-`Model` errors, mostly in tests.
- Frontend lint/format: `npm run lint` (eslint) and `npm run format:check` / `npm run format` (prettier).
- Frontend tests: `npm run test` (Vitest unit/component), `npm run test:coverage` (same run with a statements/lines **80**, functions **84**, branches **73** floor that CI enforces), `npm run typecheck`, `npm run test:e2e` (Playwright; runs migrations + seed via `e2e/global-setup.ts`). One-shot local gates: `npm run check` (lint + format + typecheck + tests) and `composer check` (Pint `--test` + PHPStan).
- Security CI: `.github/workflows/codeql.yml` scans `javascript-typescript` (PHP is **not** a CodeQL language, so PHP SAST stays with PHPStan; the JS/TS extractor also reads `.vue`). These all **block** CI: `composer audit --locked`, `npm audit --audit-level=high` (lock-file audits need no install; 7 moderate dev-only `minimatch`/`glob` advisories sit below the npm gate), and `.github/workflows/dependency-review.yml` (`fail-on-severity: high`). Secret scanning and push protection are **already on** — this is a public repo, so GitHub enables both automatically (verify with `gh api repos/{owner}/{repo} --jq .security_and_analysis`).
- **After any local Playwright run that refreshes the DB** (`migrate:fresh` / `E2eSeeder`, including when the agent runs e2e): restore the full local catalog with `./vendor/bin/sail artisan migrate:fresh --seed --force` before handing back. E2e uses a slim exercise set; leaving it in place breaks normal local browsing until re-seeded.

### Non-obvious notes
- `resources/js/{actions,routes,wayfinder}/` are generated by Laravel Wayfinder (`php artisan wayfinder:generate --with-form`, or automatically by the Vite plugin on `dev`/`build`). They are git-ignored build artifacts, so regenerate them (or run `npm run dev` / `npm run build`) before `npm run typecheck` or `npm run test` on a fresh checkout.
- `public/build/` and `.env` are git-ignored; the update script recreates `.env` and the app key when missing. Local app DB is MySQL via Sail (see `.env.example`); PHPUnit still uses in-memory SQLite.

## Agent skills

Path-scoped app conventions (Spatie Data, FE domain modules) live in `.cursor/rules/` and load when matching files are in context — not restated here. Long-form: `docs/adr/0001-…`, `docs/adr/0005-…`.

### Issue tracker

Issues live in GitHub Issues for `jbats3108/ovrload` (via `gh`). See `docs/agents/issue-tracker.md`.

### Domain docs

Single-context layout (`CONTEXT.md` + `docs/adr/` at repo root). See `docs/agents/domain.md`.

### Plan / backlog

Active product backlog: `docs/plan.md`. Prefer updating that file over inventing a parallel todo list in chat.

**Notion inbox:** page [Ovrload](https://app.notion.com/p/3aae5dd99f0c80ad928ade1a5c6b0749). When pulling items into `docs/plan.md`, clear **only** bullets under `## Backlog:` afterward; leave the header and one empty bullet (`-`). Preserve child pages and all other page content — never `replace_content` the whole page for inbox sync.

### Code review

Staged full-app / domain-slice reviews use `.cursor/rules/code-review.mdc` (authz, races, tests, FE double-submit). Domain slices 1–5 + cross-cutting FE guards are done; remaining parked items live under **Code quality & security** in `docs/plan.md`.

### Git branches

If the current branch is `main` and the chat starts implementation work, create and check out a new task branch from up-to-date `main` first. See `.cursor/rules/git-branch-from-main.mdc`.

### Atomic stages + commits

Default delivery for multi-step features: implement in small stages and **commit after each stage** (not one giant commit at the end). See `.cursor/rules/atomic-implementation-stages.mdc`.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `vendor/bin/sail composer show --direct` to list direct dependencies with versions, or `vendor/bin/sail composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `vendor/bin/sail npm run build` or ask the user to run `vendor/bin/sail npm run dev` or `vendor/bin/sail composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `vendor/bin/sail artisan route:list`). Use `vendor/bin/sail artisan list` to discover available commands and `vendor/bin/sail artisan [command] --help` to check parameters.
- Inspect routes with `vendor/bin/sail artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `vendor/bin/sail artisan config:show app.name`, `vendor/bin/sail artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `vendor/bin/sail artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `vendor/bin/sail artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== sail rules ===

# Laravel Sail

- This project runs inside Laravel Sail's Docker containers. You MUST execute all commands through Sail.
- Start services using `vendor/bin/sail up -d` and stop them with `vendor/bin/sail stop`.
- Open the application in the browser by running `vendor/bin/sail open`.
- Always prefix PHP, Artisan, Composer, and Node commands with `vendor/bin/sail`. Examples:
    - Run Artisan Commands: `vendor/bin/sail artisan migrate`
    - Install Composer packages: `vendor/bin/sail composer install`
    - Execute Node commands: `vendor/bin/sail npm run dev`
    - Execute PHP scripts: `vendor/bin/sail php [script]`
- View all available Sail commands by running `vendor/bin/sail` without arguments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `vendor/bin/sail artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `vendor/bin/sail artisan list` and check their parameters with `vendor/bin/sail artisan [command] --help`.
- If you're creating a generic PHP class, use `vendor/bin/sail artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `vendor/bin/sail artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== wayfinder/core rules ===

# Laravel Wayfinder

Use Wayfinder to generate TypeScript functions for Laravel routes. Import from `@/actions/` (controllers) or `@/routes/` (named routes).

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/sail bin pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/sail bin pint --test --format agent`, simply run `vendor/bin/sail bin pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `vendor/bin/sail artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `vendor/bin/sail artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/sail bin phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-vue/core rules ===

# Inertia + Vue

Vue components must have a single root element.
- IMPORTANT: Activate `inertia-vue-development` when working with Inertia Vue client-side patterns.

</laravel-boost-guidelines>
