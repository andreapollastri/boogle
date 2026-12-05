<?php

return [
    'path' => '/docs/whats-new/',
    'title' => 'What’s new in 2.0',
    'nav' => 'What’s new',
    'description' => 'Boogle 2.0: a new panel in React and shadcn/ui with dark mode, two-factor recovery codes, project owners, rate limits, concurrent uptime checks with confirmation, lighter digests and configurable retention.',
    'lead' => 'Boogle 2.0 rewrites the panel from top to bottom and hardens what runs behind it. Your data, your projects, the client and the API stay as they are.',
    'og' => ['title' => 'Boogle 2: {a new panel}', 'kicker' => 'What’s new'],
    'body' => function () { ?>

<h3 id="v2-1">New in 2.1</h3>
<div class="defs">
  <dl><dt>Single sign-on</dt><dd>Any OpenID Connect provider — Checkin, Entra ID, Google, Okta, Keycloak and more — with roles from a claim and single sign-on only. See <a href="/docs/single-sign-on/">Single sign-on</a>.</dd></dl>
  <dl><dt>Passkeys and codes by email</dt><dd>Sign in without a password, or use a passkey or a code by email as the second factor beside the authenticator app.</dd></dl>
  <dl><dt>Audit log</dt><dd>Sign-ins, failures, second factors and the changes people make, with filters, CSV export and GDPR rules. See <a href="/docs/audit-log/">Audit log</a>.</dd></dl>
  <dl><dt>The sign-in page of the family</dt><dd>The form on one side and, from 1024px, a dark panel in Boogle's violet with the motto <em>See what broke. Fix it.</em> It fits the window at any size, a 13&Prime; laptop included.</dd></dl>
  <dl><dt>PostgreSQL</dt><dd>Opening a project no longer answers 500 on PostgreSQL (#4).</dd></dl>
</div>

<h2>A new panel</h2>
<p>The interface is now a React application on <a href="https://inertiajs.com/">Inertia</a> and <a href="https://ui.shadcn.com/">shadcn/ui</a>: minimal, fast between pages, and the same everywhere.</p>
<?= shots(shot('dashboard', 'The dashboard in the light theme'), shot('dashboard-dark', 'The dashboard in the dark theme')) ?>
<ul>
  <li><strong>Light, dark or the system’s</strong>, from the user menu or Profile → Appearance.</li>
  <li><strong>Dates in your time zone</strong>: stored in UTC, shown in the browser’s own.</li>
  <li><strong>A new ⌘K palette</strong> with projects, their exception lists, pages, themes and the global search.</li>
  <li><strong>Charts</strong> with tooltips for the activity of the dashboard and the response times of a project.</li>
  <li><strong>The API reference</strong> is a page of the panel, read from <code>openapi.json</code>: no script from a CDN.</li>
  <li><strong>Errors</strong> (403, 404, 429, 500, 503) are pages of the panel too.</li>
  <li>Self-hosted fonts (Geist): no request to a third-party font service.</li>
</ul>

<h2>Triage</h2>
<ul>
  <li>The position in the list (<em>1 / 35</em>) is the one of the list you came from, before opening the exception moved it from Open to Read.</li>
  <li>The installation tab of a new project waits for the first exception and turns green when it arrives.</li>
  <li>Bulk actions take a note too, and handle up to 500 exceptions at a time.</li>
</ul>

<h2>Security</h2>
<ul>
  <li><strong>Recovery codes</strong> for two-factor sign-in: eight, stored hashed, shown once, each usable once.</li>
  <li>Turning two-factor off, or making new recovery codes, asks for the password.</li>
  <li>Administrators can turn off two-factor for someone who lost their phone.</li>
  <li><strong>Sign-in and two-factor attempts are throttled</strong> (five a minute per address), and so are password resets.</li>
  <li>The forgot-password form no longer tells whether an address has an account.</li>
  <li>The ingestion token is compared in constant time; ingestion is <strong>rate limited per project</strong>, the admin API per token.</li>
  <li>Security headers on every page, and share links are rate limited and never indexed.</li>
</ul>

<h2>Projects and people</h2>
<ul>
  <li><strong>Owners manage their projects</strong>: whoever creates a project can open its settings and installation, rotate its token and delete it — not only administrators.</li>
  <li>Members of a group get the emails of its projects, not only the people assigned to each project.</li>
  <li>Changing someone’s projects keeps the projects they own.</li>
</ul>

<h2>Under the hood</h2>
<ul>
  <li><strong>Uptime checks run side by side</strong> (ten at a time by default), and a failure is confirmed by a second request before it opens an outage.</li>
  <li><strong>Digests</strong> only look at errors seen recently: the minute-by-minute job no longer grows with the history.</li>
  <li><strong>Retention</strong> of exceptions, outages and uptime checks is configurable, and pruned once a night instead of every minute.</li>
  <li>The scheduled commands never overlap.</li>
  <li>Laravel 13.45, Inertia 3, Tailwind 4, Vite 8, React 19, TypeScript; PHP 8.4.</li>
</ul>

<p>Upgrading from 1.x: see <a href="/docs/upgrading/">Upgrading to 2.0</a>. The full list is in the <a href="<?= REPO ?>/blob/main/CHANGELOG.md">changelog</a>.</p>
<?php },
];
