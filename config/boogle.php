<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Panel display (ingested data)
    |--------------------------------------------------------------------------
    |
    | The client may send full HTTP context (headers, session). Set to false
    | to keep those sections out of the exception page, the exports and the
    | public share pages (privacy).
    |
    */

    'ui' => [
        'show_http_headers' => (bool) env('BOOGLE_UI_SHOW_HTTP_HEADERS', true),
        'show_http_session' => (bool) env('BOOGLE_UI_SHOW_HTTP_SESSION', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ingestion
    |--------------------------------------------------------------------------
    |
    | POST /api/log accepts this many reports a minute for each project key;
    | past it the client gets HTTP 429 until the minute is over.
    |
    */

    'ingest' => [
        'per_minute' => (int) env('BOOGLE_INGEST_PER_MINUTE', 600),
    ],

    /*
    |--------------------------------------------------------------------------
    | Uptime checks
    |--------------------------------------------------------------------------
    |
    | Every minute each monitored project is requested once; a failure is
    | confirmed by a second request before it opens an outage. Checks run
    | `concurrency` at a time, so a slow site does not hold up the others.
    |
    */

    'uptime' => [
        'timeout' => (int) env('BOOGLE_UPTIME_TIMEOUT', 10),
        'concurrency' => (int) env('BOOGLE_UPTIME_CONCURRENCY', 10),
        'user_agent' => env('BOOGLE_UPTIME_USER_AGENT', 'Boogle uptime monitor (+https://boogle.web.ap.it)'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention
    |--------------------------------------------------------------------------
    |
    | exceptions:prune-old (daily at 04:00) deletes what is older than this.
    |
    */

    'retention' => [
        'exceptions_months' => (int) env('BOOGLE_RETENTION_EXCEPTIONS_MONTHS', 24),
        'outages_days' => (int) env('BOOGLE_RETENTION_OUTAGES_DAYS', 30),
        'uptime_days' => (int) env('BOOGLE_RETENTION_UPTIME_DAYS', 45),
    ],

];
