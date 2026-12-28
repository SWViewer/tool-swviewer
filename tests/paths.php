<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$port = (int) ($argv[1] ?? 8000);
$baseUrl = "http://127.0.0.1:$port";
$context = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0]]);
$requests = [
    '/php/notify.php' => 'OAuth autoloader',
    '/php/getGlobals.php?token_proxy=test' => 'Bot token configuration',
    '/php/getGlobals.php?ext_token=test' => 'Bot token configuration',
    '/php/getFilt.php?token_proxy=test&username=test&preset_name=test' => 'Bot token configuration'
];
foreach ($requests as $path => $resource) {
    $response = file_get_contents($baseUrl . $path, false, $context);
    if ($response === false || strpos($http_response_header[0], ' 503 ') === false ||
        json_decode($response, true) !== ['result' => 'error', 'info' => "$resource is unavailable in this environment."]) {
        throw new RuntimeException("Expected a safe configuration error for $path");
    }
}

foreach (['*.php', 'php/*.php', 'php/includes/*.php'] as $pattern) {
    foreach (glob(__DIR__ . '/../' . $pattern) as $file) {
        if (basename($file) !== 'environment.php' && strpos(file_get_contents($file), '/data/project/') !== false) {
            throw new RuntimeException("Hardcoded Toolforge path in $file");
        }
    }
}

echo "Filesystem path checks passed.\n";
