<?php

if (!function_exists('load_google_oauth_config')) {
    /**
     * Memuat konfigurasi Google OAuth dari grup google di bin/secrets.php.
     */
    function load_google_oauth_config(): array
    {
        $secrets = require __DIR__ . '/secrets.php';
        $web = is_array($secrets['google'] ?? null) ? $secrets['google'] : [];

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        );
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $baseUrl = defined('BASE_URL') ? BASE_URL : '/PBP-2025B';

        $redirectUriEksplisit = trim((string) ($web['redirect_uri'] ?? ''));
        if ($redirectUriEksplisit !== '') {
            $redirectUri = $redirectUriEksplisit;
        } elseif ($host !== '') {
            $redirectUri = $scheme . '://' . $host . $baseUrl . '/google-callback.php';
        } else {
            $redirectUri = 'http://localhost' . $baseUrl . '/google-callback.php';
        }

        return [
            'client_id' => (string) ($web['client_id'] ?? ''),
            'client_secret' => (string) ($web['client_secret'] ?? ''),
            'redirect_uri' => $redirectUri,
            'auth_config' => '',
            'redirect_uris' => is_array($web['redirect_uris'] ?? null) ? $web['redirect_uris'] : [],
        ];
    }
}

if (!function_exists('create_google_oauth_client')) {
    /**
     * Membuat instance Google\Client terkonfigurasi dari secrets.php.
     */
    function create_google_oauth_client(array $config): Google\Client
    {
        $client = new Google\Client();

        if (!empty($config['auth_config']) && is_file($config['auth_config'])) {
            $client->setAuthConfig($config['auth_config']);
        } else {
            $client->setClientId($config['client_id'] ?? '');
            $client->setClientSecret($config['client_secret'] ?? '');
        }

        $client->setRedirectUri($config['redirect_uri'] ?? '');
        $client->addScope(['openid', 'email', 'profile']);
        $client->setPrompt('select_account');

        return $client;
    }
}

return load_google_oauth_config();
