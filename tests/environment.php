<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../php/includes/environment.php';

$production = '/data/project/swviewer/public_html';
$staging = '/data/project/swviewer-test/public_html';
$productionHost = 'swviewer.toolforge.org';
$stagingHost = 'swviewer-test.toolforge.org';

foreach ([
    [$staging, $productionHost, null],
    [$production, $stagingHost, null],
    [$production, '', null],
    [$production, $productionHost . '.example.org', null],
    [$production, $productionHost, 8000],
    [$staging, 'localhost:8000', 8000],
    ['/tmp/swviewer', $productionHost, null],
    ['/tmp/swviewer', 'localhost:8000', null],
    ['/tmp/swviewer', 'localhost:8001', 8000],
    ['/tmp/swviewer', 'localhost.example.org:8000', 8000]
] as [$root, $host, $port]) {
    if (resolveSwviewerEnvironment($root, $host, $port) !== null) {
        throw new RuntimeException("Unexpected environment for $root and $host");
    }
}

foreach ([
    [$production, $productionHost, 'production', true],
    [$staging, $stagingHost, 'staging', false]
] as [$root, $host, $name, $enabled]) {
    $environment = resolveSwviewerEnvironment($root, strtoupper($host));
    if ($environment === null || $environment['name'] !== $name ||
        $environment['appRoot'] !== $root || $environment['toolRoot'] !== dirname($root) ||
        $environment['baseUrl'] !== "https://$host" ||
        $environment['securityDir'] !== dirname($root) . '/security' ||
        $environment['autoloadPath'] !== dirname($root) . '/vendor/autoload.php' ||
        $environment['oauthCallback'] !== "https://$host/php/oauth.php" ||
        $environment['cookieDomain'] !== ($enabled ? $host : '') ||
        $environment['allowWrites'] !== $enabled || $environment['enableLiveService'] !== $enabled) {
        throw new RuntimeException("Incorrect $name configuration");
    }
}

foreach (['localhost:8000', '127.0.0.1:8000'] as $host) {
    $environment = resolveSwviewerEnvironment('/tmp/swviewer', $host, 8000);
    if ($environment === null || $environment['name'] !== 'local' ||
        $environment['baseUrl'] !== "http://$host" || $environment['appRoot'] !== '/tmp/swviewer' ||
        $environment['toolRoot'] !== null || $environment['securityDir'] !== null ||
        $environment['autoloadPath'] !== null || $environment['oauthCallback'] !== null ||
        $environment['cookieDomain'] !== '' || $environment['allowWrites'] || $environment['enableLiveService']) {
        throw new RuntimeException("Incorrect local configuration for $host");
    }
}

echo "Environment checks passed.\n";
