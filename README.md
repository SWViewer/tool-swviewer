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
