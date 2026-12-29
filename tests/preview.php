<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$port = (int) ($argv[1] ?? 8000);
$baseUrl = "http://127.0.0.1:$port/";
$options = ['ignore_errors' => true, 'follow_location' => 0];
foreach (['', '?preview=0', '?preview=true', '?preview[]=1'] as $query) {
    $page = file_get_contents($baseUrl . $query, false, stream_context_create(['http' => $options]));
    if ($page === false || strpos($page, 'login-page-base') === false || strpos($page, "href='?preview=1'") === false ||
        strpos($page, 'js/preview.js') !== false) {
        throw new RuntimeException("Expected a preview link on the restricted login page at $baseUrl$query");
    }
}

$revision = str_repeat('a', 40);
$page = file_get_contents($baseUrl . '?preview=1&revision=' . $revision, false, stream_context_create(['http' => $options]));
if ($page === false || strpos($page, 'js/preview.js') === false || strpos($page, $revision) !== false ||
    strpos($page, 'data-revision=') !== false || strpos($page, 'Staging has changed') !== false) {
    throw new RuntimeException('Local previews must ignore staging revision links.');
}

$options['header'] = 'Cookie: SWViewer-auth=' . rawurlencode(json_encode(['userName' => 'StaleUser', 'tokenKey' => 'StaleKey']));
$page = file_get_contents($baseUrl . '?preview=1', false, stream_context_create(['http' => $options]));
if ($page === false || strpos($http_response_header[0], ' 200 ') === false ||
    !in_array("Content-Security-Policy: connect-src 'self'", $http_response_header, true) ||
    preg_grep('/^Set-Cookie:/i', $http_response_header)) {
    throw new RuntimeException('Expected a restricted preview without a session.');
}

$script = file_get_contents($baseUrl . 'js/preview.js');
if (!$script) {
    throw new RuntimeException('Missing preview script');
}
foreach (['StaleUser', 'StaleKey', 'id="previewPreferences"', 'login-page-base', 'js/swv.js', 'js/index-noncritical.js', 'control-panel',
          'templates/welcome.html', 'php/settings.php', 'php/presets.php', 'talkToken', 'tools-static.wmflabs.org',
          'WebSocket', 'EventSource', 'php/oauth.php', 'php/talkHistory.php'] as $value) {
    if (strpos($page . $script, $value) !== false) {
        throw new RuntimeException("Unexpected $value in preview");
    }
}

foreach (['js/preview.js', 'id="queue"', "id='page'", 'id="themeSelector"', 'id="languageSelector"'] as $value) {
    if (strpos($page, $value) === false) {
        throw new RuntimeException("Missing $value in preview");
    }
}

echo "Preview restrictions passed.\n";
