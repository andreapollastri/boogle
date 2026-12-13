<?php

return [
    'path' => '/docs/configuration/',
    'title' => 'Configuration',
    'description' => 'Every setting of Boogle: database, mail and queue, ingestion rate limit, uptime timeout and concurrency, retention of exceptions, outages and uptime checks, privacy and updates.',
    'lead' => 'Boogle is configured like any Laravel app, in .env. These are the settings of its own, with their defaults.',
    'og' => ['title' => 'Every setting, {one page}', 'kicker' => 'Docs · Run'],
    'body' => function () { ?>

<h2>Laravel</h2>
<p>Set the usual ones: <code>APP_URL</code> (links in emails and share links use it), <code>DB_*</code>, <code>MAIL_*</code> for the notifications, <code>QUEUE_CONNECTION</code> (<code>database</code> works well; Redis if you have it), <code>CACHE_STORE</code> and <code>SESSION_DRIVER</code>.</p>

<h2>Boogle</h2>
<?= table(['Variable', 'Default', ''], [
    ['<code>BOOGLE_INGEST_PER_MINUTE</code>', '<code>600</code>', 'Reports a minute per project key; past it, <code>429</code>'],
    ['<code>BOOGLE_UPTIME_TIMEOUT</code>', '<code>10</code>', 'Seconds before an uptime request gives up'],
    ['<code>BOOGLE_UPTIME_CONCURRENCY</code>', '<code>10</code>', 'Projects checked at the same time'],
    ['<code>BOOGLE_UPTIME_USER_AGENT</code>', '<code>Boogle uptime monitor (+https://boogle.web.ap.it)</code>', 'The user agent of the checks'],
    ['<code>BOOGLE_UI_SHOW_HTTP_HEADERS</code>', '<code>true</code>', 'Show request headers (page, exports, share links)'],
    ['<code>BOOGLE_UI_SHOW_HTTP_SESSION</code>', '<code>true</code>', 'Show the session'],
]) ?>

<h2 id="mcp">MCP server</h2>
<p>What AI clients reach and how much of a failed request they are sent. See <a href="/docs/mcp/">MCP server</a>.</p>
<?= table(['Variable', 'Default', ''], [
    ['<code>BOOGLE_MCP_ENABLED</code>', '<code>true</code>', 'Off: <code>/mcp</code> answers <code>404</code> and the MCP tab of the projects is gone'],
    ['<code>BOOGLE_MCP_REQUEST</code>', '<code>full</code>', '<code>full</code> (the request as it was sent), <code>shape</code> (field names, no values) or <code>none</code> (method and path)'],
    ['<code>BOOGLE_MCP_SHOW_USER</code>', '<code>false</code>', 'Send the affected user and the IP address'],
    ['<code>BOOGLE_MCP_PER_MINUTE</code>', '<code>120</code>', 'Requests a minute per person'],
]) ?>

<h2 id="retention">Retention</h2>
<p><code>exceptions:prune-old</code> runs at 04:00 every day and deletes what is older than:</p>
<?= table(['Variable', 'Default', ''], [
    ['<code>BOOGLE_RETENTION_EXCEPTIONS_MONTHS</code>', '<code>24</code>', 'Exceptions'],
    ['<code>BOOGLE_RETENTION_OUTAGES_DAYS</code>', '<code>30</code>', 'Outages (<code>#OUT</code> issues)'],
    ['<code>BOOGLE_RETENTION_UPTIME_DAYS</code>', '<code>45</code>', 'Uptime checks'],
]) ?>
<p>The counters of each project follow what is deleted.</p>

<h2>Updates</h2>
<p>The <code>APP_UPDATE_*</code> variables are on the <a href="/docs/updates/#settings">Updates</a> page.</p>

<h2>Inertia</h2>
<p><code>INERTIA_ENCRYPT_HISTORY</code> (<code>true</code>) encrypts the page data the browser keeps in its history. Browsers can do it only over HTTPS (and on <code>localhost</code>), so on plain HTTP Boogle leaves the history as it is. The panel renders in the browser; there is no Node process to run on the server.</p>
<?php },
];
