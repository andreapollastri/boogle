<?php

return [
    'path' => '/docs/projects/',
    'title' => 'Projects & groups',
    'description' => 'One project per monitored app, owned by whoever creates it; groups share projects with a team and give their issues a prefix such as #SHOP12.',
    'lead' => 'A project is one application you watch: its exceptions, its uptime, its key and token. A group puts projects together, for a team and an issue prefix.',
    'og' => ['title' => 'Projects, groups, {issue codes}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>

<?= shot('projects', 'The Projects page: a card per project with its health, open and total exceptions, and fourteen days of activity') ?>

<h2>Projects</h2>
<p>Create one from <strong>Projects → New project</strong>: a name, the URL of the app, whether to check its uptime (and at which address), a description and, for administrators, a group. Boogle generates its <strong>project key</strong> and its <strong>API token</strong> and takes you to its <a href="/docs/client/">Installation</a> tab.</p>
<p>Every project page has the same tabs:</p>
<?= table(['Tab', 'What it shows', 'Who sees it'], [
    ['Overview', 'Open, read and fixed exceptions, the last 24 hours, uptime, the key, the team', 'Everyone with access'],
    ['Exceptions', 'The list, its filters and bulk actions; the detail of each exception', 'Everyone with access'],
    ['Installation', 'The credentials and the snippets for the client', 'Owners and administrators'],
    ['Settings', 'Name, URL, uptime, group, description; the token; delete', 'Owners and administrators'],
]) ?>
<?= shot('project-overview', 'The overview of Storefront: four numbers, the unresolved exceptions, the project card and the team') ?>

<h2 id="access">Who sees a project</h2>
<ul>
  <li><strong>Administrators</strong> see and manage every project, group and user.</li>
  <li><strong>Owners</strong> — whoever created the project — see it and manage it: settings, installation, token, delete.</li>
  <li><strong>Members</strong> assigned to the project see it and triage its exceptions.</li>
  <li><strong>Group members</strong> see every project of the group, those added later too.</li>
</ul>
<p>The <em>Team</em> card of the overview lists everyone who sees the project, and how. Assignments are made from <a href="/docs/security/#users">Users</a>.</p>

<h2 id="groups">Groups and issue codes</h2>
<p>Every exception gets an <strong>issue code</strong>: a prefix and a number, such as <code>#BUG42</code>. Projects without a group use <code>BUG</code>; a group may have a prefix of its own (letters and numbers, up to eight), and its projects <strong>share the counter</strong>: <code>#SHOP1</code> on Storefront, <code>#SHOP2</code> on Checkout API. Outages always use <code>OUT</code>, which no group may take.</p>
<?= shot('groups', 'The Groups page: three groups with their prefix, their projects and their members') ?>
<p>An issue code works everywhere: in the search of a list, in the global search, in the <kbd>⌘K</kbd> palette (a single match opens the exception directly) and in the API.</p>
<?= callout('<p>Changing the prefix of a group changes the codes of the exceptions that come next; the ones already reported keep theirs.</p>', 'note') ?>

<h2>Deleting a project</h2>
<p>From <strong>Settings → Delete the project</strong>. The app’s client is refused from that moment. The project is soft-deleted, so the rows stay in the database until you remove them.</p>
<?php },
];
