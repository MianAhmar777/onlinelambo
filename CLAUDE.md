# OnlineLambo — Claude Code Instructions

## Git Workflow

Always use feature branches. Never commit directly to `main`.

1. Create a branch before making any changes:
   ```
   git checkout -b <type>/<short-description>
   ```
   Branch naming examples: `fix/forgot-password`, `feat/checkout-flow`, `chore/update-deps`

2. Commit changes on the feature branch.

3. Push the branch and open a PR into `main`:
   ```
   git push -u origin <branch-name>
   gh pr create
   ```

4. Do not push directly to `main`.
