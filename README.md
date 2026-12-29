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

When `$HOME/security/staging-oauth.ini` exists in the `swviewer-test` account, the staging workflow installs Composer 2 if `$HOME/composer.phar` is missing. It [checks the installer checksum](https://getcomposer.org/doc/faqs/how-to-install-composer-programmatically.md) before running it. The Toolforge shell needs PHP, cURL and `sha384sum`.

With Composer present, each deployment installs the selected revision's locked packages into `$HOME/vendor`, outside `public_html`. Without either the INI file or Composer, the workflow skips installation and the anonymous preview stays available.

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

If the banner reports missing Composer dependencies, check the deployment log and whether the tool can read `$HOME/vendor/autoload.php`. For missing or incomplete credentials, check the INI file's location, permissions and field names without printing its contents.

### Preview preferences

Signed-in staging previews remember theme and language in this browser, separately for each Wikimedia username. The preferences survive sign-out and can be removed by clearing site data for `swviewer-test.toolforge.org`. Local and anonymous previews reset on reload. Staging never reads or updates production preferences, presets or database records.
