# Boogle

Boogle is a self-hosted error tracker and uptime monitor for Laravel applications. Your apps report their exceptions to it; it gives each error an issue code, counts the repeats, emails the team once per error and window, checks every minute that each site is up, and makes triage a keyboard away.

**Docs: [boogle.web.ap.it](https://boogle.web.ap.it)** · Current release: [`VERSION`](VERSION) · [Releases](https://github.com/andreapollastri/boogle/releases) · [Changelog](CHANGELOG.md)

![Boogle dashboard](docs/img/shots/dashboard-1080.webp)

> The screenshots come from a real Boogle instance seeded with the bundled [demo data](#try-it-with-demo-data).

## Features

- **Exception ingestion** through `POST /api/log` from [`andreapollastri/boogle-client`](https://boogle.web.ap.it/docs/client/) (Laravel 9 to 13), queued, rate limited per project.
- **Issue codes** such as `#SHOP42` (group prefix) or `#OUT3` (outages), searchable from anywhere; repeats of the same error are counted, not duplicated.
- **Fast triage**: Open → Read → Fixed → Done with an optional note, then straight to the next exception of the list you came from; `J` / `K` / `U` and bulk actions for the rest.
- **Readable context**: application frames first and vendor frames folded, the request, the client, the affected user, the runtime; copy as Markdown for an issue or as a prompt for an AI agent.
- **Uptime** every minute per project, confirmed by a second request before an outage opens, with 30 days of history and response times.
- **Notifications** by email: one per error and window (snooze), outages and recoveries — to the project's members and its group's.
- **Teams**: projects, groups, administrators and members, project owners, API tokens.
- **Sign-in**: an authenticator app, passkeys or codes by email as the second factor; **single sign-on** with Checkin, Entra ID, Google, Okta, Keycloak or any OpenID Connect provider, roles included; an **audit log** kept the way the GDPR asks.
- **Admin API** (Sanctum) for projects, groups and exception statuses, documented with OpenAPI at `/api/docs`.
- **MCP server** for AI clients (Claude Code, Cursor, VS Code): one endpoint per project, to read its exceptions and uptime, fix an issue in the repository of the application and report back — with a token limited to that project, and without the affected user leaving your server.
- **Self-updates**: stable or beta channel, nightly or on demand, with a database backup and a rollback.
- A minimal panel built on [shadcn/ui](https://ui.shadcn.com/), light and dark, with a `⌘K` palette — on a phone too.

| Projects | Exception |
|---|---|
| [![Projects](docs/img/shots/projects-1080.webp)](docs/img/shots/projects.webp) | [![Exception](docs/img/shots/exception-1080.webp)](docs/img/shots/exception.webp) |
| Health, open exceptions and a 14-day sparkline per project. | Triage, stack trace, request and affected user on one page. |

| Exceptions | Uptime |
|---|---|
| [![Exceptions](docs/img/shots/exceptions-1080.webp)](docs/img/shots/exceptions.webp) | [![Uptime](docs/img/shots/project-uptime-1080.webp)](docs/img/shots/project-uptime.webp) |
| Status tabs, search, filters, *Seen ×N*, bulk actions. | 30 days of daily bars and recent response times. |

| ⌘K palette | Dark mode |
|---|---|
| [![Command palette](docs/img/shots/palette-1080.webp)](docs/img/shots/palette.webp) | [![Dark mode](docs/img/shots/exception-dark-1080.webp)](docs/img/shots/exception-dark.webp) |
| Any project, page or issue code, from anywhere. | Follows the system, or your choice in Profile. |

## Sign-in, single sign-on and audit log

- **Second factor** after the password, whichever each person sets up in **Profile → Security**: an **authenticator app** (QR code, recovery codes), a **passkey or security key** of the same account — which also signs in without the password — or a **code by email**.
- **Single sign-on** (**Administration → Single sign-on**) with any OpenID Connect provider — presets for **Checkin**, Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID and Zitadel —, Authorization Code with PKCE and verified ID tokens; accounts created at the first sign-in or not, allowed email domains, the provider's second factor or Boogle's own too, sign-out at the provider, *single sign-on only* (administrators keep the password as the way back in), and a provider in `.env` (`SSO_OIDC_*`).
- **Audit log** (**Administration → Audit log**): sign-ins, failed attempts, lockouts, second factors, single sign-on, and the changes to projects, groups, users, the triage of exceptions, API tokens and updates, with who, from where and when; filters and CSV export. Kept the way the GDPR asks: `AUDIT_RETENTION_DAYS` (365) then deleted every night, `AUDIT_MASK_IP` for shortened addresses, no secrets, and a pseudonym for deleted accounts.

**Roles from the provider**: name the claim that carries groups or roles (`roles` with [Checkin](https://checkin.web.ap.it/), `groups` with Entra ID, Okta, Keycloak; nested with dots, like `realm_access.roles`) and map its values onto the roles of Boogle (Administrator, Member): the first rule that matches wins; without a match a new account gets the default role; *Follow the provider at every sign-in* applies the rules again at each sign-in, never demoting the last administrator. With Checkin, give each person their roles in the application there (*Applications → Boogle → Roles*) and map them here: `admin` → Administrator, `member` → Member. In `.env`: `SSO_OIDC_ROLE_CLAIM=roles`, `SSO_OIDC_ROLE_MAP="admin=admin,member=member"`, `SSO_OIDC_SYNC_ROLES=true`.

| Single sign-on | Audit log | Second factor |
|---|---|---|
| [![Single sign-on](docs/img/shots/sso-provider-1080.webp)](docs/img/shots/sso-provider.webp) | [![Audit log](docs/img/shots/audit-1080.webp)](docs/img/shots/audit.webp) | [![Second factor](docs/img/shots/two-factor-challenge-1080.webp)](docs/img/shots/two-factor-challenge.webp) |
| A Checkin provider: the roles claim and its rules. | Who signed in, who tried, who changed what. | A passkey of the account, or a code by email. |

Details: [Single sign-on](https://boogle.web.ap.it/docs/single-sign-on/) · [Audit log](https://boogle.web.ap.it/docs/audit-log/).

## Requirements

- PHP 8.4 to 8.6, Composer
- Node.js 20.19+ or 22.12+ and npm, to build the panel (releases carry it built in `public/build`)
- A database supported by Laravel: MySQL/MariaDB, PostgreSQL or SQLite
- A cron entry for the scheduler and a queue worker
- For [self-updates](https://boogle.web.ap.it/docs/updates/): `git` and the database client tools for the user that runs the scheduler

## Install

```bash
git clone https://github.com/andreapollastri/boogle.git && cd boogle && composer run setup
```

`composer run setup` installs the dependencies, creates `.env` from `.env.example`, generates the key, migrates, and builds the panel. Then set `APP_URL`, `DB_*`, `MAIL_*` and `QUEUE_CONNECTION` in `.env`, and sign in as `admin@users.test` / `password` — change it from **Profile** right away.

For a quick local try without MySQL: `DB_CONNECTION=sqlite` in `.env` (comment out the other `DB_*` lines) and `touch database/database.sqlite`.

The full walkthrough is in the [Quickstart](https://boogle.web.ap.it/docs/quickstart/); production (cron, Supervisor or systemd, Cipi) in [Production](https://boogle.web.ap.it/docs/production/).

## Try it with demo data

To explore a lived-in instance first, seed the demo (this **wipes the database**):

```bash
php artisan migrate:fresh --seed --seeder=DemoSeeder
```

Six projects in three groups, five users, about eighty exceptions with history and notes, past and ongoing outages, and 30 days of uptime checks. Everything in it is fictional (`example.com`): don't run the scheduler against it, or the uptime checks will flag every project as offline.

## Connect an app

In the Laravel app to watch (the project's **Installation** tab shows the exact values):

```bash
composer require andreapollastri/boogle-client
php artisan boogle:install
```

```env
BOOGLE_KEY=<the project's API token>
BOOGLE_PROJECT_KEY=<the project key>
BOOGLE_SERVER=https://boogle.example.com/api/log
```

Laravel 11 and later, in `bootstrap/app.php`:

```php
->withExceptions(function (Exceptions $exceptions): void {
    \Boogle\Facade::registerExceptionHandler($exceptions);
})
```

Laravel 9 and 10, in `register()` of `app/Exceptions/Handler.php`:

```php
$this->reportable(function (Throwable $e) {
    \Boogle\Facade::handle($e);
});
```

Then `php artisan boogle:test`. The client reports only from the environments in its `environments` config (`production` by default). More in [Client apps](https://boogle.web.ap.it/docs/client/).

## Run it

Locally, everything in one command — server, queue, scheduler, logs and Vite:

```bash
composer run dev
```

In production, the scheduler every minute and a queue worker:

```cron
* * * * * cd /var/www/boogle && php artisan schedule:run >> /dev/null 2>&1
```

| Command | When |
|---|---|
| `projects:check-uptime` | every minute |
| `exceptions:send-digests` | every minute |
| `exceptions:prune-old` | daily at 04:00 |
| `app:update pending` | every minute (an update an administrator asked for) |
| `app:update apply --auto` | daily at `APP_UPDATE_TIME` (the nightly update) |

## Configuration

Beyond Laravel's own settings, all optional:

| Variable | Default | |
|---|---|---|
| `BOOGLE_INGEST_PER_MINUTE` | `600` | Reports a minute per project; past it, `429` |
| `BOOGLE_UPTIME_TIMEOUT` | `10` | Seconds before an uptime check gives up |
| `BOOGLE_UPTIME_CONCURRENCY` | `10` | Projects checked at the same time |
| `BOOGLE_UPTIME_USER_AGENT` | `Boogle uptime monitor (+https://boogle.web.ap.it)` | |
| `BOOGLE_RETENTION_EXCEPTIONS_MONTHS` | `24` | Exceptions are pruned after this |
| `BOOGLE_RETENTION_OUTAGES_DAYS` | `30` | Outages (`#OUT`) |
| `BOOGLE_RETENTION_UPTIME_DAYS` | `45` | Uptime checks |
| `BOOGLE_UI_SHOW_HTTP_HEADERS` | `true` | Show request headers (page, exports, share links) |
| `BOOGLE_UI_SHOW_HTTP_SESSION` | `true` | Show the session |
| `BOOGLE_MCP_ENABLED` | `true` | The MCP server for AI clients (`/mcp`) |
| `BOOGLE_MCP_REQUEST` | `full` | How much of a failed request an AI client is sent: `full`, `shape` (field names, no values) or `none` |
| `BOOGLE_MCP_SHOW_USER` | `false` | Send the affected user and the IP address to AI clients |
| `BOOGLE_MCP_PER_MINUTE` | `120` | MCP requests a minute per person |
| `APP_UPDATE_*` | | See [Updates](https://boogle.web.ap.it/docs/updates/) |

Every setting is in [Configuration](https://boogle.web.ap.it/docs/configuration/).

## Updates

Administrators find **Updates** in the sidebar: the installed release, the newest one, the channel (stable or beta) and the nightly update. Each update backs up the database, installs the build — in place for a git checkout, as a new release for a Cipi or Deployer layout — runs Composer, migrates, restarts the workers, checks that Boogle boots, and puts everything back if a step fails. From the command line: `php artisan app:update status|check|apply|channel|auto`. Details in [Updates](https://boogle.web.ap.it/docs/updates/); from 1.x, read [Upgrading to 2.0](https://boogle.web.ap.it/docs/upgrading/).

## Admin API

`/api/admin`, with a Sanctum token of an administrator (**Profile → API tokens**): projects and groups (CRUD), exceptions across projects or per project, and status changes with a note. The reference is `public/openapi.json`, rendered at `/api/docs`. More in [Admin API](https://boogle.web.ap.it/docs/api/).

## MCP server

Boogle speaks the [Model Context Protocol](https://modelcontextprotocol.io/): an AI client reads what broke, fixes it in your repository, and writes into the history what it did.

| Endpoint | Reaches |
|---|---|
| `/mcp/projects/{id}` | One project — the one to add in the repository of the application it watches |
| `/mcp` | Every project you can open |

Open the **MCP** tab of a project, create a token for it (it opens that project's MCP server and nothing else) and copy the snippet for your client. For Claude Code, from the root of the application:

```bash
claude mcp add --transport http boogle https://boogle.example.com/mcp/projects/$PROJECT \
  --header "Authorization: Bearer $BOOGLE_TOKEN"
```

Then ask in plain words: *what broke in the last 24 hours?*, *fix #SHOP54*, *triage the unresolved issues*, *was this error fixed before?*

| Tool | |
|---|---|
| `list-projects` | The projects the token reaches, with their health |
| `project-overview` | Health, uptime, exceptions by status, the trend, the most frequent errors |
| `uptime-report` | Uptime day by day and the outages on record |
| `list-issues` | Exceptions and outages, unresolved and grouped by error by default |
| `get-issue` | One exception: trace, request, occurrences, history, earlier fixes |
| `issue-history` | What was fixed and how, and whether an error came back |
| `prepare-fix` | The brief to fix an exception in the repository (marks Open as Read) |
| `update-issue-status` | Open, Read, Fixed or Done, with a note — recorded as *MCP*, under the token owner's name |

A token never reaches a project its owner cannot open. What an AI client receives is less than the panel shows: never the affected user or the IP address (unless `BOOGLE_MCP_SHOW_USER`), never cookies or credentials in headers, and with `BOOGLE_MCP_REQUEST=shape` the names of the request's fields without their values. More in [MCP server](https://boogle.web.ap.it/docs/mcp/).

## Development

```bash
composer test      # PHPUnit, on an in-memory SQLite database
composer lint      # Pint
npm run types      # TypeScript
npm run build      # the panel, into public/build (committed, so servers need no Node)
```

## Tech stack

- Laravel 13, PHP 8.6, Sanctum
- Inertia 3 + React 19 + TypeScript, [shadcn/ui](https://ui.shadcn.com/) (Radix), Tailwind CSS 4, Vite 8, Recharts
- Ziggy for routes in the browser; Geist fonts, self-hosted

The docs site in `docs/` is built from `tools/docs-site` — see its [README](tools/docs-site/README.md).

## License

MIT (see `composer.json`).
