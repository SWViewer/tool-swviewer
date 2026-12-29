SWViewer is a user friendly webapp that is used to detect and revert vandalism, spam, and other types of unconstructive edits made at various Wikimedia projects. With simple and intuitive UI, you can monitor changes in real-time. In doing so, it provides a lot of features; such as rollback, speedy deletion, edit source.

Read more at https://meta.wikimedia.org/wiki/SWViewer 

## PHP dependencies

The read-only preview runs without Composer or credentials. To check the OAuth client locally, use PHP 8.1 or later in the 8.x series with cURL and [Composer 2](https://getcomposer.org/download/). Run these commands from the repository root.

```sh
composer validate --strict
composer install --no-dev --prefer-dist --no-plugins --no-scripts
php tests/dependencies.php
```

The test uses dummy values and makes no OAuth requests. Commit changes to `composer.json` and `composer.lock` together. Keep `vendor/` out of Git.

### Toolforge staging

**Deploy staging** resolves the selected branch, commit or PR to a commit SHA. A GitHub Actions job without SSH credentials builds that revision's locked dependencies with PHP 8.2 and Composer 2. A missing lockfile or failed build stops deployment before SSH.

The deployment job sends the packaged dependencies over SSH to `swviewer-test`. It checks the autoloader, installs the packages in `$HOME/vendor` and checks out the same commit in `$HOME/public_html`. The first deployment preserves any existing unmanaged vendor directory as `$HOME/vendor.before-actions`. Revisions without `composer.json` skip dependency installation. The Toolforge login shell needs neither PHP nor Composer.

The production tool has a shared vendor directory. Review its other consumers before replacing any production dependencies.

### Staging sign-in

Staging sign-in verifies a Wikimedia username and opens the read-only preview. The preview also works anonymously. Staging discards the access token after identification and does not load production settings or presets.

Only enable sign-in when every revision deployed to `swviewer-test` is trusted. PHP from a deployed pull request can read credentials available to the tool, even outside `public_html`.

1. [Register a separate Wikimedia consumer](https://meta.wikimedia.org/wiki/Special:OAuthConsumerRegistration/propose) for SWViewer staging. Select OAuth 1.0a and user identity verification only, without private information. Leave owner-only mode off.
2. Set the callback to `https://swviewer-test.toolforge.org/php/oauth.php` and enable [use as prefix](https://www.mediawiki.org/wiki/OAuth/For_Developers#Registration). SWViewer sends this full URL when requesting a token.
3. In the `swviewer-test` account, create `$HOME/security/staging-oauth.ini` with permissions `0600`. Use only the staging consumer's credentials. Keep them out of Git and workflow logs.

   ```ini
   consumer_key = "STAGING_CONSUMER_KEY"
   consumer_secret = "STAGING_CONSUMER_SECRET"
   ```

4. Run **Deploy staging** to install the dependencies. Sign in from [staging](https://swviewer-test.toolforge.org/) or the PR preview banner with your usual Wikimedia account. Confirm the banner shows your username. Sign out and confirm you return to the staging login page. Removing the INI file disables new sign-ins.

If the banner reports missing Composer dependencies, check **Prepare staging dependencies** and **Deploy to swviewer-test** in the workflow log. Confirm the tool can read `$HOME/vendor/autoload.php`. For missing or incomplete credentials, check the INI file's location, permissions and field names without printing its contents.

### Preview preferences

Signed-in staging previews remember theme and language in this browser, separately for each Wikimedia username. The preferences survive sign-out and can be removed by clearing site data for `swviewer-test.toolforge.org`. Local and anonymous previews reset on reload. Staging never reads or updates production preferences, presets or database records.

## Production inventory

Run **Actions → Inventory production → Run workflow** from `main`. The workflow reads the production checkout as `swviewer` over SSH. It runs Git with optional index updates disabled. It does not fetch into production, change files, restart the service or access a database.

Before the first run, configure the `production-inventory` GitHub environment. Restrict it to `main`, require maintainer review where available, and set the `TOOLFORGE_SSH_USER` variable and the `TOOLFORGE_SSH_KEY` and `TOOLFORGE_KNOWN_HOSTS` secrets. The SSH identity needs permission to run `become swviewer`. A personal key can grant more access than the inventory uses. Keep it out of repository-wide secrets.

The run summary compares production HEAD with `master` and lists local changes using [Git's two-column status](https://git-scm.com/docs/git-status#_short_format). The first column describes staged changes and the second describes working-tree changes. `??` means untracked and `!!` means ignored.

The summary names paths known to GitHub and six previously reported OAuth2 paths. Other paths appear only as counts. File contents are never uploaded. A translation match covers the working file only. Review staged changes separately, inspect withheld paths privately, and keep configuration and secrets out of Git. A clean inventory alone does not authorize a production release.
