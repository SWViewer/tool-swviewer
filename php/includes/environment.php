<?php
function swviewerPreviewRevision(): string {
    $revision = $_GET['revision'] ?? '';
    return is_string($revision) && preg_match('/^[0-9a-f]{40}$/D', $revision) ? $revision : '';
}

function swviewerIsHttps(): bool {
    return in_array($_SERVER['HTTPS'] ?? '', ['on', '1', 1], true) ||
        ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function swviewerEnvironment(): array {
    $environment = resolveSwviewerEnvironment(
        dirname(__DIR__, 2),
        $_SERVER['HTTP_HOST'] ?? '',
        PHP_SAPI === 'cli-server' ? (int) $_SERVER['SERVER_PORT'] : null
    );
    if ($environment === null) {
        http_response_code(500);
        exit('SWViewer environment is not configured for this installation and host.');
    }
    return $environment;
}

function resolveSwviewerEnvironment(string $appRoot, string $host, ?int $localPort = null): ?array {
    $host = strtolower($host);
    $installations = [
        '/data/project/swviewer/public_html' => ['production', 'swviewer.toolforge.org'],
        '/data/project/swviewer-test/public_html' => ['staging', 'swviewer-test.toolforge.org']
    ];

    if (isset($installations[$appRoot])) {
        [$name, $expectedHost] = $installations[$appRoot];
        if ($host !== $expectedHost || $localPort !== null) {
            return null;
        }
        $toolRoot = dirname($appRoot);
        $baseUrl = "https://$expectedHost";
    } elseif ($localPort !== null && in_array($host, ["localhost:$localPort", "127.0.0.1:$localPort"], true)) {
        $name = 'local';
        $toolRoot = null;
        $baseUrl = "http://$host";
    } else {
        return null;
    }

    return [
        'name' => $name,
        'appRoot' => $appRoot,
        'toolRoot' => $toolRoot,
        'baseUrl' => $baseUrl,
        'securityDir' => $toolRoot === null ? null : $toolRoot . '/security',
        'autoloadPath' => $toolRoot === null ? null : $toolRoot . '/vendor/autoload.php',
        'oauthCallback' => $toolRoot === null ? null : $baseUrl . '/php/oauth.php',
        'cookieDomain' => $name === 'production' ? $host : '',
        'allowWrites' => $name === 'production',
        'enableLiveService' => $name === 'production'
    ];
}
