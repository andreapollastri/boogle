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

    /*
    |--------------------------------------------------------------------------
    | MCP server (AI clients)
    |--------------------------------------------------------------------------
    |
    | /mcp answers every project a person can open, /mcp/projects/{id} one
    | project only: both ask for a personal access token. What reaches the
    | AI client is less than the panel shows. `request` is how much of the
    | failed request goes: `full` (what was sent, to reproduce it), `shape`
    | (the names of the fields and the kind of each value, no value) or
    | `none` (method and path). The affected user and the IP address stay
    | here unless `show_user` is on; cookies and credentials in headers
    | always do; headers and session follow the panel settings above.
    |
    */

    'mcp' => [
        'enabled' => (bool) env('BOOGLE_MCP_ENABLED', true),
        'request' => env('BOOGLE_MCP_REQUEST', 'full'),
        'show_user' => (bool) env('BOOGLE_MCP_SHOW_USER', false),
        'per_minute' => (int) env('BOOGLE_MCP_PER_MINUTE', 120),
    ],

];
