<?php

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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Browsershot (PDF report exports)
    |--------------------------------------------------------------------------
    |
    | Consumed by App\Support\ReportPdf. Every value defaults to null/false, so
    | a Herd/Windows machine with none of these set keeps Browsershot's own
    | binary auto-detection and its default sandboxed Chrome.
    |
    | In Docker all three matter: Chromium sits at /usr/bin/chromium rather than
    | where Browsershot looks, and Chrome's setuid sandbox wants CAP_SYS_ADMIN,
    | which Docker's default seccomp profile denies. On an Ubuntu 24.04 host
    | there is a second reason to disable it — that release enables
    | apparmor_restrict_unprivileged_userns by default, which blocks the user
    | namespaces the sandbox depends on.
    |
    */

    'browsershot' => [
        'chrome_path' => env('BROWSERSHOT_CHROME_PATH'),
        'node_path'   => env('BROWSERSHOT_NODE_PATH'),
        'no_sandbox'  => (bool) env('BROWSERSHOT_NO_SANDBOX', false),
        'timeout'     => (int) env('BROWSERSHOT_TIMEOUT', 120),
    ],

];
