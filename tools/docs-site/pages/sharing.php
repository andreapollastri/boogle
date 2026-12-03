<?php

return [
    'path' => '/docs/sharing/',
    'title' => 'Share links & exports',
    'description' => 'Copy an exception as Markdown for your tracker or as a prompt for your AI agent, or share it with a read-only link that never shows the affected user.',
    'lead' => 'An exception rarely gets fixed in Boogle: it goes to an issue, a pull request, an agent or a colleague. Boogle hands it over in the shape each of them needs.',
    'og' => ['title' => 'Markdown for the issue, {a prompt for the agent}', 'kicker' => 'Docs · Use'],
    'body' => function () { ?>

<h2 id="markdown">Copy Markdown</h2>
<p>From the toolbar of an exception. The clipboard gets a Markdown document ready for GitHub, GitLab, Linear or Jira: the issue code, the project, the message, the date, the status and the host, then the location, the stack trace, the HTTP context, the additional data, the affected user and the runtime — each section only when there is something in it.</p>
<?= code("# Exception: ErrorException\n\n**Issue:** #SHOP54  \n**Project:** Storefront  \n**Error:**\n```\nUndefined array key \"shipping_address\"\n```\n\n## Location\n\n- **File:** `/var/www/storefront/releases/20260930/app/Http/Controllers/CheckoutController.php`\n- **Line:** `142`\n- **Method:** `POST`\n- **URL:** `https://shop.example.com/checkout`", 'markdown') ?>

<h2 id="prompt">Copy AI prompt</h2>
<p>The same context, framed as a request to an AI coding agent — Claude Code, Cursor, Copilot — for the <strong>root cause</strong>, a <strong>step-by-step fix</strong> and how to <strong>prevent</strong> it. Paste it in the agent that has your repository open.</p>
<?= callout('<p>Both exports follow the <a href="/docs/security/#privacy">privacy settings</a>: when headers or the session are hidden in the panel, they are left out of the exports too.</p>', 'note') ?>

<h2 id="links">Share links</h2>
<p><strong>Share link</strong> creates a read-only page of the exception at <code>/e/&lt;random&gt;</code>, for someone without an account — a freelancer, a vendor, a client. It shows the summary, the stack trace, the request and the runtime, and offers the same two exports. It <strong>never shows the affected user</strong>, is not indexed by search engines, and is rate limited.</p>
<?= shot('public', 'A shared exception, read-only: the summary, the stack trace, the request and the two copy buttons') ?>
<p><strong>Unshare</strong> turns the link off; sharing again makes a new address.</p>
<?php },
];
