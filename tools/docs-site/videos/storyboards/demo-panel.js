/* Product demo: the real panel, from an exception to the fix, and an outage that closes itself */
bootDemo({
  "kicker": "Demo · Web panel",
  "title": "From an exception to the fix",
  "sub": "The real panel, on the demo data: about a minute.",
  "cta": "boogle.web.ap.it/docs/quickstart",
  "points": ["Issue codes, repeats counted, one email per error", "Triage from the keyboard, or hand it to your AI agent", "Uptime every minute, outages that close themselves"],
  "chapters": [
    { "clip": "triage", "label": "Something broke", "sub": "What needs attention, and where", "short": "Triage", "pick": [0, 2, 3, 5, 6],
      "caps": ["The dashboard opens on what matters: offline apps, unread errors, today’s count.", "Storefront: the Open tab is what nobody has looked at yet.", "×14 — the same error, counted, not fourteen alerts.", "The class, the message and the line that threw.", "Your code first; vendor frames fold away."] },
    { "clip": "resolve", "label": "Fix it, move on", "sub": "A note, then the next one", "short": "Resolve", "pick": [0, 1, 2, 4],
      "caps": ["Fixed, with a note on what changed. It stays in the history.", "One click, and the next exception opens. J, K and U from the keyboard.", "Copy it as Markdown for an issue, or as a prompt for your AI agent.", "A read-only link for someone without an account — never the affected user."] },
    { "clip": "palette", "label": "Find anything", "sub": "⌘K, issue codes, every project", "short": "⌘K", "pick": [0, 1],
      "caps": ["⌘K from anywhere.", "A project, a page, or an issue code like #SHOP54 — and Enter."] },
    { "clip": "uptime", "label": "Down? You’ll know", "sub": "One check a minute", "short": "Uptime", "pick": [1, 3, 4],
      "caps": ["A request every minute: thirty days of bars, three hours of response times.", "An app stops answering: an #OUT issue opens and the team gets an email.", "The outage has its own page: when it went down and for how long. The first good answer closes it."] }
  ]
});
