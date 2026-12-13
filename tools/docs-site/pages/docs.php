<?php

return [
    'path' => '/docs/',
    'title' => 'Documentation',
    'nav' => 'Overview',
    'description' => 'The Boogle documentation: install it, connect your Laravel apps, triage exceptions, watch uptime, and run it in production with self-updates.',
    'lead' => 'Boogle is a self-hosted Laravel application that collects the exceptions of your other Laravel applications and checks that they are up. It runs on your server, keeps everything in your database, and is built around one daily job: seeing what broke and moving it on.',
    'og' => ['title' => 'The Boogle documentation', 'kicker' => 'Docs'],
    'body' => function () { ?>

<?= cards([
    ['/docs/quickstart/', 'Quickstart', 'Clone, one setup command, the scheduler and a queue worker: Boogle running in a few minutes.', 'terminal'],
    ['/docs/client/', 'Client apps', 'Install boogle-client in a Laravel app, add three lines of .env, and its exceptions arrive.', 'code'],
    ['/docs/exceptions/', 'Triage', 'Issue codes, statuses, the list and its filters, the detail page, J and K, bulk actions.', 'bug'],
    ['/docs/uptime/', 'Uptime', 'A request a minute, outages as #OUT issues, recovery, thirty days of history.', 'activity'],
    ['/docs/production/', 'Production', 'Cron, queue workers, Supervisor or systemd, Cipi, and the checklist after a deploy.', 'server'],
    ['/docs/updates/', 'Updates', 'Stable or beta, nightly or on demand, with a database backup and a rollback.', 'refresh'],
]) ?>

<h2>Boogle in one minute</h2>
<?= clips(['triage', 'resolve', 'uptime'], ['label' => 'From the dashboard to a fixed exception, and an outage that closes itself']) ?>
<p>A monitored app sends each exception it reports to <code>POST /api/log</code>, with its project key and token. Boogle queues it, gives it an issue code and a fingerprint, and from then on it is an item of a list you work through:</p>
<ul>
  <li><strong>Projects and groups</strong> — one project per app; a group shares projects with a team and numbers their issues with a prefix of its own (<code>#SHOP12</code>).</li>
  <li><strong>Exceptions</strong> — four states (Open, Read, Fixed, Done), a history of every change with who made it and why, repeats counted by fingerprint.</li>
  <li><strong>Uptime</strong> — every project requested once a minute; outages open and close on their own, as <code>#OUT</code> issues.</li>
  <li><strong>Notifications</strong> — one email per error and person per window, outages and recoveries as they happen.</li>
  <li><strong>The panel</strong> — React and shadcn/ui, light and dark, <kbd>⌘K</kbd> everywhere, keyboard triage, share links, exports for your tracker or your AI agent.</li>
</ul>

<h2>Where to go next</h2>
<?= cards([
    ['/docs/demo/', 'Demo data', 'A lived-in Boogle in one command, to look around before wiring anything.'],
    ['/docs/projects/', 'Projects & groups', 'Who sees what, issue prefixes, owners and members.'],
    ['/docs/notifications/', 'Notifications', 'Digests, snooze windows, outages, who gets what.'],
    ['/docs/mcp/', 'MCP server', 'Your AI client reads a project, fixes an issue in the repository and reports back.'],
    ['/docs/api/', 'Admin API', 'Sanctum tokens, the endpoints, the OpenAPI reference in the panel.'],
    ['/docs/security/', 'Security & privacy', 'Roles, two-factor, rate limits, what stays hidden.'],
    ['/docs/whats-new/', 'What’s new in 2.0', 'A new panel, recovery codes, owners, concurrent checks.'],
]) ?>

<?= callout('<p><strong>Prefer to read it all at once?</strong> The whole documentation is one plain-text file for you or your agent: <a href="/llms-full.txt">llms-full.txt</a>. Its index is <a href="/llms.txt">llms.txt</a>.</p>', 'tip') ?>
<?php },
];
