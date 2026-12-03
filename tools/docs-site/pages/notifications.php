<?php

return [
    'path' => '/docs/notifications/',
    'title' => 'Notifications',
    'description' => 'Who gets which email: one digest per error and person per snooze window, outage and recovery alerts, and how to turn them off.',
    'lead' => 'Boogle emails the people of a project — its members and the members of its group — and never the same error twice in the same window.',
    'og' => ['title' => 'One email per error, {not one per event}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>

<h2>Who gets them</h2>
<p>The people of a project: whoever it is assigned to (its owners included), the owner of its group and the members of its group. Administrators who are not among them see everything in the panel but get no email for it.</p>
<p>Each person turns email on or off, and chooses the window, in <strong>Profile → Notifications</strong>.</p>
<?= shot('profile-notifications', 'Profile, Notifications: Email me, and one email per error every 15 minutes') ?>

<h2 id="digests">Digests</h2>
<p><code>exceptions:send-digests</code> runs every minute. For each person and each error (fingerprint) with new occurrences, it sends <strong>one email per snooze window</strong> — 15 minutes by default, from 1 to 1440 — with how many times the error happened since the last one, the latest occurrence and a link to it.</p>
<?= code("[Boogle] 🪲 #SHOP54 — 14 occurrences in Storefront\n\nWe found this exception 14 times since the last notification window.\nErrorException\nUndefined array key \"shipping_address\"\nFile: app/Http/Controllers/CheckoutController.php line 142\n\n→ View latest occurrence", 'text', 'Email') ?>
<p>A new error is emailed within a minute; an error that keeps coming is summarised once per window. Only errors seen in the last day are looked at, so the job costs the same with a year of history.</p>

<h2>Outages and recoveries</h2>
<p>An outage emails the people of the project as soon as it opens (<em>🔴 #OUT3 — Billing Service is offline</em>), and again when it closes, with how long it lasted (<em>🟢 #OUT3 — Billing Service is back online</em>).</p>

<h2>The mailer</h2>
<p>Emails go through Laravel’s mailer and the queue: set <code>MAIL_*</code> in <code>.env</code> and keep a <a href="/docs/production/#queue">queue worker</a> running. If nothing arrives, check both — and <code>storage/logs</code>.</p>
<?php },
];
