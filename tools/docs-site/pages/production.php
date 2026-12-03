<?php

return [
    'path' => '/docs/production/',
    'title' => 'Production',
    'description' => 'Run Boogle on a server: the scheduler in cron, queue workers with Supervisor or systemd, deploying with Cipi or Deployer, and the checklist after a deploy.',
    'lead' => 'In production Boogle needs what every Laravel app with a queue needs: a web server, the scheduler every minute, and a queue worker that never stops.',
    'og' => ['title' => 'Boogle {in production}', 'kicker' => 'Docs · Run'],
    'body' => function () { ?>

<h2 id="scheduler">The scheduler</h2>
<p>One cron entry, for the user that owns the application — it runs the updates too, so it needs write access to it:</p>
<?= code('* * * * * cd /var/www/boogle && php artisan schedule:run >> /dev/null 2>&1', 'text', 'crontab -e') ?>
<?= table(['Command', 'When', 'Does'], [
    ['<code>projects:check-uptime</code>', 'Every minute', 'Checks every monitored project, opens and closes outages'],
    ['<code>exceptions:send-digests</code>', 'Every minute', 'Emails new and repeated errors, once per window'],
    ['<code>exceptions:prune-old</code>', 'Daily, 04:00', 'Deletes what is older than the <a href="/docs/configuration/#retention">retention</a>'],
    ['<code>app:update pending</code>', 'Every minute', 'Starts an update an administrator asked for'],
    ['<code>app:update apply --auto</code>', 'Daily, <code>APP_UPDATE_TIME</code>', 'The nightly update, while it is on'],
]) ?>

<h2 id="queue">Queue workers</h2>
<p>Ingestion and emails go through the queue. With Supervisor, <code>/etc/supervisor/conf.d/boogle-worker.conf</code>:</p>
<?= code("[program:boogle-worker]\nprocess_name=%(program_name)s_%(process_num)02d\ncommand=php /var/www/boogle/artisan queue:work --sleep=3 --tries=3 --timeout=120\nautostart=true\nautorestart=true\nstopasgroup=true\nkillasgroup=true\nuser=www-data\nnumprocs=2\nredirect_stderr=true\nstdout_logfile=/var/www/boogle/storage/logs/worker.log\nstopwaitsecs=3600", 'text', 'boogle-worker.conf') ?>
<?= code("sudo supervisorctl reread\nsudo supervisorctl update\nsudo supervisorctl start 'boogle-worker:*'") ?>
<p>Or with systemd, <code>/etc/systemd/system/boogle-queue.service</code>:</p>
<?= code("[Unit]\nDescription=Boogle queue worker\nAfter=network.target\n\n[Service]\nUser=www-data\nGroup=www-data\nRestart=always\nWorkingDirectory=/var/www/boogle\nExecStart=/usr/bin/php /var/www/boogle/artisan queue:work --sleep=3 --tries=3 --timeout=120\n\n[Install]\nWantedBy=multi-user.target", 'text', 'boogle-queue.service') ?>
<?= code("sudo systemctl daemon-reload\nsudo systemctl enable --now boogle-queue") ?>

<h2 id="cipi">Deploy with Cipi</h2>
<p><a href="https://cipi.sh/">Cipi</a> provisions a VPS for Laravel and deploys with releases (<code>releases/</code>, <code>current</code>, <code>shared/</code>), its own scheduler and workers. Create the app from this repository, set its <code>.env</code>, and deploy; Boogle’s <a href="/docs/updates/">self-updates</a> understand Cipi’s layout and keep working alongside <code>cipi deploy</code>. Deployer’s layout works the same way.</p>

<h2 id="checklist">After a deploy</h2>
<ul>
  <li><code>php artisan migrate --force</code></li>
  <li><code>php artisan config:cache</code>, <code>route:cache</code>, <code>view:cache</code></li>
  <li><code>php artisan queue:restart</code></li>
  <li><code>storage</code> and <code>bootstrap/cache</code> writable by the web server</li>
  <li>The scheduler runs every minute, the workers are up, a test email arrives</li>
  <li><strong>Updates</strong> shows the installed release and no scheduler warning</li>
</ul>
<?= callout('<p>Releases carry the built panel in <code>public/build</code>: a server does not need Node to run Boogle, only to build it from a commit that does not carry it.</p>', 'tip') ?>
<?php },
];
