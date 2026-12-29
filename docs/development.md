# Local development

## Read-only preview

From the repository root, start the PHP development server.

```sh
php -S 127.0.0.1:8000
```

Open [the local preview](http://127.0.0.1:8000/?preview=1) to review sample edits. Sign-in and writes stay disabled. No database, Composer packages or credentials are required.

## PHP dependencies

To check the OAuth client locally, use PHP 8.1 or later in the 8.x series with cURL and [Composer 2](https://getcomposer.org/download/). Run these commands from the repository root.

```sh
composer validate --strict
composer install --no-dev --prefer-dist --no-plugins --no-scripts
php tests/dependencies.php
```

The test uses dummy values and makes no OAuth requests. Commit changes to `composer.json` and `composer.lock` together. Keep `vendor/` out of Git.
