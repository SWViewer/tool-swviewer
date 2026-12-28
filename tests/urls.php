<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$patterns = ['*.php', '*.html', '*.webmanifest', 'php/*.php', 'js/*.js', 'js/*/*.js',
    'css/*.css', 'css/*/*.css', 'templates/*.html', 'stats/*.html'];
$matches = [];
foreach ($patterns as $pattern) {
    foreach (glob(__DIR__ . '/../' . $pattern) as $file) {
        foreach (file($file) as $line => $text) {
            $text = str_replace('(https://swviewer.toolforge.org; swviewer@tools.wmflabs.org)', '', $text);
            if (stripos($text, 'swviewer.toolforge.org') !== false) {
                $matches[] = basename($file) . ':' . ($line + 1);
            }
        }
    }
}

if ($matches) {
    throw new RuntimeException('Hardcoded production URLs in ' . implode(', ', $matches));
}

echo "Application URL checks passed.\n";
