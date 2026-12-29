<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use MediaWiki\OAuthClient\Client;
use MediaWiki\OAuthClient\Token;

require_once __DIR__ . '/../php/includes/environment.php';
require_once __DIR__ . '/../php/includes/stagingOAuth.php';

foreach (['', [], 'https://example.org/', str_repeat('a', 40) . '&redirect=elsewhere'] as $revision) {
    $_GET['revision'] = $revision;
    if (swviewerPreviewRevision() !== '') {
        throw new RuntimeException('Invalid preview revision accepted.');
    }
}
$_GET['revision'] = str_repeat('a', 40);
if (swviewerPreviewRevision() !== $_GET['revision']) {
    throw new RuntimeException('Valid preview revision rejected.');
}

$environment = resolveSwviewerEnvironment('/data/project/swviewer-test/public_html', 'swviewer-test.toolforge.org');
$environment['autoloadPath'] = (getenv('COMPOSER_VENDOR_DIR') ?: __DIR__ . '/../vendor') . '/autoload.php';
$environment['securityDir'] = sys_get_temp_dir() . '/swviewer-' . bin2hex(random_bytes(8));
$file = $environment['securityDir'] . '/staging-oauth.ini';
mkdir($environment['securityDir'], 0700);
try {
    foreach ([null, 'consumer_key = test', "consumer_key = test\nconsumer_secret = \"\""] as $contents) {
        if ($contents !== null) {
            file_put_contents($file, $contents);
        }
        if (swviewerStagingOAuthConfig($environment, $error) !== null || !str_contains($error, 'credentials')) {
            throw new RuntimeException('Incomplete staging credentials accepted.');
        }
    }
    file_put_contents($file, "consumer_key = test\nconsumer_secret = dummy");
    if (swviewerStagingOAuthConfig(['name' => 'production'] + $environment) !== null ||
        swviewerStagingOAuthConfig(['autoloadPath' => $file . '.missing'] + $environment, $error) !== null ||
        !str_contains($error, 'Composer')) {
        throw new RuntimeException('Staging credentials accepted outside a configured staging installation.');
    }
    if (swviewerStagingOAuthConfig($environment, $error) === null || $error !== null) {
        throw new RuntimeException('Valid staging configuration rejected.');
    }
    session_save_path($environment['securityDir']);
    swviewerStartStagingSession();
    $cookie = session_get_cookie_params();
    session_destroy();
    if (session_name() !== '__Host-SWViewerStaging' || $cookie['domain'] !== '' || $cookie['path'] !== '/' ||
        !$cookie['secure'] || !$cookie['httponly'] || $cookie['samesite'] !== 'Lax') {
        throw new RuntimeException('Expected a secure host-only staging session.');
    }
} finally {
    unlink($file);
    rmdir($environment['securityDir']);
}

require $environment['autoloadPath'];
$client = new class extends Client {
    public function __construct() {}

    public function complete(Token $requestToken, $verifyCode) {
        if ($requestToken->key !== 'key' || $requestToken->secret !== 'secret' || $verifyCode !== 'code') {
            throw new RuntimeException('Unexpected OAuth exchange.');
        }
        return new Token('access', 'private');
    }

    public function identify(Token $accessToken) {
        return (object) ['username' => 'Example'];
    }
};

$callback = ['oauth_token' => 'key', 'oauth_verifier' => 'code'];
foreach ([[], ['oauth_token' => 'wrong'] + $callback, ['oauth_token' => []] + $callback,
          ['oauth_verifier' => ''] + $callback, ['oauth_verifier' => []] + $callback] as $query) {
    $_SESSION = ['stagingRequest' => ['key', 'secret']];
    if (swviewerStagingCallback($client, $query) !== null || $_SESSION !== []) {
        throw new RuntimeException('Invalid callback accepted or pending token retained.');
    }
}

$_SESSION = ['stagingRequest' => ['key', 'secret']];
if (swviewerStagingCallback($client, $callback) !== 'Example' || $_SESSION !== [] ||
    swviewerStagingCallback($client, $callback) !== null) {
    throw new RuntimeException('Expected a single-use callback without stored access tokens.');
}

echo "Staging OAuth checks passed.\n";
