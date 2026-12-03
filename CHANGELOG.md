# Changelog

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
