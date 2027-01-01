# Changelog

## 2.2.1

**Security**: the packages Boogle is built on, without the vulnerabilities published for them. Update as soon as you can.

### Security

- **Laravel 13.50**, Guzzle 8.9, `league/commonmark` 2.13, Carbon 3.17, `nette/utils` 4.1.7, `egulias/email-validator` 4.0.7 and the Symfony components on their latest patch.
- What reads passkeys: `spomky-labs/cbor-php` 3.5.2 and `spomky-labs/pki-framework` 1.7.
- `composer audit` finds nothing any more. Nothing changes in how Boogle works, and there is nothing to do but update.

### PHP 8.6

- Boogle runs on PHP 8.6, the one the documentation now suggests. 8.4 or newer still works, so an update never stops on the PHP you have. The tests run on 8.4 and 8.6.

## 2.2.0

**MCP server** for AI clients: Claude Code, Cursor and VS Code can now read what broke in a project, fix it in the repository that watches it, and write into the history what they did, without ever leaving your server.

### MCP server

- Two endpoints: `/mcp/projects/{id}` for one project, to add straight into the repository of the application it watches, and `/mcp` for every project a token can open.
- A token for a single project opens that project's server and nothing else; it never reaches a project its owner cannot open.
- Tools: `list-projects`, `project-overview`, `uptime-report`, `list-issues`, `get-issue`, `issue-history`, `prepare-fix` (the brief to fix an exception, marking it Open as Read), `update-issue-status` (recorded as *MCP*, under the token owner's name).
- What an AI client never sees: the affected user or the IP address, unless `BOOGLE_MCP_SHOW_USER`; cookies or credentials in a request's headers; or, with `BOOGLE_MCP_REQUEST=shape`, the values of a request's fields at all, only their names.
- New settings: `BOOGLE_MCP_ENABLED`, `BOOGLE_MCP_REQUEST`, `BOOGLE_MCP_SHOW_USER`, `BOOGLE_MCP_PER_MINUTE`.

## 2.1.0

Sign-in for teams: single sign-on, passkeys, codes by email and an audit log, behind the sign-in page every product of the family shares. Four new migrations, run by the updater; `andreapollastri/boogle-client` and the admin API stay compatible.

### Sign-in

- **Single sign-on** with any OpenID Connect provider — Checkin, Microsoft Entra ID, Google, Okta, Keycloak, Authentik, Pocket ID, Zitadel or one of your own — set up in the interface or in the environment (`SSO_OIDC_*`): Authorization Code with PKCE, ID tokens checked against the provider's keys, accounts linked by the provider's subject, allowed domains, roles from a claim of the provider, single sign-on only, and sign-out at the provider.
- **Passkeys and security keys**: sign in without a password, or use one as the second factor after the password.
- **Codes by email** as a second factor, beside the authenticator app and its recovery codes.
- **Confirm it is you** — with the password, a passkey or the provider — before sensitive changes.
- **The sign-in page of the family.** The sign-in, the second factor, the code by email, the password reset and the confirmation share one full-screen layout with the other products: the form on one side and, from 1024px, a dark panel in Boogle's violet with the motto *See what broke. Fix it.* It fits the window at any size — a 13" laptop included — and keeps still when the system asks for reduced motion.

### Audit log

- **Audit log** for administrators: sign-ins, failures, lockouts, second factors, single sign-on and the changes people make, with filters and CSV export.
- **GDPR**: entries are kept `AUDIT_RETENTION_DAYS` (365) and pruned every night, addresses can be shortened (`AUDIT_MASK_IP`), no secrets are written, and deleted accounts keep their history under a pseudonym.

### Fixed

- **PostgreSQL: opening a project answered 500** ([#4](https://github.com/andreapollastri/boogle/issues/4)). The uptime overview compared the boolean `success` with `1`, which PostgreSQL refuses; it reads the boolean now, on every database. CI runs the tests on PostgreSQL as well as SQLite.
- Docs: the curl example that changes the status of an exception lost `$PROJECT` and `$ID`.

## 2.0.0

A new panel and a sturdier server, on the same database: 2.0 adds no migration, and `andreapollastri/boogle-client` and the admin API stay compatible. See [Upgrading to 2.0](https://boogle.web.ap.it/docs/upgrading/).

### Panel

- Rewritten with Inertia 3, React 19 and TypeScript on [shadcn/ui](https://ui.shadcn.com/) components: same pages and addresses, a minimal look, light and dark (system, light or dark from Profile), and a layout that works on a phone.
- Dashboard with activity over 14 days, the projects that need attention, and the latest exceptions.
- Exception page: triage card with statuses, a note and "open the next one", stack trace with application frames first and the frame that threw highlighted, request, affected user, runtime, history; position in the list (`3 / 35`) with newer / older.
- `⌘K` palette for projects, pages and issue codes; `/` to search, `J` / `K` / `U` on an exception.
- Installation tab that waits for the first exception and says when it arrives.
- Uptime card: 30 days of daily bars, recent response times, the current outage.
- Profile in sections (account, security, notifications, API tokens, appearance); the two-factor QR code is drawn on the server.
- API reference at `/api/docs` rendered by the panel from `public/openapi.json`, instead of Swagger UI loaded from unpkg.com.
- Error pages (403, 404, 429, 500, 503) in the panel's style.
- Geist fonts are self-hosted; the built panel is committed in `public/build`, so servers need no Node.

### Security

- Two-factor recovery codes: eight, shown once, stored hashed, each usable once; new ones with the password.
- Turning two-factor off asks for the password; administrators can turn it off for a user who lost their device.
- Throttling: sign-in and two-factor codes (5 a minute per address and IP), password reset, password and two-factor changes, share links (60 a minute).
- The password reset form no longer says whether an address has an account.
- Ingestion is rate limited per project key (`BOOGLE_INGEST_PER_MINUTE`, 600) and compares the token in constant time; the admin API allows 120 requests a minute per token.
- Security headers on every page (`X-Frame-Options`, `nosniff`, referrer and permissions policies, `noindex`).
- Page data in the browser history is encrypted over HTTPS, so the back button shows nothing after signing out.
- Access is decided by policies: members manage the projects they created (settings, installation, token, delete); only administrators assign groups.
- Deleting a user deletes their API tokens.

### Uptime and notifications

- Checks run side by side (`BOOGLE_UPTIME_CONCURRENCY`) with a timeout (`BOOGLE_UPTIME_TIMEOUT`) and their own user agent; a failure is confirmed by a second request before an outage opens.
- Members of a project's group get its emails too, not only the project's own members.
- Digests look only at the errors seen in the last window, and the scheduled commands no longer overlap.

### Data

- Retention is configurable: exceptions (24 months), outages (30 days) and uptime checks (45 days) are pruned every night.
- Bulk actions accept up to 500 exceptions at a time, with an optional note.

### Under the hood

- Laravel 13.45, PHP 8.4, Inertia 3.8, Ziggy 2.7; Vite 8, Tailwind CSS 4, TypeScript.
- The unused sign-up controller and view are gone (users are created by administrators, as before).
- `composer run dev` also runs the scheduler; `composer lint` runs Pint.
- CI builds the panel, checks types and style, and runs the tests on PHP 8.4.
- New docs site at [boogle.web.ap.it](https://boogle.web.ap.it), built from `tools/docs-site`.
