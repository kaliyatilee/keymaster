<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Age and consent
    |--------------------------------------------------------------------------
    |
    | Users younger than this age who register themselves are created in the
    | "pending_consent" state and must be approved by a parent or guardian
    | before they can use saved features. Confirm the right age for each
    | launch country with legal advice (13 under COPPA; 13-16 under GDPR).
    |
    */

    'consent_age' => (int) env('KEYMASTER_CONSENT_AGE', 13),

    'minimum_age' => 5,

    /*
    | Skipping email verification is a local-development convenience only.
    | It is always required in production, whatever the .env says.
    */
    'require_email_verification' => env('APP_ENV') === 'production'
        || (bool) env('KEYMASTER_REQUIRE_EMAIL_VERIFICATION', true),

    'consent_link_expires_days' => 14,

    /*
    |--------------------------------------------------------------------------
    | Teacher accounts
    |--------------------------------------------------------------------------
    |
    | Teacher access must be approved by an administrator, unless the user's
    | verified email belongs to one of these school domains.
    |
    */

    'teacher_auto_approve_domains' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('KEYMASTER_TEACHER_EMAIL_DOMAINS', '')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Database accounts
    |--------------------------------------------------------------------------
    |
    | Used by `php artisan keymaster:db-grants` to create the least-privilege
    | runtime account. Tables listed as append-only receive SELECT and INSERT
    | only, so the running application can never rewrite history.
    |
    */

    'database' => [
        'app_username' => env('DB_APP_USERNAME', 'keymaster_app'),
        'app_password' => env('DB_APP_PASSWORD'),
        'app_host' => env('DB_APP_HOST', '%'),

        'append_only_tables' => [
            'xp_transactions',
            'typing_attempts',
            'attempt_moderations',
            'audit_logs',
            'user_achievements',
            'challenge_attempts',
        ],

        // Rows may be removed for data retention but never changed.
        'insert_delete_tables' => [
            'typing_attempt_logs',
        ],

        // Framework tables the runtime account never needs.
        'excluded_tables' => [
            'migrations',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    */

    'default_timezone' => 'UTC',

    'default_daily_goal_minutes' => 10,

    /*
    |--------------------------------------------------------------------------
    | Advertising (Phase 7)
    |--------------------------------------------------------------------------
    |
    | Never hardcode the publisher ID. Ads are always off outside production.
    |
    */

    // Ads are shown only to signed-in adults without a paid plan, after
    // they accept advertising cookies. Never to children or school accounts.
    'ads' => [
        'enabled' => (bool) env('ADS_ENABLED', false),
        'client_id' => env('ADSENSE_CLIENT_ID'),
        'slot_id' => env('ADSENSE_SLOT_ID'),
    ],

    /*
    | Payments (prepaid plans and certificates). A gateway is offered only
    | when its keys are set. Amounts are in USD; the Paynow integration
    | must be a USD integration.
    */
    'payments' => [
        'currency' => 'USD',
        'paypal' => [
            'client_id' => env('PAYPAL_CLIENT_ID'),
            'secret' => env('PAYPAL_SECRET'),
            // sandbox or live
            'mode' => env('PAYPAL_MODE', 'sandbox'),
        ],
        'paynow' => [
            'integration_id' => env('PAYNOW_INTEGRATION_ID'),
            'integration_key' => env('PAYNOW_INTEGRATION_KEY'),
        ],
    ],

    'certificates' => [
        'price_cents' => (int) env('CERTIFICATE_PRICE_CENTS', 300),
        'min_accuracy' => 85,
    ],

];
