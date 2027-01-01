<?php

$faq = [
    ['Is Boogle free?', 'Yes. Boogle is open source under the MIT license. Install it on as many servers as you like and watch as many apps as you like: no seats, no events quota, no plan to outgrow.'],
    ['What do I need to run it?', 'A server with PHP 8.6 (8.4 or newer), Composer, Node and a database Laravel supports (MySQL/MariaDB, PostgreSQL or SQLite), a cron entry for the scheduler and a queue worker. A small VPS is plenty; <a href="https://cipi.sh/">Cipi</a> sets one up with one command.'],
    ['Which apps can report to it?', 'Laravel 9 to 13, through the <code>andreapollastri/boogle-client</code> package: <code>composer require</code>, three lines of <code>.env</code>, one line where your app handles exceptions. Uptime checks work for any URL, Laravel or not.'],
    ['Does my data leave my server?', 'No. The exceptions, the requests, the affected users and the uptime history stay in your database. Boogle itself only reaches out to check your sites, to look for its own updates on GitHub, and to send the emails you ask for, through your own mailer.'],
    ['Can I hide sensitive request data?', 'Yes. Two settings keep the request headers and the session out of the exception page, the exports and the share links. Share links never show the affected user.'],
    ['How does it stay up to date?', 'From the Updates page, or every night by itself: it backs up the database, installs the new release, migrates and checks that it boots. If a step fails, the previous release and the database come back.'],
    ['Can I try it before wiring my apps?', 'Yes. <code>php artisan migrate:fresh --seed --seeder=DemoSeeder</code> fills it with six projects, five people, about eighty exceptions and thirty days of uptime. Every screenshot on this site comes from it.'],
];

