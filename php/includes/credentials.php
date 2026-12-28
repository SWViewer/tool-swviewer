<?php
require_once __DIR__ . '/environment.php';

function swviewerConfigurationError(string $resource) {
    if (!headers_sent()) {
        http_response_code(503);
        header('Content-Type: application/json; charset=utf-8');
    }
    exit(json_encode(['result' => 'error', 'info' => "$resource is unavailable in this environment."]));
}

function swviewerDatabaseCredentials(): array {
    $environment = swviewerEnvironment();
    if ($environment['name'] !== 'production') {
        swviewerConfigurationError('Database configuration');
    }

    $credentials = @parse_ini_file($environment['securityDir'] . '/replica.my.cnf');
    if (empty($credentials['user']) || empty($credentials['password'])) {
        swviewerConfigurationError('Database configuration');
    }
    return $credentials;
}

function swviewerBotToken(string $key): string {
    $directory = swviewerEnvironment()['securityDir'];
    $tokens = $directory === null ? [] : @parse_ini_file($directory . '/bottoken.ini');
    if (!isset($tokens[$key]) || !is_string($tokens[$key]) || $tokens[$key] === '') {
        swviewerConfigurationError('Bot token configuration');
    }
    return $tokens[$key];
}

function swviewerOAuthConfig(): array {
    $environment = swviewerEnvironment();
    $autoload = $environment['autoloadPath'];
    if ($autoload === null || !is_readable($autoload)) {
        swviewerConfigurationError('OAuth autoloader');
    }
    $configFile = $environment['securityDir'] . '/config.php';
    if (!is_readable($configFile)) {
        swviewerConfigurationError('OAuth configuration');
    }

    require_once $autoload;
    $config = require $configFile;
    if (empty($config['url']) || empty($config['consumer_key']) || empty($config['consumer_secret'])) {
        swviewerConfigurationError('OAuth configuration');
    }
    return $config;
}
