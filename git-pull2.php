<?php
require_once __DIR__ . '/php/includes/requireWrites.php';
if (isset($_SERVER['HTTP_X_GITHUB_EVENT'])) {
    `git -C ../service pull`;
}
