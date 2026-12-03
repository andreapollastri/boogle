<?php

return [
    'path' => '/docs/updates/',
    'title' => 'Updates',
    'description' => 'Boogle keeps itself up to date: stable or beta channel, nightly or on demand, with a database backup, a boot check and a rollback when a step fails.',
    'lead' => 'Boogle updates itself from the Updates page, or every night: a backup, the new release, its dependencies and migrations, a boot check — and everything back if a step fails.',
    'og' => ['title' => 'Updates itself, {safely}', 'kicker' => 'Docs · Run'],
    'body' => function () { ?>

<?= shot('updates', 'The Updates page: the installed release, the newest one, automatic updates and the channel') ?>

<h2>Channels</h2>
<ul>
  <li><strong>Stable</strong> installs the release tags (<code>2.0.0</code>; <code>v2.0.0</code> and <code>2.0</code> are accepted) and nothing in between.</li>
  <li><strong>Beta</strong> follows the head of <code>main</code>, for a server you test on.</li>
</ul>
<p>Neither goes backwards: a build is installed only when it contains the installed one. Back on stable after beta, Boogle keeps its main build until a release contains it. <strong>Force update</strong> installs the newest build of the channel again — never an older one.</p>

<h2>When</h2>
<p><strong>Every night</strong> at <code>APP_UPDATE_TIME</code> (04:00 by default, in the application’s time zone) while automatic updates are on, and <strong>within a minute</strong> when an administrator asks from the page. Both run from the scheduler, so the <a href="/docs/production/#scheduler">cron entry</a> is required: the page warns when it has not run lately, and follows an update while it runs.</p>

<h2>Each update</h2>
<ol>
  <li>backs up the database (SQLite, MySQL/MariaDB or PostgreSQL) in <code>storage/app/updates/backups</code>, keeping the newest five;</li>
  <li>installs the build: in place for a git checkout, or as a new release next to the running one for a Cipi or Deployer layout;</li>
  <li>runs <code>composer install --no-dev</code>, builds the panel when the release does not carry <code>public/build</code>, migrates, rebuilds the caches, restarts the workers;</li>
  <li>checks that Boogle boots — and puts the previous code and the database back if any step failed.</li>
</ol>
<p>The log of the last run is on the page and in <code>storage/app/updates/update.log</code>.</p>

<h2>From the command line</h2>
<?= code("php artisan app:update status          # the last check and the last run (JSON)\nphp artisan app:update check           # what the channel would install\nphp artisan app:update apply [--force] # update now\nphp artisan app:update channel stable  # or beta\nphp artisan app:update auto off        # or on") ?>

<h2>Settings</h2>
<?= table(['Variable', 'Default', ''], [
    ['<code>APP_UPDATES</code>', 'on in production', '<code>false</code> turns updates off'],
    ['<code>APP_UPDATE_REPOSITORY</code>', 'this repository', 'Where builds come from'],
    ['<code>APP_UPDATE_CHANNEL</code>', '<code>stable</code>', 'Until an administrator picks one'],
    ['<code>APP_UPDATE_AUTO</code>', '<code>true</code>', 'The nightly update, until an administrator switches it'],
    ['<code>APP_UPDATE_TIME</code>', '<code>04:00</code>', 'When the nightly update runs'],
    ['<code>APP_UPDATE_BACKUP</code>', '<code>true</code>', 'The database backup before each update'],
    ['<code>APP_UPDATE_ASSETS</code>', '<code>true</code>', 'Build the panel when a release does not carry it'],
    ['<code>APP_UPDATE_PHP</code>, <code>_COMPOSER</code>, <code>_NPM</code>, <code>_GIT</code>', 'found on the <code>PATH</code>', 'The tools, when the scheduler’s <code>PATH</code> lacks them'],
]) ?>
<?= callout('<p><strong>An update failed?</strong> The previous code and the database are already back. Read the log: the usual causes are <code>git</code>, <code>composer</code>, <code>npm</code> or the database tools missing from the scheduler’s <code>PATH</code>, or files of a git checkout changed by hand (commit or discard them, or use Force update).</p>', 'warn') ?>
<?php },
];
