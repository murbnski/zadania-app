# AGENTS.md
- Stack: Laravel 13, PHP 8.3, Docker Compose (services: web, db).
- Workflow: Work on feature/chore branches and open PRs to main. Never commit directly to main.
- Security: Never read, print, or modify .env, secrets, or ~/.ssh files. Never run git reset --hard or destructive DB commands.
- Verification: Keep changes scoped to the task and ensure CI passes before merge.
