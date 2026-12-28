<?php
require_once __DIR__ . '/environment.php';

if (!swviewerEnvironment()['allowWrites']) {
    http_response_code(403);
    header('Cache-Control: no-store');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['result' => 'error', 'info' => 'Writes are disabled in this environment.']);
    exit;
}
