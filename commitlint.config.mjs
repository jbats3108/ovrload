/**
 * Conventional Commits — enforced in two places:
 *   - .githooks/commit-msg          lints the message before each local commit
 *   - .github/workflows/commitlint.yml  lints pull request titles
 *
 * This matters because squash-merges use the pull request title as the commit
 * on main, and release-please derives the version bump and changelog from those
 * messages. A non-conventional title silently produces an empty release.
 */
const config = {
    extends: ['@commitlint/config-conventional'],
};

export default config;
