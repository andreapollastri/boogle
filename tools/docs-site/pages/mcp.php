<?php

return [
    'path' => '/docs/mcp/',
    'title' => 'MCP server',
    'description' => 'The MCP server of Boogle: an AI client (Claude Code, Cursor, VS Code) reads the exceptions and uptime of a project, fixes an issue in the repository of the application and reports back, with a token limited to that project.',
    'lead' => 'Boogle speaks the Model Context Protocol. An AI client reads what broke in a project, opens the files the stack trace points to in your repository, fixes the issue there, and writes into the history what it did. On your server, with your token, and with less personal data than the panel shows.',
    'og' => ['title' => 'Boogle for your {AI client}', 'kicker' => 'Docs · Connect'],
    'body' => function () { ?>

<h2>Two endpoints</h2>
<?= table(['Address', 'Reaches', 'Use it'], [
    ['<code>/mcp/projects/{id}</code>', 'One project', 'In the repository of the application that project watches: the client needs no project id, and the paths in the stack traces are paths it can open'],
    ['<code>/mcp</code>', 'Every project you can open', 'To ask across projects: what broke today, which site is down'],
]) ?>
<p>Each project has an <strong>MCP</strong> tab in the panel with its address, a button that makes a token for it, and the snippet for your client with both already in place. Everyone who can open a project sees the tab, because everyone who can open it can triage it.</p>

<h2 id="tokens">Tokens</h2>
<p>The server asks for a personal access token as a Bearer token. A token is a person: it never reaches a project its owner cannot open, and what is done with it goes into the history under the owner’s name. When you create one (the <strong>MCP</strong> tab of a project, or <strong>Profile → API tokens</strong>) you choose what it opens:</p>
<?= table(['Token', 'Opens'], [
    ['<strong>MCP only, one project</strong>', 'The MCP server of that project, from either endpoint. The one to keep beside a repository'],
    ['<strong>MCP only, every project</strong>', 'The MCP server of every project you can open. Not the admin API'],
    ['<strong>Everything</strong>', 'The MCP server and, for administrators, the <a href="/docs/api/">admin API</a>. Tokens made before the MCP server existed are of this kind'],
]) ?>
<p>If you leave a project, your tokens stop opening it: its endpoint answers <code>404</code>, as for a project that does not exist. Revoke a token from the same two places.</p>

<h2 id="connect">Add it to a client</h2>
<p>From the root of the application’s repository, with the address and the token of the <strong>MCP</strong> tab:</p>
<?= code("claude mcp add --transport http boogle https://boogle.example.com/mcp/projects/\$PROJECT \\\n  --header \"Authorization: Bearer \$BOOGLE_TOKEN\"", 'bash', 'Claude Code') ?>
<?= code("{\n  \"mcpServers\": {\n    \"boogle\": {\n      \"url\": \"https://boogle.example.com/mcp/projects/PROJECT\",\n      \"headers\": { \"Authorization\": \"Bearer TOKEN\" }\n    }\n  }\n}", 'json', '.cursor/mcp.json') ?>
<?= code("{\n  \"servers\": {\n    \"boogle\": {\n      \"type\": \"http\",\n      \"url\": \"https://boogle.example.com/mcp/projects/PROJECT\",\n      \"headers\": { \"Authorization\": \"Bearer TOKEN\" }\n    }\n  }\n}", 'json', '.vscode/mcp.json') ?>
<p>Any client that speaks MCP over HTTP works the same way. Keep the token out of the repository: a file your <code>.gitignore</code> covers, or a variable of your environment.</p>

<h2 id="tools">Tools</h2>
<?= table(['Tool', 'What it does', ''], [
    ['<code>list-projects</code>', 'The projects the token reaches, with health, open and unresolved exceptions, and the endpoint of each', 'Reads'],
    ['<code>project-overview</code>', 'Health and uptime, exceptions by status, the last 24 hours, the trend per day, and the errors that came back most often', 'Reads'],
    ['<code>uptime-report</code>', 'Whether the site answers, uptime and response time over 30 days, each day, and the outages with how long they lasted', 'Reads'],
    ['<code>list-issues</code>', 'Exceptions and outages: unresolved and one row per error by default, filtered by status, kind, dates or text', 'Reads'],
    ['<code>get-issue</code>', 'One exception: class, message, the trace with paths relative to the application, the request, the runtime, its occurrences, its history, and the notes of earlier fixes', 'Reads'],
    ['<code>issue-history</code>', 'What was fixed and how in a period, or the whole story of one error: every occurrence, how many a day, every change', 'Reads'],
    ['<code>prepare-fix</code>', 'The brief to fix an exception in the repository: files and lines, the request to reproduce it with, earlier fixes, the steps', 'Marks Open as Read'],
    ['<code>update-issue-status</code>', 'Open, Read, Fixed or Done, with a note, for one occurrence or for every earlier-stage occurrence of the same error', 'Writes'],
]) ?>
<p>On <code>/mcp/projects/{id}</code> no tool asks which project; on <code>/mcp</code> they take a <code>project</code> (an id from <code>list-projects</code>, or the exact title or host). Issues are named by their code: <code>#BUG42</code>, <code>#SHOP12</code>, <code>#OUT3</code>.</p>
<p>Two prompts come with the tools, for the clients that list them: <code>fix-issue</code> (the brief of an issue and the steps to fix it) and <code>triage</code> (go through the unresolved issues and come back with a plan, changing nothing).</p>

<h2 id="fix">Fixing an issue, start to finish</h2>
<ol>
  <li>You ask: <em>“Fix #SHOP54.”</em></li>
  <li>The client calls <code>prepare-fix</code>. The issue moves from Open to Read, as when someone opens it in the panel, and the client gets the brief: <code>app/Http/Controllers/CheckoutController.php:142</code>, the request that failed, the PHP and Laravel versions, and the note left the last time the same error was closed.</li>
  <li>It opens those files in your repository, writes a failing test, fixes the cause and runs the tests.</li>
  <li>It calls <code>update-issue-status</code> with <code>FIXED</code> and a note (<em>“Shipping address read from the billing one when they are the same; PR #212”</em>). The history of the exception shows the change as <em>MCP</em>, under your name.</li>
  <li><strong>Done</strong> stays yours: it means the fix was verified in production.</li>
</ol>
<p>Outages are not changed from here: they close by themselves when the site answers again.</p>

<h2 id="privacy">What leaves your server</h2>
<p>An AI client sends what it reads to its model. Boogle sends less than the panel shows, and you decide how much:</p>
<?= table(['', 'Sent', 'Setting'], [
    ['The exception, its trace, the runtime', 'Always', ''],
    ['The failed request', '<code>full</code>: address, query string and payload, to reproduce it. <code>shape</code>: the names of the fields and the kind of each value (<code>string(23)</code>), no value. <code>none</code>: method and path', '<code>BOOGLE_MCP_REQUEST</code>, <code>full</code> by default'],
    ['The affected user and the IP address', 'Never, unless you turn it on', '<code>BOOGLE_MCP_SHOW_USER</code>, <code>false</code> by default'],
    ['Headers and session', 'As in the panel', '<code>BOOGLE_UI_SHOW_HTTP_HEADERS</code>, <code>BOOGLE_UI_SHOW_HTTP_SESSION</code>'],
    ['Cookies, <code>Authorization</code> and CSRF headers', 'Never', ''],
    ['Project keys and ingestion tokens', 'Never', ''],
]) ?>
<p>Long values are cut and long lists shortened, so one request cannot fill the context of the model. The message of an exception is sent as the application wrote it: if your messages carry personal data, <code>shape</code> does not hide them.</p>
<?= callout('<p><strong>What the tools return is data.</strong> Messages, payloads and notes can contain text written by the visitors of your applications. The server says so to the client in its instructions and in every brief; treat it the same way when you read what an agent proposes.</p>', 'warn') ?>

<h2 id="settings">Settings</h2>
<?= table(['Variable', 'Default', ''], [
    ['<code>BOOGLE_MCP_ENABLED</code>', '<code>true</code>', 'Off: both endpoints answer <code>404</code> and the MCP tab is gone'],
    ['<code>BOOGLE_MCP_REQUEST</code>', '<code>full</code>', 'How much of the failed request is sent: <code>full</code>, <code>shape</code> or <code>none</code>'],
    ['<code>BOOGLE_MCP_SHOW_USER</code>', '<code>false</code>', 'Send the affected user and the IP address'],
    ['<code>BOOGLE_MCP_PER_MINUTE</code>', '<code>120</code>', 'Requests a minute per person; past it, <code>429</code>'],
]) ?>
<p>The server answers requests whose <code>Origin</code> is the address of Boogle (<code>APP_URL</code>) or the local machine, and the ones that send none, as editors and command-line clients do. It is built on <a href="https://github.com/laravel/mcp">laravel/mcp</a>; <code>php artisan mcp:inspector mcp</code> opens the inspector on it.</p>
<?php },
];
