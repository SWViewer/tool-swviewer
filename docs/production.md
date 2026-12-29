# Production

## Inventory

Run **Actions → Inventory production → Run workflow** from `main`. The workflow reads the production checkout as `swviewer` over SSH. It runs Git with optional index updates disabled. It does not fetch into production, change files, restart the service or access a database.

Before the first run, configure the `production-inventory` GitHub environment. Restrict it to `main`, require maintainer review where available, and set the `TOOLFORGE_SSH_USER` variable and the `TOOLFORGE_SSH_KEY` and `TOOLFORGE_KNOWN_HOSTS` secrets. The SSH identity needs permission to run `become swviewer`. A personal key can grant more access than the inventory uses. Keep it out of repository-wide secrets.

The run summary compares production HEAD with `master` and lists local changes using [Git's two-column status](https://git-scm.com/docs/git-status#_short_format). The first column describes staged changes and the second describes working-tree changes. `??` means untracked and `!!` means ignored.

The summary names paths known to GitHub and six previously reported OAuth2 paths. Other paths appear only as counts. File contents are never uploaded. A translation match covers the working file only. Review staged changes separately, inspect withheld paths privately, and keep configuration and secrets out of Git. A clean inventory alone does not authorize a production release.

## Reconcile before the first release

After all implementation PRs are complete, rerun **Inventory production** from `main` to compare the live checkout with `master`. Keep `PRODUCTION_DEPLOY_ENABLED` unset until reconciliation and rollback checks are complete.

1. Compare production changes with `master`. Check the staged and working copies separately, including translations that already match `master`.
2. Review the untracked OAuth2 files and all withheld paths privately. Preserve Toolforge-only files before changing the checkout. Submit application changes through reviewed PRs and keep secrets outside Git.
3. Run the inventory again. Resolve any remaining staged, unstaged or untracked changes and confirm that ignored files can stay in place.
4. Verify the production `origin`, compatibility of the shared `$HOME/vendor` directory and the rollback procedure. Review other tools that use the directory before replacing any dependencies.

## Releases

**Deploy production** is manual and disabled by default. Run it from `main` for validation only. Enter a full 40-character commit SHA from the first-parent history of `master`. Select the merge commit for a merged PR. The revision must include the production revision header.

The workflow leaves `$HOME/vendor` and `$HOME/security` untouched.

1. Merge the reviewed workflow and application changes into `master`. Protect `master` and require passing checks.
2. Create a separate [production environment](https://docs.github.com/en/actions/reference/workflows-and-actions/deployments-and-environments) restricted to the `master` branch. Configure required reviewers, prevent self-review and disable administrator bypass. Set the environment variable `TOOLFORGE_SSH_USER` and environment secrets `TOOLFORGE_SSH_KEY` and `TOOLFORGE_KNOWN_HOSTS` for access to `swviewer`.
3. Leave the repository variable `PRODUCTION_DEPLOY_ENABLED` unset until cutover is approved. Set it to `true` only when ready. Removing it disables future deployments.
4. Run **Actions → Deploy production** from `master`. The reviewer should verify the selected SHA and inventory before approving. The job checks GitHub's approval history before opening SSH.

Deployment stops on staged, unstaged or untracked changes, missing configuration files, divergent history or a downgrade. Git refuses to overwrite ignored files. The workflow records the previous and selected commits and verifies the public login page and `X-SWViewer-Revision` header. If verification fails after checkout, the selected commit may already be live. Check the run log and production inventory before recovery. There is no automatic rollback.
