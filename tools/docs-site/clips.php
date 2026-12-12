<?php

/**
 * The clips of the site: short scenes played over the real screenshots of docs/img/shots/ (assets/site.js).
 *
 * A shot: img (the screenshot), cam [scale, focus x, focus y] (the camera: 1 shows the whole width, the focus is
 * a fraction of the picture that the stage centres on), cur [x, y] (where the cursor goes, fractions of the
 * picture, or null), click (the cursor clicks), cap (the caption), ms (how long it lasts).
 *
 * The positions come from boxes.json, which shots.mjs writes when it takes the screenshots: when a screen moves,
 * take the shots again and check the clips that use it.
 */

return [
    'triage' => [
        'title' => 'See what broke',
        'sub' => 'From the dashboard to the line that threw',
        'shots' => [
            ['img' => 'dashboard', 'cam' => [1, .5, 0], 'cur' => [.6, .3], 'cap' => 'The dashboard: what is offline, what nobody has looked at, what came in today.', 'ms' => 2800],
            ['img' => 'dashboard', 'cam' => [1.7, .84, .5], 'cur' => [.84, .376], 'cap' => 'Needs attention: the projects offline or with unresolved exceptions, the worst first.', 'ms' => 2800],
            ['img' => 'exceptions', 'cam' => [1, .5, 0], 'cur' => [.29, .275], 'click' => true, 'cap' => 'Storefront’s exceptions, by status: Open is what nobody has looked at yet.', 'ms' => 2600],
            ['img' => 'exceptions', 'cam' => [1.7, .7, .45], 'cur' => [.871, .436], 'cap' => '×14: the same error, seen fourteen times. A click lists every occurrence.', 'ms' => 2800],
            ['img' => 'exceptions', 'cam' => [1.4, .5, .45], 'cur' => [.33, .435], 'click' => true, 'cap' => 'Open the newest one.', 'ms' => 2000],
            ['img' => 'exception', 'cam' => [1, .5, 0], 'cur' => [.45, .4], 'cap' => 'The class, the message, the line that threw, how often and since when.', 'ms' => 3000],
            ['img' => 'exception', 'cam' => [1.6, .38, .8], 'cur' => [.4, .79], 'cap' => 'The stack trace: your code stands out, vendor frames fold away.', 'ms' => 2800],
            ['img' => 'exception-request', 'cam' => [1.3, .4, .5], 'cur' => [.35, .4], 'cap' => 'The request, the browser and the payload, as the client sent them.', 'ms' => 2800],
        ],
    ],
    'resolve' => [
        'title' => 'Fix it, move on',
        'sub' => 'Triage with a note, then the next one',
        'shots' => [
            ['img' => 'exception-note', 'cam' => [1.8, .84, .48], 'cur' => [.853, .588], 'cap' => 'Fixed, with a note on what changed: it stays in the history of the exception.', 'ms' => 3000],
            ['img' => 'exception-note', 'cam' => [1.8, .84, .46], 'cur' => [.799, .484], 'click' => true, 'cap' => 'One click, and the next exception of the list opens. J and K move through it, U goes back.', 'ms' => 3000],
            ['img' => 'exception', 'cam' => [1.8, .8, .26], 'cur' => [.737, .267], 'click' => true, 'cap' => 'Copy it as Markdown for an issue, or as a ready prompt for your AI agent.', 'ms' => 2800],
            ['img' => 'exception', 'cam' => [1.8, .86, .26], 'cur' => [.939, .267], 'click' => true, 'cap' => 'Or share a read-only link with someone without an account.', 'ms' => 2400],
            ['img' => 'public', 'cam' => [1, .5, 0], 'cur' => null, 'cap' => 'What the link shows: the error and its context, never the affected user.', 'ms' => 2800],
        ],
    ],
    'bulk' => [
        'title' => 'Clean up in bulk',
        'sub' => 'Many at once, or one row per error',
        'shots' => [
            ['img' => 'exceptions-bulk', 'cam' => [1, .5, 0], 'cur' => [.217, .566], 'click' => true, 'cap' => 'Tick the rows: a bar appears with what you can do to all of them.', 'ms' => 2800],
            ['img' => 'exceptions-bulk', 'cam' => [1.8, .76, .4], 'cur' => [.846, .393], 'click' => true, 'cap' => 'Read, Fixed, Done, reopen or delete, with one entry in each history.', 'ms' => 2800],
            ['img' => 'exceptions-grouped', 'cam' => [1, .5, 0], 'cur' => [.93, .33], 'cap' => 'Latest per error: one row for each distinct error, the newest occurrence.', 'ms' => 3000],
        ],
    ],
    'palette' => [
        'title' => 'Jump anywhere',
        'sub' => '⌘K, issue codes, search everything',
        'shots' => [
            ['img' => 'dashboard', 'cam' => [1.8, .14, .12], 'cur' => [.088, .08], 'click' => true, 'cap' => '⌘K, or a click on Search: the command palette.', 'ms' => 2400],
            ['img' => 'palette', 'cam' => [1.5, .5, .24], 'cur' => [.5, .168], 'cap' => 'Type a project, a page or an issue code like #SHOP54, and press Enter.', 'ms' => 3000],
            ['img' => 'search', 'cam' => [1, .5, 0], 'cur' => [.45, .3], 'cap' => 'Or search every project at once: class, message, file, URL or host.', 'ms' => 2800],
        ],
    ],
    'uptime' => [
        'title' => 'Know when it is down',
        'sub' => 'One check a minute, outages as issues',
        'shots' => [
            ['img' => 'project-overview', 'cam' => [1, .5, 0], 'cur' => [.9, .126], 'cap' => 'A project at a glance: open exceptions, the last day, the uptime of the month.', 'ms' => 2800],
            ['img' => 'project-uptime', 'cam' => [1.4, .42, .64], 'cur' => [.242, .613], 'cap' => 'One request a minute: a bar for each of the last thirty days…', 'ms' => 2600],
            ['img' => 'project-uptime', 'cam' => [1.4, .42, .82], 'cur' => [.36, .85], 'cap' => '…and the response time of the last three hours.', 'ms' => 2600],
            ['img' => 'project-offline', 'cam' => [1, .5, 0], 'cur' => [.5, .5], 'cap' => 'When an app stops answering, an #OUT issue opens and the team gets an email.', 'ms' => 3000],
            ['img' => 'exception-outage', 'cam' => [1.4, .35, .55], 'cur' => [.3, .6], 'cap' => 'The first good answer closes it, with how long it lasted.', 'ms' => 2800],
        ],
    ],
    'install' => [
        'title' => 'Connect an app',
        'sub' => 'A package, three lines of .env',
        'shots' => [
            ['img' => 'installation', 'cam' => [1, .5, 0], 'cur' => [.85, .35], 'cap' => 'Every project has its own key and token, and the page tells you what to paste.', 'ms' => 2800],
            ['img' => 'installation', 'cam' => [1.5, .4, .45], 'cur' => [.45, .55], 'cap' => 'composer require, three lines of .env, one line in bootstrap/app.php.', 'ms' => 3000],
            ['img' => 'installation', 'cam' => [1.5, .4, .95], 'cur' => [.4, .9], 'cap' => 'php artisan boogle:test, and the page sees the first exception arrive.', 'ms' => 2800],
        ],
    ],
    'access' => [
        'title' => 'One account, every door',
        'sub' => 'Single sign-on with roles, second factors, an audit log',
        'shots' => [
            ['img' => 'login', 'cam' => [1.6, .25, .38], 'cur' => [.243, .366], 'click' => true, 'cap' => 'Continue with Checkin — or Entra ID, Google, Okta, Keycloak, any OpenID Connect provider.', 'ms' => 2800],
            ['img' => 'sso-provider', 'cam' => [1.5, .8, .4], 'cur' => [.7, .4], 'cap' => 'The roles claim of the provider chooses the role: admin → Administrator, member → Member.', 'ms' => 3200],
            ['img' => 'two-factor-challenge', 'cam' => [1.7, .25, .48], 'cur' => [.243, .518], 'click' => true, 'cap' => 'After the password: a passkey of the account, the authenticator app or a code by email.', 'ms' => 2800],
            ['img' => 'audit', 'cam' => [1.2, .5, .5], 'cur' => [.4, .6], 'cap' => 'The audit log: who signed in, who tried, who changed what — kept the way the GDPR asks.', 'ms' => 3000],
        ],
    ],
];
