/* What is Boogle? The main explainer (home page). */
boot({
  scenes: [
    { d: 5.4, draw(t) {
      brandMark(640, 240, 2.3, { p: P(t, .2, 1.1, E.lin) });
      heading('Meet Boogle.', 640, 430, t, 1.0, { size: 92 });
      text('errors and uptime of your Laravel apps, on your own server', 640, 500, { font: F.hand(42), align: 'center', c: C.ink2, p: P(t, 1.9, 3.0, E.lin) });
      sparkle(480, 190, 1, { p: P(t, 1.4, 1.8) }); sparkle(810, 300, .8, { p: P(t, 1.6, 2.0) }); sparkle(850, 160, .6, { p: P(t, 1.8, 2.2) });
    } },
    { d: 7.6, draw(t) {
      person(260, 260, 1.15, { p: P(t, .1, .7), laptop: true, hair: 'short', shirt: C.lime, mood: t > 4.6 ? 'worried' : 'happy', sweat: t > 5.2 });
      bubble(300, 90, 250, 80, { p: P(t, .6, 1.1), tail: [300, 214], text: 'Shipped it!', size: 36 });
      browser(560, 130, 380, 270, { p: P(t, 1.4, 2.0), url: 'shop.example.com' });
      if (t > 2.4) { const k = P(t, 2.4, 3.0); alpha(k, () => { text('500', 750, 270, { font: F.title(92, 800), align: 'center', c: C.red }); text('Server Error', 750, 320, { font: F.title(28, 700), align: 'center', c: C.ink2 }); }); }
      bug(640, 420, .9, { p: P(t, 2.2, 2.7) });
      person(1100, 260, .9, { p: P(t, 2.9, 3.5), hair: 'long', shirt: C.amber, hairC: C.skin3, mood: t > 3.6 ? 'worried' : 'happy' });
      bubble(1000, 90, 230, 76, { p: P(t, 3.7, 4.2), tail: [1080, 196], text: 'It’s broken?!', size: 32 });
      text('?', 260, 140, { font: F.hand(80), align: 'center', p: P(t, 5.0, 5.4), mode: 'fade' });
      caption('Production breaks. Your users notice first.', t, 1.0, 7.6, { hl: 'notice first.' });
    } },
    { d: 8.4, draw(t) {
      browser(60, 150, 330, 230, { p: P(t, .1, .6), url: 'shop.example.com' });
      bug(225, 290, .7, { p: P(t, .4, .8) });
      chip(225, 430, 'andreapollastri/boogle-client', { p: P(t, .7, 1.1), align: 'center', font: F.mono(17, 700), fill: C.card });
      arrow(410, 260, 600, 260, { p: P(t, 1.3, 1.9), bend: -.12 });
      envelope(505, 220, .55, { p: P(t, 1.4, 1.8), seal: true });
      server(620, 140, 200, 230, { p: P(t, 1.6, 2.2), mood: 'happy' });
      brandMark(720, 120, .55, { p: P(t, 2.0, 2.4) });
      const n = Math.min(14, 1 + Math.floor(Math.max(0, t - 3.2) * 4));
      card(870, 150, 360, 150, { p: P(t, 2.6, 3.1), title: '#SHOP54', sub: 'ErrorException · POST /checkout', lines: 2, badge: ['×' + n, C.redSoft] });
      card(870, 330, 360, 110, { p: P(t, 3.0, 3.5), title: '#SHOP52', sub: 'ConnectionException', lines: 1, badge: ['×9', C.amberSoft] });
      text('one issue code per error,', 1050, 500, { font: F.hand(34), align: 'center', p: P(t, 4.2, 4.9, E.lin) });
      text('repeats counted, not duplicated', 1050, 540, { font: F.hand(34), align: 'center', p: P(t, 4.7, 5.4, E.lin) });
      caption('Every exception reaches your Boogle, with an issue code.', t, 1.0, 8.4, { hl: 'issue code.', size: 32 });
    } },
    { d: 8.2, draw(t) {
      const st = [['Open', C.redSoft], ['Read', C.amberSoft], ['Fixed', C.limeSoft], ['Done', C.paper2]];
      st.forEach(([l, f], i) => {
        const x = 200 + i * 290;
        chip(x, 190, l, { p: P(t, .3 + i * .5, .8 + i * .5), align: 'center', size: 34, fill: f });
        if (i) arrow(x - 220, 190, x - 85, 190, { p: P(t, .2 + i * .5, .6 + i * .5), bend: -.25 });
      });
      doc(200, 290, 260, 190, { p: P(t, 2.4, 2.9), title: 'a note: fixed in #812', lines: 4 });
      const keys = ['J', 'K', 'U'];
      keys.forEach((k, i) => {
        const x = 640 + i * 110, y = 360, down = t > 3.6 + i * .7 && t < 3.9 + i * .7;
        shape(SH.rect(x - 40, y - 40 + (down ? 4 : 0), 80, 80, 12, 4), { p: P(t, 3.0 + i * .2, 3.4 + i * .2), fill: down ? C.lime : C.card, w: 3, dx: down ? 2 : 6, dy: down ? 2 : 6 });
        text(k, x, y + 14 + (down ? 4 : 0), { font: F.mono(38, 700), align: 'center', p: P(t, 3.2 + i * .2, 3.4 + i * .2) });
      });
      text('next · previous · back to the list', 750, 460, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 4.0, 4.8, E.lin) });
      chip(1080, 360, '⌘K', { p: P(t, 5.2, 5.6), align: 'center', size: 34, font: F.mono(34, 700), fill: C.limeSoft });
      text('any project, page or #CODE', 1080, 430, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 5.5, 6.2, E.lin) });
      caption('Triage from the keyboard, then straight to the next one.', t, 1.0, 8.2, { hl: 'keyboard', size: 32 });
    } },
    { d: 8.6, draw(t) {
      server(120, 170, 200, 230, { p: P(t, .1, .6), mood: t > 3.2 && t < 5.6 ? 'dead' : 'happy', leds: !(t > 3.2 && t < 5.6) });
      clock(470, 170, 50, { p: P(t, .4, .9), angle: t * 3 });
      text('every minute', 470, 260, { font: F.hand(32), align: 'center', p: P(t, .8, 1.4, E.lin) });
      for (let i = 0; i < 5; i++) { const k = ((t * .9 + i / 5) % 1); if (t > 1) stroke([[340 + k * 80, 300], [350 + k * 80, 300]], { w: 4, c: C.limeInk, alpha: 1 - k }); }
      const vals = Array.from({ length: 30 }, (_, i) => i === 22 ? .35 : .85 + .1 * Math.abs(ihash(i, 3, 3)));
      bars(620, 140, 560, 160, vals, { p: P(t, 1.0, 2.6), gap: 5, colors: vals.map((v, i) => i === 22 ? C.red : C.lime) });
      text('30 days of uptime', 900, 345, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 2.2, 2.8, E.lin) });
      bell(380, 430, .9, { p: P(t, 3.2, 3.6), ring: t > 3.6 && t < 5.2 });
      card(620, 400, 280, 100, { p: P(t, 3.6, 4.1), title: '#OUT3 · offline', sub: 'opened 09:41', fill: C.redSoft });
      envelope(990, 450, .7, { p: P(t, 4.2, 4.6) });
      text('team emailed', 990, 525, { font: F.hand(28), align: 'center', c: C.ink2, p: P(t, 4.5, 5.0, E.lin) });
      stamp(800, 478, 'CLOSED · 4 MIN', { p: P(t, 5.8, 6.3), size: 20 });
      caption('A check every minute. Down? An #OUT issue and an email.', t, 1.0, 8.6, { hl: '#OUT', size: 31 });
    } },
    { d: 8.2, draw(t) {
      doc(110, 130, 280, 300, { p: P(t, .1, .6), title: '#SHOP54.md', lines: 9 });
      arrow(410, 230, 560, 230, { p: P(t, .8, 1.3), bend: -.2 });
      text('an issue', 485, 190, { font: F.hand(30), align: 'center', p: P(t, 1.0, 1.5, E.lin) });
      arrow(410, 360, 560, 400, { p: P(t, 1.5, 2.0), bend: .2 });
      text('a prompt', 470, 430, { font: F.hand(30), align: 'center', p: P(t, 1.7, 2.2, E.lin) });
      chip(640, 230, 'GitHub issue', { p: P(t, 1.2, 1.6), size: 24, fill: C.card });
      robot(700, 360, .85, { p: P(t, 2.0, 2.5), wave: true });
      const items = [['passkeys & 2FA', 1000, 170], ['single sign-on', 1000, 250], ['roles & groups', 1000, 330], ['audit log', 1000, 410], ['REST API', 1000, 490]];
      items.forEach(([l, x, y], i) => { check(x - 30, y - 8, .6, { p: P(t, 3.2 + i * .35, 3.5 + i * .35) }); text(l, x, y, { font: F.hand(36), p: P(t, 3.3 + i * .35, 3.9 + i * .35, E.lin) }); });
      caption('Markdown for the issue, a prompt for your AI agent.', t, 1.0, 8.2, { hl: 'AI agent.', size: 32 });
    } },
    { d: 6.2, draw(t) { endCard(t, 'Your errors, on your server.', 'free and open source · self-hosted · for Laravel', { size: 56, ul: 'on your server.' }); } },
  ],
});
