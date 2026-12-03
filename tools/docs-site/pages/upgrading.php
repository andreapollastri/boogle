<?php

return [
    'path' => '/docs/upgrading/',
    'title' => 'Upgrading to 2.0',
    'description' => 'Upgrade a Boogle 1.x installation to 2.0: PHP 8.4, the self-updater or a manual deploy, what changes for users and the API, and what stays the same.',
    'lead' => 'Boogle 2.0 changes the panel, not your data: no migration rewrites a table, the client and the admin API stay compatible.',
    'og' => ['title' => 'From 1.x {to 2.0}', 'kicker' => 'Docs · Run'],
    'body' => function () { ?>

<h2>Before</h2>
<ul>
  <li><strong>PHP 8.4</strong> on the server, for the web server and for the CLI that runs the scheduler (the 1.x dependencies already asked for it).</li>
  <li>A backup of the database, even though the updater makes one.</li>
</ul>

<h2>Updating</h2>
<p><strong>With the self-updater</strong> (1.0.0 and later): on the stable channel, Boogle installs 2.0.0 the night it is released, or right away with <strong>Update to 2.0.0</strong> on the Updates page. The release carries the built panel, so the server needs no Node.</p>
<p><strong>By hand</strong>, for a git checkout:</p>
<?= code("git fetch --tags && git checkout 2.0.0\ncomposer install --no-dev --optimize-autoloader\nphp artisan migrate --force\nphp artisan optimize\nphp artisan queue:restart") ?>
<p>With Cipi, <code>cipi deploy</code>.</p>

<h2>What changes</h2>
<?= table(['', 'In 2.0'], [
    ['Panel', 'New interface (React, shadcn/ui), same pages and addresses; light and dark'],
    ['Two-factor', 'People who already use it keep it; recovery codes are made when they turn it on again, or from Profile → Security'],
    ['Turning 2FA off', 'Asks for the password'],
    ['Project owners', 'The creator of a project now manages it (settings, installation, token, delete)'],
    ['Emails', 'Members of a group get the emails of its projects too'],
    ['Uptime', 'A failure is confirmed by a second request; checks run side by side'],
    ['Ingestion', 'Rate limited per project: 600 reports a minute by default (<code>BOOGLE_INGEST_PER_MINUTE</code>)'],
    ['Admin API', 'Same endpoints and answers; 120 requests a minute per token'],
    ['Pruning', 'Uptime checks and outages are pruned at night with the exceptions, and the retention is configurable'],
]) ?>

<h2>What stays</h2>
<ul>
  <li>The database: 2.0 adds no migration.</li>
  <li><code>andreapollastri/boogle-client</code> and its configuration, in every monitored app.</li>
  <li>Project keys, tokens, issue codes and their counters, share links.</li>
  <li>The commands, the schedule and the <code>APP_UPDATE_*</code> settings.</li>
</ul>
<?php },
];
