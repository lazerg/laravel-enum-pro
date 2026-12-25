@AGENTS.md

## Claude Code

- Project skills live in `.claude/skills/`. Use `add-helper` for a new public method, `fix-bug`
  for an issue, `benchmark` to measure a change and `support-laravel-version` when Laravel
  ships a new major.
- `.claude/settings.json` pre-approves the check commands, so they run without prompts.
- Mention `@claude` in an issue or a pull request to run Claude Code in GitHub Actions (see
  `.github/workflows/claude.yml`).
