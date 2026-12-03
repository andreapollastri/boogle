<?php

return [
    'path' => '/docs/search/',
    'title' => 'Search & keyboard',
    'description' => 'The ⌘K command palette, the global search across every project, issue codes that jump straight to an exception, and the keyboard shortcuts of the panel.',
    'lead' => 'Most of Boogle is a few keys away: ⌘K to go anywhere, / to search a list, J and K to walk it.',
    'og' => ['title' => '⌘K, / and {J K U}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>

<?= clips(['palette'], ['caption' => 'The palette, and the search across every project.']) ?>

<h2 id="palette">The command palette</h2>
<p><kbd>⌘K</kbd> on a Mac, <kbd>Ctrl K</kbd> elsewhere, or <em>Search…</em> at the top of the sidebar. Type to find:</p>
<ul>
  <li><strong>Projects</strong>, by name, host or group, with their health and open exceptions;</li>
  <li>the <strong>exception list</strong> of a project;</li>
  <li><strong>pages</strong>: dashboard, projects, new project, groups, users, updates, profile, API reference;</li>
  <li>the <strong>themes</strong>: light, dark, system;</li>
  <li>and, last, <strong>search exceptions</strong> for what you typed.</li>
</ul>
<?= shot('palette', 'The command palette with “shop” typed: two projects and the search') ?>

<h2 id="search">The global search</h2>
<p><code>/search</code> looks through the exceptions of every project you can open — class, message, file, URL and host — and lists the projects whose name or URL match. An <strong>issue code</strong> with a single match (<code>#SHOP42</code>, <code>shop42</code>) skips the results and opens the exception.</p>
<?= shot('search', 'Search results for “checkout”: the matching exceptions across projects') ?>

<h2 id="shortcuts">Shortcuts</h2>
<?= table(['Key', 'Where', 'Does'], [
    ['<kbd>⌘K</kbd> / <kbd>Ctrl K</kbd>', 'Everywhere', 'The command palette'],
    ['<kbd>/</kbd>', 'Lists', 'Focus the search (the palette where there is none)'],
    ['<kbd>J</kbd>', 'An exception', 'Older exception in the list you came from'],
    ['<kbd>K</kbd>', 'An exception', 'Newer exception'],
    ['<kbd>U</kbd>', 'An exception', 'Back to the list, filters as they were'],
    ['<kbd>↑</kbd> <kbd>↓</kbd> <kbd>↵</kbd> <kbd>esc</kbd>', 'The palette', 'Move, open, close'],
]) ?>
<?php },
];
