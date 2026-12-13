<?php

return [
    'path' => '/docs/exceptions/',
    'title' => 'Triage',
    'nav' => 'Exceptions & triage',
    'h1' => 'Exceptions and triage',
    'description' => 'How Boogle stores, groups and shows exceptions, the four statuses, the list and its filters, the detail page, keyboard triage with J, K and U, and bulk actions.',
    'lead' => 'Every exception is an item with a status. The job is to move each one from Open to Done — quickly, with a note when it helps, and without losing count of the ones that come back.',
    'og' => ['title' => 'See what broke. {Fix it. Move on.}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>

<?= clips(['triage', 'resolve'], ['label' => 'From the list to the exception, and on to the next one']) ?>

<h2 id="statuses">Four statuses</h2>
<?= table(['Status', 'Means', 'How it gets there'], [
    ['<strong>Open</strong>', 'Nobody has looked at it yet', 'Every new exception and outage'],
    ['<strong>Read</strong>', 'Someone saw it', 'Opening it in the panel, or by hand'],
    ['<strong>Fixed</strong>', 'A fix shipped, waiting to be verified', 'By hand, in bulk or from the API'],
    ['<strong>Done</strong>', 'Verified and closed', 'By hand, in bulk, from the API — or by itself when an outage ends'],
]) ?>
<p>Every change goes into the <strong>history</strong> of the exception: when, who, from where (<em>Panel</em>, <em>Viewed</em>, <em>Bulk</em>, <em>API</em>, <em>MCP</em>, <em>Automatic</em>), and the note if there is one.</p>

<h2 id="list">The list</h2>
<?= shot('exceptions', 'The exceptions of Storefront: status tabs with counts, the search, the type and date filters, Latest per error, and the rows') ?>
<ul>
  <li><strong>Status tabs</strong> with counts that follow the other filters.</li>
  <li><strong>Search</strong> (<kbd>/</kbd> focuses it): an issue code (<code>#SHOP12</code>, <code>shop12</code>) finds exactly that one; anything else looks in the class, the message, the file, the URL and the host.</li>
  <li><strong>Type</strong>: bugs (<code>#BUG</code>), the group prefix, or outages (<code>#OUT</code>); <strong>dates</strong> from and to.</li>
  <li><strong>Latest per error</strong>: one row per fingerprint, the newest occurrence.</li>
  <li><strong>×N</strong>: how many times that error was seen; a click filters the list to it.</li>
</ul>
<p>Filters apply as you change them, live in the address (so a link to a list is a link to that view) and are remembered: the detail page knows which list you came from.</p>

<h2 id="fingerprint">Repeated errors</h2>
<p>The fingerprint of an exception is a hash of its class, message, file, line and class name. Each report is stored — so you see every request that hit the error — and the ones with the same fingerprint are counted together: <em>Seen ×14</em>, first and last time, and the other occurrences in the sidebar of the detail page.</p>

<h2 id="detail">The detail page</h2>
<?= shot('exception', 'An exception: the summary, the stack trace, and the sidebar with triage, the affected user, the runtime and the other occurrences') ?>
<ul>
  <li><strong>Summary</strong> — issue code, status, date, host, the class with its namespace, the message, the file and line relative to the app, how often it was seen.</li>
  <li><strong>Stack trace</strong> — application frames highlighted, consecutive vendor frames folded (a click unfolds them).</li>
  <li><strong>Request</strong> — method and URL, IP, browser and operating system, content type, referer and user agent; query string, payload, cookies, headers and session as tables. Headers and session can be <a href="/docs/security/#privacy">hidden</a>.</li>
  <li><strong>Affected user</strong>, <strong>runtime</strong> (PHP, Laravel, database, memory) and <strong>additional data</strong>, as the client sent them.</li>
  <li><strong>History</strong> of every status change, with notes.</li>
</ul>
<?= shot('exception-request', 'The Request card: method, URL, client facts and the payload as a table') ?>

<h2 id="keyboard">Triage from the keyboard</h2>
<p>Opening an exception marks it <strong>Read</strong>. The triage card moves it on with one click, with an optional note. With <em>Open the next exception after updating</em> ticked (it is remembered), Boogle opens the next one of the list you came from — or brings you back to the list when it was the last.</p>
<?= table(['Key', 'Does'], [
    ['<kbd>J</kbd>', 'Older exception in the list'],
    ['<kbd>K</kbd>', 'Newer exception in the list'],
    ['<kbd>U</kbd>', 'Back to the list, filters as they were'],
    ['<kbd>/</kbd>', 'Focus the search of the list'],
    ['<kbd>⌘K</kbd> / <kbd>Ctrl K</kbd>', 'The command palette'],
]) ?>

<h2 id="bulk">Bulk actions</h2>
<?= shot('exceptions-bulk', 'Three rows selected and the bar with Mark as Read, Fixed, Done, Reopen and Delete') ?>
<p>Tick rows (or all the rows of the page): a bar offers <strong>Read</strong>, <strong>Fixed</strong>, <strong>Done</strong>, <strong>Reopen</strong> and <strong>Delete</strong>. Each change is recorded in each history as <em>Bulk</em>. Deleting asks first and keeps the project’s counters right.</p>
<?php },
];
