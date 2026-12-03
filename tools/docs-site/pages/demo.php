<?php

return [
    'path' => '/docs/demo/',
    'title' => 'Demo data',
    'description' => 'Fill Boogle with a lived-in demo: six projects in three groups, five people, about eighty exceptions with history, past and ongoing outages, and thirty days of uptime checks.',
    'lead' => 'Before wiring your apps, look around a Boogle that has been running for a month. Every screenshot of this site comes from it.',
    'og' => ['title' => 'A month of errors, {in one command}', 'kicker' => 'Docs · Start'],
    'body' => function () { ?>

<?= code('php artisan migrate:fresh --seed --seeder=DemoSeeder') ?>
<?= callout('<p><strong>It wipes the database.</strong> Run it on a local or throwaway installation only.</p>', 'warn') ?>

<h2>What it creates</h2>
<?= table(['', 'In the demo'], [
    ['Groups', '<em>E-commerce</em> (<code>#SHOP</code>), <em>Internal tools</em> (<code>#OPS</code>), <em>Marketing sites</em> (<code>#BUG</code>)'],
    ['Projects', 'Storefront, Checkout API, Back Office, Billing Service (offline right now), Company Website, Docs Portal (not monitored)'],
    ['People', 'Admin User and Elena Conti (administrators); Giulia Bianchi, Marco Rossi and Luca Ferri (members, through groups and projects)'],
    ['Exceptions', 'About eighty, in the boogle-client payload format, with requests, affected users, runtimes, status history and notes'],
    ['Uptime', 'Thirty days of checks a minute, past outages, and one still going on'],
    ['API', 'A personal token of the administrator, named “CI release pipeline”'],
]) ?>
<p>Sign in as <code>admin@users.test</code> / <code>password</code>. The other people have the same password: sign in as <code>giulia@users.test</code> to see Boogle as a member of the <em>E-commerce</em> group.</p>
<?= shot('dashboard', 'The dashboard of the demo: six projects, one offline, the activity of two weeks and the latest exceptions', ['caption' => 'The demo’s dashboard: Billing Service is offline, Storefront has the most open exceptions.']) ?>

<h2>Things to try</h2>
<ul>
  <li>Press <kbd>⌘K</kbd> and type <code>#SHOP</code>, or the name of a project.</li>
  <li>Open <strong>Storefront → Exceptions → Open</strong>, open the first one, and walk the list with <kbd>J</kbd> and <kbd>K</kbd>.</li>
  <li>Mark one <strong>Fixed</strong> with a note, with “Open the next exception after updating” ticked.</li>
  <li>Turn on <strong>Latest per error</strong> on a list, and click a <em>×14</em> badge.</li>
  <li>Open <strong>Billing Service</strong>: its outage is still open, with the email it would have sent.</li>
  <li>Switch to dark from the user menu at the bottom of the sidebar.</li>
</ul>
<?= callout('<p>Do not leave the scheduler running against demo data: the uptime checks would find every <code>example.com</code> project offline and open an outage for each.</p>', 'note') ?>
<?php },
];
