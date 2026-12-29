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

To enable dependency installation, place a [verified Composer 2 PHAR](https://getcomposer.org/download/) at `$HOME/composer.phar` in the `swviewer-test` account. The Toolforge shell needs the same PHP and cURL requirements as the local check.

On each staging deployment, the workflow installs the selected revision's locked packages into `$HOME/vendor`, outside `public_html`. Without the PHAR, the workflow skips installation and the read-only preview stays available. Installing dependencies does not enable sign-in.

The production tool has a shared vendor directory. Review its other consumers before replacing any production dependencies.

### Staging sign-in

Staging sign-in verifies a Wikimedia username and opens the read-only preview. The preview also works anonymously. Staging discards the access token after identification and does not load production settings or presets.

Only enable sign-in when every revision deployed to `swviewer-test` is trusted. PHP from a deployed pull request can read credentials available to the tool, even outside `public_html`.

1. [Register a separate Wikimedia consumer](https://meta.wikimedia.org/wiki/Special:OAuthConsumerRegistration/propose) for SWViewer staging. Select OAuth 1.0a and user identity verification only, without private information. Leave owner-only mode off.
2. Set the callback to `https://swviewer-test.toolforge.org/php/oauth.php` and enable [use as prefix](https://www.mediawiki.org/wiki/OAuth/For_Developers#Registration). SWViewer sends this full URL when requesting a token.
3. Install the locked dependencies as described above. In the `swviewer-test` account, create `$HOME/security/staging-oauth.ini` with permissions `0600`. Use only the staging consumer's credentials. Keep them out of Git and workflow logs.

   ```ini
   consumer_key = "STAGING_CONSUMER_KEY"
   consumer_secret = "STAGING_CONSUMER_SECRET"
   ```

4. Open [staging](https://swviewer-test.toolforge.org/), sign in and confirm the preview banner shows your username. Sign out and confirm you return to the staging login page. Removing the INI file disables new sign-ins.