return [
    'path' => '/',
    'title' => 'Boogle — Exceptions and uptime for your Laravel apps',
    'seo_title' => 'Boogle — Self-hosted exception tracking and uptime monitoring for Laravel',
    'description' => 'Boogle is an open-source, self-hosted Laravel app that collects the exceptions of your Laravel applications, checks they are up every minute, and makes triage fast: issue codes, ⌘K, J/K, share links and AI-ready exports.',
    'layout' => 'home',
    'og' => ['title' => 'Your errors, {on your server.}', 'kicker' => 'Exceptions and uptime for Laravel'],
    'faq' => $faq,
    'body' => function () use ($faq) { ?>

<section class="hero">
  <div class="wrap hero-in">
    <a class="pill" href="/docs/whats-new/"><b>v<?= e(VERSION) ?></b><span>A new panel on shadcn/ui, dark mode, recovery codes, faster checks</span><?= icon('arrow') ?></a>
    <h1>Your errors,<span class="line2"><span class="mark draw">on your server.</span></span></h1>
    <p class="lede">Boogle collects the <strong>exceptions</strong> of your Laravel apps and checks every minute that they are <strong>up</strong>. Each error gets an issue code, repeats are counted, the team gets one email per error and window — and triage is a keyboard away. Self-hosted, open source, yours.</p>
    <div class="hero-cta">
      <a class="btn btn-primary" href="/docs/quickstart/">Install Boogle <?= icon('arrow') ?></a>
      <a class="btn btn-ghost" href="#tour" data-play-clips="tour"><?= icon('play') ?> Watch it work</a>
    </div>
    <div class="install-wrap">
      <?= install(INSTALL, 'install-hero') ?>
      <div class="install-note hand" aria-hidden="true">one command, then ⌘K<?= scribble(3) ?></div>
    </div>
    <p class="tagline">See what broke. <strong>Fix it. Move on.</strong></p>
  </div>

  <div class="wrap">
    <div class="showcase reveal">
      <?= str_replace('<div class="clips" data-clips>', '<div class="clips" data-clips id="tour">', clips(['triage', 'resolve', 'bulk', 'palette', 'uptime', 'install', 'access'])) ?>
      <div class="annot annot-l" aria-hidden="true">real screens, in motion<?= scribble(2) ?></div>
    </div>
    <div class="agents">
      For the apps you build with
      <ul><li>Laravel 9 – 13</li><li>PHP 8.1+</li><li>MySQL</li><li>PostgreSQL</li><li>SQLite</li><li>Cipi</li><li>Deployer</li></ul>
    </div>
  </div>
</section>


<section class="section section-alt">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Why</span>
      <h2>An error tracker you own,<br>for the apps you already run.</h2>
      <p>Hosted trackers charge by event and keep your users’ requests on someone else’s servers. Boogle is a Laravel app like yours: it runs next to them, keeps everything in your database, and does the few things a team needs every day — well.</p>
    </div>
    <div class="trio">
      <div class="card reveal">
        <div class="was">“is it the same error as yesterday?”</div>
        <h3>One error, one count</h3>
        <p>Every exception gets an issue code (<code>#BUG42</code>, <code>#SHOP7</code>) and a fingerprint: <em>Seen ×14</em> tells you it is back, and one click lists every occurrence.</p>
      </div>
      <div class="card reveal">
        <div class="was">“who is looking at this?”</div>
        <h3>Four states, one history</h3>
        <p>Open, Read, Fixed, Done: opening an exception marks it read, a click moves it on with a note, and the history keeps who did what, from the panel, the API or in bulk.</p>
      </div>
      <div class="card reveal">
        <div class="was">“is the site even up?”</div>
        <h3>Uptime in the same place</h3>
        <p>A request a minute to every project. An outage is an issue like the others (<code>#OUT3</code>), emails the team, and closes itself when the app answers again.</p>
      </div>
    </div>
  </div>
</section>

<?= mk_videos(['Watch', 'Boogle, <span class="mark">in a minute</span>', 'A hand-drawn explainer, then the real panel at work. Pick one, sound on.'], ['what-is-boogle', 'demo-panel', 'connect-app']) ?>

<section class="section">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">01 — Triage</span>
        <h2>From the list to the fix, without the mouse</h2>
        <p>The list filters as you type, by issue code, class, message, file, URL or host, by status and type and date — and remembers where you were. Open an exception: <kbd>J</kbd> and <kbd>K</kbd> walk the list, a status button moves it on and opens the next one.</p>
        <ul class="ticks">
          <li><strong>Stack traces that read</strong> — your code stands out, vendor frames fold away</li>
          <li><strong>The request</strong> — method, URL, browser, payload, headers, session, the affected user</li>
          <li><strong>Seen ×N</strong> — first and last time, every occurrence one click away</li>
          <li><strong>Latest per error</strong> — one row per distinct error when the list is noisy</li>
        </ul>
        <a class="more" href="/docs/exceptions/">Triage, step by step <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('exception', 'An exception of Storefront: the error, the line that threw, how often it was seen, the triage card and the stack trace', ['bare' => true]) ?>
        <div class="media-note" style="left:-30px;bottom:-70px" aria-hidden="true">J, K, U — and Fixed<?= scribble(1) ?></div>
      </div>
    </div>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap">
    <div class="feature flip">
      <div class="feature-text reveal">
        <span class="eyebrow">02 — Uptime</span>
        <h2>Know it is down before your users tell you</h2>
        <p>Each project is requested once a minute — its own URL or a health check like Laravel’s <code>/up</code>. A failure is confirmed by a second request; then an <code>#OUT</code> issue opens and the team gets an email. The first good answer closes it, with how long it lasted.</p>
        <ul class="ticks">
          <li>Thirty days of daily bars and three hours of response times</li>
          <li>Checks run side by side: a slow site never holds up the others</li>
          <li>Recovery emails with the duration of the outage</li>
        </ul>
        <a class="more" href="/docs/uptime/">How the checks work <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('project-uptime', 'The uptime card of Storefront: thirty daily bars and the response time of the last three hours', ['bare' => true]) ?>
      </div>
    </div>
  </div>
</section>

<section class="section" id="screens">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">03 — The panel</span>
      <h2>Minimal, fast, and it knows the way around</h2>
      <p>A new interface on <a href="https://ui.shadcn.com/">shadcn/ui</a>: light and dark, on a phone too, with the projects and their health always in the sidebar and <kbd>⌘K</kbd> to jump anywhere.</p>
    </div>
    <?php $tour = [
        ['dashboard', 'Dashboard', 'What is offline, what nobody has looked at, what came in today — and the projects that need you first.'],
        ['projects', 'Projects', 'Health, open exceptions and fourteen days of activity per project; filter with /, narrow by group.'],
        ['exceptions', 'Exceptions', 'Status tabs with counts, filters that apply as you change them, Seen ×N and bulk actions.'],
        ['palette', '⌘K', 'Jump to a project or a page, or type an issue code and land on it.'],
        ['installation', 'Installation', 'The exact credentials and snippets for each project, and a light that turns green on the first exception.'],
        ['dashboard-dark', 'Dark', 'Light, dark, or the system’s: remembered in each browser.'],
    ]; ?>
    <div class="tour-tabs" role="tablist" aria-label="The panel" data-tabs>
      <?php foreach ($tour as $i => [$n, $label]): ?><button type="button" role="tab" id="tab-<?= $n ?>" aria-controls="panel-<?= $n ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" tabindex="<?= $i === 0 ? '0' : '-1' ?>"><?= e($label) ?></button><?php endforeach ?>
    </div>
    <?php foreach ($tour as $i => [$n, $label, $text]): ?>
      <div class="tour-panel" role="tabpanel" id="panel-<?= $n ?>" aria-labelledby="tab-<?= $n ?>"<?= $i === 0 ? '' : ' hidden' ?>>
        <?= shot($n, 'The '.$label.' screen of Boogle', ['bare' => true, 'sizes' => '(max-width: 1200px) 100vw, 1150px']) ?>
        <p><?= e($text) ?></p>
      </div>
    <?php endforeach ?>
  </div>
</section>

<section class="section section-alt">
  <div class="wrap">
    <div class="feature">
      <div class="feature-text reveal">
        <span class="eyebrow">04 — Hand it on</span>
        <h2>Markdown for the issue, a prompt for the agent</h2>
        <p>One click copies an exception — class, message, location, stack trace, request, runtime — as Markdown for your tracker, or as a prompt that asks your AI agent for the root cause, a fix and how to prevent it. Or share a read-only link with someone without an account: it never shows the affected user.</p>
        <p>Or skip the copy: every project has an <strong>MCP server</strong>. Claude Code, Cursor or VS Code read the issue, open the files of the stack trace in your repository, fix it there and mark it Fixed with a note — with a token that opens that project only, and without the affected user ever leaving your server.</p>
        <a class="more" href="/docs/mcp/">The MCP server <?= icon('arrow') ?></a>
        <a class="more" href="/docs/sharing/">Share links and exports <?= icon('arrow') ?></a>
      </div>
      <div class="feature-media reveal">
        <?= shot('public', 'A shared exception: read-only, with Copy Markdown and Copy AI prompt', ['bare' => true]) ?>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">And also</span>
      <h2>What a team needs around it</h2>
    </div>
    <div class="connectors">
      <?php foreach ([
          ['/docs/projects/', 'layers', 'Groups', 'Share projects with a team and an issue prefix'],
          ['/docs/security/', 'users', 'Users and owners', 'Admins see all; owners manage their projects'],
          ['/docs/security/', 'shield', 'Two-factor', 'Authenticator codes and recovery codes'],
          ['/docs/notifications/', 'mail', 'Digests', 'One email per error and window'],
          ['/docs/api/', 'code', 'Admin API', 'Projects, groups, exceptions, statuses'],
          ['/docs/updates/', 'refresh', 'Self-updates', 'Nightly, with backup and rollback'],
          ['/docs/search/', 'keyboard', 'Keyboard', '⌘K, /, J, K, U'],
          ['/docs/configuration/', 'archive', 'Retention', '24 months of history, configurable'],
      ] as [$href, $i, $n, $t]): ?>
        <a class="connector reveal" href="<?= $href ?>"><?= icon($i) ?><span><b><?= e($n) ?></b><span><?= e($t) ?></span></span></a>
      <?php endforeach ?>
    </div>
  </div>
</section>

<?= mk_trust(['Security · GDPR · ownership', 'Stack traces carry personal data.<br>Keep them at home.', 'Exceptions hold requests, sessions and the users they hit. Hosted trackers keep all of it on their servers, under their terms. Boogle keeps it in your database, on your server, under your rules.'], [
    ['server', 'You own the data', 'Exceptions, requests, affected users and uptime history live in your database. No tracker, no processor in between, no per-event bill.', ['Self-hosted, MIT licence', 'Nothing sent to a third party', 'Your mailer for every email']],
    ['scale', 'GDPR by design', 'Less personal data, kept for less time, shown to fewer people — and every change on the record.', ['An audit log deleted when it is due', 'IP addresses can be shortened', 'Shared links never show the affected user', 'Request headers and session can be hidden']],
    ['shield', 'Secure by default', 'Every door closed until you open it, and every update reversible.', ['Passkeys, authenticator app or email codes', 'Single sign-on with any OpenID Connect provider', 'One token per project, rate-limited ingestion', 'Updates with a database backup and a rollback']],
], 'your-data') ?>

<?= mk_audiences(['Built for', 'One error tracker,<br>four ways to use it', 'From a single app to a hosting platform: Boogle has no seats, no event quota and no plan to outgrow.'], [
    ['code', 'Developers', 'See the error before your users tell you, and hand it on in one click.', ['Issue codes, counted repeats', 'J / K / U and ⌘K triage', 'Markdown for the issue, a prompt for your AI agent']],
    ['building', 'Agencies', 'Every client app in one Boogle, grouped by client, with its own owners and its own email list.', ['Groups with their own issue prefix', 'Project owners for each client', 'Read-only links to show a client what broke']],
    ['cloud', 'Hosting providers', 'Offer error tracking and uptime to your customers, on your own infrastructure, without paying per event.', ['As many projects as you like', 'Admin API to create projects and tokens', 'Single sign-on with your customer accounts']],
    ['server', 'Sysadmins & IT', 'Know a site is down within a minute, and keep the service itself boring to run.', ['Uptime every minute, confirmed twice', '#OUT issues and emails, closed by themselves', 'Audit log, SSO, nightly self-updates']],
]) ?>

<?= mk_family(['Works with', 'Part of a family of tools<br>you host yourself', 'Boogle has a connector in the panels you already use to run Laravel.'], [
    ['Cipi', 'https://cipi.sh/docs/gui-connectors#boogle', 'The Cipi panel connects to your Boogle: projects with the .env of the client, uptime on or off, exceptions to read, fix and close — beside the server that runs the app.', 'The Cipi connector'],
    ['Studio', 'https://studio.web.ap.it/docs/boogle-hackly-johnny/#infra-boogle', 'Attach a Boogle project to a Studio project: its exceptions become a card of the project, with only the actions each role is given.', 'The Studio connector'],
    ['Larapilot', 'https://larapilot.web.ap.it/docs/security/', 'Larapilot reads the production errors of Boogle before a release, and decides them with you at the ship gate.', 'Larapilot and Boogle'],
]) ?>

<section class="section section-alt" id="quickstart">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Quickstart</span>
      <h2>Five steps, a few minutes</h2>
      <p>Clone it, set it up, try the demo if you like, run it — then connect your first app.</p>
    </div>
    <?= install_player() ?>
    <p style="text-align:center;margin-top:44px"><a class="btn btn-primary" href="/docs/quickstart/">Read the full guide <?= icon('arrow') ?></a></p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal"><span class="eyebrow">Questions</span><h2>Asked before installing</h2></div>
    <div class="faq">
      <?php foreach ($faq as [$q, $a]): ?><details><summary><?= e($q) ?></summary><p><?= $a ?></p></details><?php endforeach ?>
    </div>
  </div>
</section>

<section class="cta-band">
  <svg class="sketch-ring" viewBox="0 0 100 100" aria-hidden="true"><path d="M50 4C76 3 97 22 96 50S74 97 48 96 3 76 4 49 26 5 52 6" fill="none" stroke="currentColor" stroke-width=".9" stroke-linecap="round"/></svg>
  <?= logo() ?>
  <h2>Your errors, on your server.</h2>
  <p>Open source, MIT. One Laravel app next to the ones it watches.</p>
  <div style="margin-top:32px"><?= install(INSTALL, 'install-cta') ?></div>
  <div class="hero-cta"><a class="btn btn-primary" href="/docs/quickstart/">Get started <?= icon('arrow') ?></a><a class="btn btn-ghost" href="<?= REPO ?>"><?= icon('github') ?> Star on GitHub</a></div>
</section>
<?php },
];
