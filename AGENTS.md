# AGENTS.md
- Stack: Laravel 13, PHP 8.3, Docker Compose (services: web, db, redis).
- Workflow: Work on feature/chore branches and open PRs to main. Never commit directly to main.
- Security: Never read, print, or modify .env, secrets, or ~/.ssh files. Never run git reset --hard or destructive DB commands.
- Verification: Keep changes scoped to the task and ensure CI passes before merge.
- Laravel conventions: Follow the `laravel-best-practices` skill in `.claude/skills`. The rules below win where they differ.
- Tests: Use PHPUnit classes in `tests/`, not Pest syntax.
- Cache: Store arrays or scalars, not models or other objects (`serializable_classes` is `false` in `config/cache.php`).
- Environment files: Do not run `php artisan env:encrypt` or `env:decrypt`.
