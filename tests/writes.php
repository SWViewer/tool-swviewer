<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$port = (int) ($argv[1] ?? 8000);
$baseUrl = "http://127.0.0.1:$port";
$options = ['ignore_errors' => true, 'follow_location' => 0];
$page = file_get_contents($baseUrl . '/', false, stream_context_create(['http' => $options]));
if ($page === false || !in_array("Content-Security-Policy: connect-src 'self'", $http_response_header, true) ||
    strpos($page, 'login-page-base') === false || strpos($page, 'js/swv.js') !== false ||
    strpos($page, 'js/index-noncritical.js') !== false) {
    throw new RuntimeException("Expected the restricted SWViewer login page at $baseUrl");
}

foreach (['?action=auth', '?action=unlogin', '?oauth_token=test&oauth_verifier=test'] as $query) {
    $response = file_get_contents($baseUrl . '/php/oauth.php' . $query, false, stream_context_create(['http' => $options]));
    if (strpos($http_response_header[0], ' 403 ') === false || $response !== 'Sign-in is disabled in this environment.') {
        throw new RuntimeException('Local OAuth must stay disabled.');
    }
}

$requests = [
    ['/php/doEdit.php', 'action=edit'],
    ['/php/rollback.php', ''],
    ['/php/gsr.php', ''],
    ['/php/patrol.php', ''],
    ['/php/thank.php', ''],
    ['/php/settings.php', 'action=set&query=theme'],
    ['/php/settings.php?action=get&query=all', null],
    ['/php/presets.php?action=create_preset', null],
    ['/php/presets.php?action=edit_preset', null],
    ['/php/presets.php?action=delete_preset', null],
    ['/php/presets.php?action=get_presets', null],
    ['/php/talkHistory.php', 'action=save'],
    ['/php/talkHistory.php', 'action=get'],
    ['/php/control.php', 'action=lock'],
    ['/php/control.php?restart=1', null],
    ['/git-pull.php', null],
    ['/git-pull2.php', null]
];

foreach ($requests as [$path, $body]) {
    $request = $options;
    if ($body !== null) {
        $request['method'] = 'POST';
        $request['header'] = 'Content-Type: application/x-www-form-urlencoded';
        $request['content'] = $body;
    }
    $response = file_get_contents($baseUrl . $path, false, stream_context_create(['http' => $request]));
    if ($response === false || strpos($http_response_header[0], ' 403 ') === false ||
        json_decode($response, true) !== ['result' => 'error', 'info' => 'Writes are disabled in this environment.']) {
        throw new RuntimeException("Expected a write denial for $path");
    }
}

echo "Write restrictions passed.\n";
