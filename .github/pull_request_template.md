## What changed

<!-- One or two sentences. Link the issue if there is one. -->

## Checklist

- [ ] Branch cut from up-to-date `main`
- [ ] Commits are one logical change each (one reviewable slice per commit)
- [ ] Tests added or updated for behavior changes, and the affected suites pass
- [ ] `composer quality` passes locally, plus `npm run lint:check`, `npm run format:check` and `npm run typecheck`
- [ ] If a migration or backfill lands: re-seeded locally and the rollback path is sane

### User-visible feature or flow

Skip this block when the change is internal-only (refactor, tooling, tests).

- [ ] `resources/js/pages/Tutorial.vue` updated (user task, control or navigation used, limits and side effects)
- [ ] Tutorial TOC entry added or updated when the change deserves its own section
- [ ] `public/images/guide/` screenshots refreshed (desktop and mobile) wherever the UI changed
- [ ] `resources/js/pages/BetaTesterFaqs.vue` updated when the public FAQ/backlog represents the feature
- [ ] `CONTEXT.md` and/or `docs/adr/` updated when domain language or a hard decision moved
