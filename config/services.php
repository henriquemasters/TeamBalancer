<?php

$openAiEnv = static function (string $key, mixed $default = null): mixed {
    if (env('APP_ENV') === 'testing') {
        return env($key, $default);
    }

    if (env('APP_ENV') !== 'local') {
        return env($key, $default);
    }

    $envPath = base_path('.env');

    if (is_readable($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || ! str_starts_with($line, $key.'=')) {
                continue;
            }

            return trim(substr($line, strlen($key) + 1), "\"'");
        }
    }

    return env($key, $default);
};

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'openai' => [
        'api_key' => $openAiEnv('OPENAI_API_KEY'),
        'justification_model' => $openAiEnv('OPENAI_JUSTIFICATION_MODEL', 'gpt-5.2'),
        'justification_enabled' => filter_var($openAiEnv('OPENAI_JUSTIFICATION_ENABLED', false), FILTER_VALIDATE_BOOL),
    ],

];
