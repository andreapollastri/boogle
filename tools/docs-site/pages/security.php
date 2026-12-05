<?php

return [
    'path' => '/docs/security/',
    'title' => 'Security & privacy',
    'description' => 'Users and roles, project owners, second factors (authenticator app, passkeys, codes by email), throttling and rate limits, security headers, and how Boogle keeps sensitive request data out of sight.',
    'lead' => 'Boogle holds your users’ requests. It keeps them on your server, shows them only to the people of each project, and lets you hide the parts that are nobody’s business.',
    'og' => ['title' => 'Your users’ requests, {in good hands}', 'kicker' => 'Docs · Run'],
    'body' => function () { ?>

<h2 id="users">Users and roles</h2>
<p>Administrators create users from <strong>Users</strong>, with a strong password filled in for them to send. There is no public sign-up.</p>
<?= shots(shot('users', 'The Users page: administrators and members, their access and two-factor status'), shot('user-form', 'A new user: name, email, role, a generated password, groups and projects')) ?>
<?= table(['', 'Administrator', 'Member'], [
    ['Projects', 'All', 'Assigned ones, those of their groups, and those they created'],
    ['Triage, share, export', 'Yes', 'On the projects they see'],
    ['Settings, installation, token, delete', 'All projects', 'Projects they own'],
    ['Groups, users, updates', 'Yes', 'No'],
    ['Admin API', 'Yes', 'No (403)'],
]) ?>

<h2 id="two-factor">Second factor</h2>
<p>From <strong>Profile → Security</strong>, each person adds one or more second factors; after the password, Boogle asks for one of them:</p>
<?= table(['Second factor', 'How it works'], [
    ['Authenticator app', 'Scan the QR code with an authenticator app (1Password, Google Authenticator, Authy…), enter the six digits, and save the <strong>eight recovery codes</strong> shown once: each signs in once when the phone is not at hand.'],
    ['Passkey or security key', 'A fingerprint, a face or a YubiKey. It signs in <strong>without the password</strong> (it already is two factors), or confirms the second step after it — only the passkeys of that same account are asked for. A passkey cannot be phished.'],
    ['Codes by email', 'A 6-digit code sent after the password, switched on with a first code that proves the mailbox. It works for ten minutes and five attempts, in the browser that asked for it.'],
]) ?>
<?= shots(shot('profile-security', 'Profile, Security: the password, the authenticator app, passkeys and codes by email'), shot('two-factor-challenge', 'After the password: a passkey of this account, or a code by email')) ?>
<p>Turning a factor off asks for the password. An administrator can remove the second factors of someone who lost them, from the user’s page. People who sign in through <a href="/docs/single-sign-on/">single sign-on</a> use the second factor of the provider, unless you ask for Boogle’s too. Every change lands in the <a href="/docs/audit-log/">audit log</a>.</p>

<h2 id="limits">Throttling</h2>
<ul>
  <li>Sign-in: five failed attempts a minute per address and IP, then a wait; the same for two-factor codes.</li>
  <li>Password reset: six requests a minute; the form never says whether an address has an account.</li>
  <li>Ingestion: <code>BOOGLE_INGEST_PER_MINUTE</code> reports a minute per project (600); the token is compared in constant time.</li>
  <li>Admin API: 120 requests a minute per token. Share links: 60 a minute per visitor.</li>
</ul>

<h2 id="privacy">Privacy</h2>
<p>The client may send the full HTTP context. Two settings keep the most sensitive parts out of the exception page, the exports and the share links:</p>
<?= code("BOOGLE_UI_SHOW_HTTP_HEADERS=false\nBOOGLE_UI_SHOW_HTTP_SESSION=false", 'dotenv') ?>
<p>Share links never show the affected user. To keep something from reaching Boogle at all, filter it in the client’s <code>config/boogle.php</code> of the monitored app.</p>

<h2>Headers</h2>
<p>Every page of the panel is sent with <code>X-Frame-Options: DENY</code>, <code>X-Content-Type-Options: nosniff</code>, a strict referrer policy, a restrictive permissions policy and <code>X-Robots-Tag: noindex</code>. Over HTTPS, page data kept in the browser’s history is encrypted, so the back button shows nothing after signing out.</p>
<?php },
];
