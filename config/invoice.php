<?php

return [
    'timezone' => env('INVOICE_DEFAULT_TIMEZONE', 'Europe/Istanbul'),
    'run_time' => env('INVOICE_DEFAULT_RUN_TIME', '09:00'),
    'max_missed_run_age_days' => (int) env('INVOICE_MAX_MISSED_RUN_AGE_DAYS', 45),
    'fake_external_clients' => (bool) env('INVOICE_FAKE_EXTERNAL_CLIENTS', false),

    'parasut' => [
        'api_base_url' => rtrim((string) env('PARASUT_API_BASE_URL', 'https://api.parasut.com'), '/'),
        'client_id' => env('PARASUT_CLIENT_ID'),
        'client_secret' => env('PARASUT_CLIENT_SECRET'),
        'redirect_uri' => env('PARASUT_REDIRECT_URI'),
        'request_limit' => (int) env('PARASUT_REQUEST_LIMIT', 10),
        'request_window_seconds' => (int) env('PARASUT_REQUEST_WINDOW_SECONDS', 10),
        'poll_interval_seconds' => (int) env('PARASUT_POLL_INTERVAL_SECONDS', 5),
        'job_max_polls' => (int) env('PARASUT_JOB_MAX_POLLS', 60),
        'pdf_max_polls' => (int) env('PARASUT_PDF_MAX_POLLS', 60),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
        'gmail_sender_email' => env('GMAIL_SENDER_EMAIL'),
    ],
];
