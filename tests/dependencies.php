<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use MediaWiki\OAuthClient\Client;
use MediaWiki\OAuthClient\ClientConfig;
use MediaWiki\OAuthClient\Consumer;
use MediaWiki\OAuthClient\Token;

$vendor = getenv('COMPOSER_VENDOR_DIR') ?: __DIR__ . '/../vendor';
if (!is_readable($vendor . '/autoload.php')) {
    throw new RuntimeException('Missing Composer autoloader. Run composer install first.');
}
require $vendor . '/autoload.php';

$config = new ClientConfig('https://example.invalid/w/index.php');
$config->setConsumer(new Consumer('test', 'test'));
$config->setUserAgent('SWViewer dependency check');
$client = new Client($config);
$token = new Token('key', 'secret');
if ($token->key !== 'key' || $token->secret !== 'secret') {
    throw new RuntimeException('Unexpected OAuth token interface.');
}
foreach (['initiate', 'complete', 'identify', 'makeOAuthCall'] as $method) {
    if (!is_callable([$client, $method])) {
        throw new RuntimeException("Missing OAuth client method $method");
    }
}

echo "OAuth client dependencies passed.\n";
