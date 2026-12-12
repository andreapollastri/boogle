/* Boogle and personal data: what an exception carries, and where it should stay. */
const S = (n) => '/docs/img/shots/' + n + '.webp';
boot({
  scenes: [
    { d: 4.6, draw(t) {
      titleCard(t, 'Security · GDPR · ownership', 'What’s inside a stack trace?', { sub: 'more personal data than you think', ul: 'stack trace?', size: 66 });
    } },
    { d: 9.0, draw(t) {
      doc(80, 90, 560, 470, { p: P(t, .1, .5), title: 'ErrorException · POST /checkout', lines: 0 });
      const rows = [['user', 'Jane Cooper <jane.cooper@example.org>'], ['ip', '203.0.113.17'], ['payload', 'address=Via Roma 12, Milano'], ['header', 'Authorization: Bearer eyJhbGci…'], ['session', 'cart=…; remember_web=…']];
      rows.forEach(([k, v], i) => { const y = 180 + i * 72; text(k, 110, y, { font: F.mono(17, 700), c: C.muted, p: P(t, .6 + i * .35, .9 + i * .35, E.lin) }); text(v, 210, y, { font: F.mono(18), p: P(t, .7 + i * .35, 1.2 + i * .35, E.lin) }); if (t > 2.6 + i * .35) ring(210 + measure(v, F.mono(18)) / 2, y - 6, measure(v, F.mono(18)) / 2 + 18, 22, { p: P(t, 2.6 + i * .35, 3.2 + i * .35), w: 3.6 }); });
      text('a person, an address,', 960, 230, { font: F.hand(40), align: 'center', p: P(t, 4.4, 5.0, E.lin) });
      text('a token, a session', 960, 280, { font: F.hand(40), align: 'center', p: P(t, 4.8, 5.4, E.lin) });
      stamp(960, 400, 'PERSONAL DATA', { p: P(t, 5.6, 6.1), c: C.red, size: 26 });
      caption('Every exception carries personal data: users, addresses, tokens.', t, .9, 9.0, { hl: 'personal data', size: 30 });
    } },
    { d: 8.0, draw(t) {
      server(70, 190, 180, 210, { p: P(t, .1, .5), mood: 'happy' });
      text('your app', 160, 450, { font: F.hand(32), align: 'center', p: P(t, .3, .8, E.lin) });
      const fly = P(t, .8, 2.4, E.inOut);
      for (let i = 0; i < 3; i++) doc(lerp(280, 820, clamp(fly * 1.2 - i * .1)), 230 + i * 30 - Math.sin(fly * Math.PI) * 60, 70, 90, { p: P(t, .8 + i * .1, 1.0 + i * .1), lines: 3 });
      globe(1020, 250, 110, { p: P(t, .5, 1.0) });
      cloud(1020, 120, .9, { p: P(t, .7, 1.2), label: 'a tracker SaaS', font: F.hand(28) });
      chip(1020, 420, 'another processor to declare', { p: P(t, 2.8, 3.2), align: 'center', size: 20, fill: C.amberSoft });
      chip(1020, 480, 'another country, other terms', { p: P(t, 3.3, 3.7), align: 'center', size: 20, fill: C.amberSoft });
      chip(1020, 540, 'a bill per event', { p: P(t, 3.8, 4.2), align: 'center', size: 20, fill: C.amberSoft });
      caption('A hosted tracker ships all of it to someone else’s servers.', t, .9, 8.0, { hl: 'someone else’s servers.', size: 31 });
    } },
    { d: 9.0, draw(t) {
      house(220, 300, 1.8, { p: P(t, .1, .6), roof: C.lime }); brandMark(220, 320, .75, { p: P(t, .5, .9) });
      text('your server, your database', 220, 470, { font: F.hand(34), align: 'center', p: P(t, .7, 1.4, E.lin) });
      const map = screen(480, 80, 720, 440, { p: P(t, 1.0, 1.5), img: S('public'), url: 'boogle.example.com/share/…', focus: [.5, .4, 1.25], k: P(t, 1.6, 2.6) });
      chip(840, 560, 'a shared link never shows the affected user', { p: P(t, 3.0, 3.4), align: 'center', size: 21, fill: C.limeSoft, icon: 'check' });
      caption('Boogle keeps it on your server — and shares only what it should.', t, .9, 9.0, { hl: 'on your server', size: 31 });
    } },
    { d: 8.6, draw(t) {
      const it = [['headers and session', 'can be kept out of every page, export and link'], ['IP addresses', 'can be shortened in the audit log'], ['history', 'kept for the months you choose, then deleted'], ['every change', 'on the audit log: who, from where, when']];
      it.forEach(([h, s], i) => { check(140, 150 + i * 100, .9, { p: P(t, .3 + i * .6, .6 + i * .6) }); text(h, 180, 160 + i * 100, { font: F.title(30, 800), p: P(t, .4 + i * .6, .9 + i * .6) }); text(s, 180, 196 + i * 100, { font: F.hand(30), c: C.ink2, p: P(t, .6 + i * .6, 1.3 + i * .6, E.lin) }); });
      shield(1030, 290, 1.5, { p: P(t, .2, .8), hatch: true });
      text('passkeys · SSO · a token per project', 1030, 480, { font: F.hand(30), align: 'center', p: P(t, 3.2, 4.0, E.lin) });
      caption('Less data, for less time, seen by fewer people. GDPR by design.', t, .9, 8.6, { hl: 'GDPR by design.', size: 31 });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Your errors, your server, your rules.', 'open source · MIT · nothing sent to a third party', { size: 52, ul: 'your rules.' }); } },
  ],
}, [S('public')]);
