<?php

return [
    'path' => '/docs/uptime/',
    'title' => 'Uptime',
    'description' => 'Boogle requests every monitored project once a minute, confirms a failure with a second request, opens an #OUT issue and emails the team, and closes it when the app answers again.',
    'lead' => 'Boogle checks every project once a minute. An outage is an issue like the others — #OUT3 — that opens, emails the team and closes on its own.',
    'og' => ['title' => 'Know it is down {before your users do}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>

<?= clips(['uptime'], ['caption' => 'A project’s uptime, an outage that opens, and how it ends.']) ?>

<h2>The check</h2>
<p><code>projects:check-uptime</code> runs every minute from the scheduler. For each project with uptime monitoring on it requests the <strong>health-check URL</strong> — or the project URL when there is none — without following redirects:</p>
<ul>
  <li>an answer below 400 is <strong>up</strong>; a 4xx, a 5xx, a timeout or a connection error is a failure;</li>
  <li>a failure is <strong>confirmed by a second request</strong> right away, so a single hiccup does not open an outage;</li>
  <li>projects are checked <strong>side by side</strong>, ten at a time by default, so a slow site never delays the others;</li>
  <li>every check is stored: when, success, the HTTP status, the response time.</li>
</ul>
<?= callout('<p>Point the health check at something cheap and honest. Laravel answers <code>/up</code> out of the box; a route that also touches the database and the cache tells you more.</p>', 'tip') ?>

<h2 id="outages">Outages</h2>
<p>When a confirmed failure finds no outage already open for that URL, Boogle opens a <code>ProjectOfflineException</code> with an <code>#OUT</code> code and emails the people of the project. While it lasts, later failures add nothing.</p>
<p>The first successful check closes it: the outage goes to <strong>Done</strong> by itself, with <em>Service back online; outage lasted 19 minutes</em> in its history, and a recovery email goes out with the duration.</p>
<?= shot('exception-outage', 'An outage of Billing Service: when it went offline, still offline, for how long so far') ?>

<h2>The history</h2>
<p>The overview of a project shows thirty days as daily bars — green, amber, orange or red by the share of failed checks — and the last three hours of response times in five-minute buckets, with the checks that failed.</p>
<?= shot('project-uptime', 'Thirty days of daily bars and three hours of response times') ?>
<p>Uptime checks are kept for 45 days and outages for 30, by default: see <a href="/docs/configuration/#retention">Retention</a>.</p>

<h2>Settings</h2>
<?= table(['Variable', 'Default', ''], [
    ['<code>BOOGLE_UPTIME_TIMEOUT</code>', '<code>10</code>', 'Seconds before a request gives up'],
    ['<code>BOOGLE_UPTIME_CONCURRENCY</code>', '<code>10</code>', 'Projects checked at the same time'],
    ['<code>BOOGLE_UPTIME_USER_AGENT</code>', '<code>Boogle uptime monitor (+…)</code>', 'What the request says it is, for your logs and firewalls'],
]) ?>
<p>Turn monitoring on or off, and set the health-check URL, per project in <strong>Settings</strong>.</p>
<?php },
];
