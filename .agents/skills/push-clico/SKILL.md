---
name: push-clico
description: Audit outgoing commits, verify remote divergence and hygiene, and safely push branches (plus explicitly approved tags) to origin. Use when the user asks to push Clico commits.
---

# Push Clico

1. Check `git remote -v`, `git status -sb`, `git branch --show-current`, and `git fetch origin`. Stop if behind or diverged.
2. Inspect every outgoing commit for Conventional Commits 1.0.0, secrets, `.envrc`, `.local-lab/`, `*.iso`, and public repo hygiene.
3. Check pending tags (opt-in only; never `git push --tags`).
4. Confirm target branch, commit list, and any approved tags before running `git push`.
5. Never force-push `main`.
