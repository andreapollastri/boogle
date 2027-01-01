<?php

return [
    'path' => '/docs/quickstart/',
    'title' => 'Quickstart',
    'description' => 'Install Boogle on a server with PHP 8.6 (8.4 or newer), Composer and Node: one setup command, the first login, the scheduler, a queue worker, and the first connected app.',
    'lead' => 'Boogle is a Laravel 13 application. If you can run one, you can run Boogle: clone it, run one command, add a cron entry and a queue worker.',
    'og' => ['title' => 'Boogle running in {a few minutes}', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<?= install_player(false) ?>

<h2>Requirements</h2>
<ul>
  <li><strong>PHP 8.6</strong> (8.4 or newer) with the usual Laravel extensions (<code>mbstring</code>, <code>pdo</code>, <code>openssl</code>, <code>curl</code>, <code>intl</code>), and Composer.</li>
  <li><strong>Node.js 22</strong> and npm, to build the panel (a release that carries <code>public/build</code> does not need it).</li>
  <li><strong>A database</strong> Laravel supports: MySQL / MariaDB, PostgreSQL or SQLite.</li>
  <li>For the <a href="/docs/updates/">self-updates</a> in production: <code>git</code>, and the database client tools (<code>mysqldump</code>/<code>mysql</code> or <code>pg_dump</code>/<code>psql</code>) for the user that runs the scheduler.</li>
</ul>

<h2>Install</h2>
<?= code("git clone https://github.com/andreapollastri/boogle.git\ncd boogle\ncomposer run setup") ?>
<p><code>composer run setup</code> installs the PHP dependencies, creates <code>.env</code> from <code>.env.example</code>, generates the key, runs the migrations, installs the npm packages and builds the panel. Set the database and the mailer in <code>.env</code> first, or run the migrations again after you do:</p>
<?= code("DB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_DATABASE=boogle\nDB_USERNAME=boogle\nDB_PASSWORD=secret\n\nMAIL_MAILER=smtp\nMAIL_HOST=smtp.example.com\nMAIL_FROM_ADDRESS=boogle@example.com\n\nQUEUE_CONNECTION=database", 'dotenv') ?>
<?= callout('<p>For a quick local try without MySQL, set <code>DB_CONNECTION=sqlite</code>, comment out the other <code>DB_*</code> lines and <code>touch database/database.sqlite</code>.</p>', 'tip') ?>

<h2>The first login</h2>
<p>The default seeder creates one administrator. Sign in at <code>/login</code> and change the password from <strong>Profile → Security</strong> right away:</p>
<?= code("php artisan db:seed\n# admin@users.test / password") ?>
<?= shot('login', 'The sign-in page of Boogle') ?>

<h2 id="scheduler">The scheduler and the queue</h2>
<p>Exceptions are stored by a queued job, and the uptime checks, the digests, the pruning and the updates run from the scheduler. Locally, one command starts the web server, a queue worker, the scheduler, the logs and Vite together:</p>
<?= code('composer run dev') ?>
<p>On a server, add the scheduler to the crontab of the user that owns the application, and keep a queue worker running — <a href="/docs/production/">Production</a> has the Supervisor and systemd files:</p>
<?= code('* * * * * cd /var/www/boogle && php artisan schedule:run >> /dev/null 2>&1', 'text', 'crontab -e') ?>

<h2>Connect the first app</h2>
<p>Create a project from <strong>Projects → New project</strong>: Boogle takes you to its <strong>Installation</strong> tab, with the exact values to paste in the app.</p>
<?= shot('installation', 'The Installation tab of a project: four steps with the credentials filled in, and the credentials card') ?>
<p>Then follow <a href="/docs/client/">Client apps</a>, or just the tab: <code>composer require andreapollastri/boogle-client</code>, three lines of <code>.env</code>, one line in <code>bootstrap/app.php</code>, and <code>php artisan boogle:test</code>. The tab turns green when the first exception arrives.</p>
<?php },
];
