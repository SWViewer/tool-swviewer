<?php
use MediaWiki\OAuthClient\Client;
use MediaWiki\OAuthClient\ClientConfig;
use MediaWiki\OAuthClient\Consumer;
use MediaWiki\OAuthClient\Token;

const SWVIEWER_STAGING_SESSION = '__Host-SWViewerStaging';

function swviewerStagingOAuthConfig(array $environment, ?string &$error = null): ?array {
    $error = null;
    if ($environment['name'] !== 'staging') {
        return null;
    }
    if (!is_readable($environment['autoloadPath'])) {
        $error = 'Staging sign-in requires the Composer dependencies.';
        return null;
    }
    $config = @parse_ini_file($environment['securityDir'] . '/staging-oauth.ini', false, INI_SCANNER_RAW);
    foreach (['consumer_key', 'consumer_secret'] as $key) {
        if (!is_string($config[$key] ?? null) || trim($config[$key]) === '') {
            $error = 'Staging sign-in credentials are missing or incomplete.';
            return null;
        }
    }
    return $config;
}

function swviewerStartStagingSession(): void {
    session_name(SWVIEWER_STAGING_SESSION);
    $started = session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_lifetime' => 0,
        'cookie_path' => '/',
        'cookie_domain' => '',
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax'
    ]);
    if (!$started) {
        http_response_code(503);
        exit('Staging sessions are unavailable.');
    }
}

function swviewerStagingCallback(Client $client, array $query): ?string {
    $request = $_SESSION['stagingRequest'] ?? null;
    unset($_SESSION['stagingRequest']);
    $token = $query['oauth_token'] ?? null;
    $verifier = $query['oauth_verifier'] ?? null;
    if (!$request || !is_string($token) || !hash_equals($request[0], $token) ||
        !is_string($verifier) || $verifier === '') {
        return null;
    }
    $accessToken = $client->complete(new Token(...$request), $verifier);
    $username = $client->identify($accessToken)->username ?? null;
    return is_string($username) && $username !== '' ? $username : null;
}

function swviewerStagingOAuth(array $environment): void {
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    if (!swviewerIsHttps()) {
        http_response_code(403);
        exit('Staging sign-in requires HTTPS.');
    }
    $action = $_GET['action'] ?? null;
    if ($action === 'unlogin') {
        swviewerStartStagingSession();
        $_SESSION = [];
        session_destroy();
        setcookie(SWVIEWER_STAGING_SESSION, '', [
            'expires' => time() - 1, 'path' => '/', 'domain' => '', 'secure' => true,
            'httponly' => true, 'samesite' => 'Lax'
        ]);
        header('Location: ' . $environment['baseUrl'] . '/');
        return;
    }

    $config = swviewerStagingOAuthConfig($environment, $error);
    if ($config === null) {
        http_response_code(503);
        exit($error);
    }
    swviewerStartStagingSession();
    try {
        require_once $environment['autoloadPath'];
        $conf = new ClientConfig('https://meta.wikimedia.org/w/index.php?title=Special:OAuth');
        $conf->setConsumer(new Consumer($config['consumer_key'], $config['consumer_secret']));
        $conf->setUserAgent('SWViewer staging (https://meta.wikimedia.org/wiki/SWViewer)');
        $conf->setAuthenticateOnly(true);
        $client = new Client($conf);
        if ($action === 'auth') {
            $client->setCallback($environment['oauthCallback']);
            [$authUrl, $token] = $client->initiate();
            $_SESSION['stagingRequest'] = [$token->key, $token->secret];
            $_SESSION['previewRevision'] = swviewerPreviewRevision();
            header('Location: ' . $authUrl);
            return;
        }

        $username = swviewerStagingCallback($client, $_GET);
        if ($username === null) {
            http_response_code(400);
            exit('Invalid or expired staging sign-in. Please sign in again.');
        }
        if (!session_regenerate_id(true)) {
            http_response_code(503);
            exit('Staging sessions are unavailable.');
        }
        $revision = $_SESSION['previewRevision'] ?? '';
        $_SESSION = ['stagingUser' => $username];
        header('Location: ' . $environment['baseUrl'] . '/?preview=1' . ($revision === '' ? '' : '&revision=' . $revision));
    } catch (Throwable $error) {
        http_response_code(502);
        exit('Wikimedia sign-in failed on staging. Please try again.');
    }
}
