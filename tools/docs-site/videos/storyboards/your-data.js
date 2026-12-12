/* Ownership, GDPR and security of Boogle: your data stays yours. Made from the shared template of the videos kit. */
boot({
  scenes: [
    { d: 4.8, draw(t) {
      titleCard(t, 'Security · GDPR · ownership', 'Your data stays yours.', { sub: 'self-hosted, GDPR-minded, secure by default', ul: 'stays yours.', size: 72 });
      lock(640, 580, .8, { p: P(t, 1.8, 2.3) });
    } },
    { d: 9.0, draw(t) {
      cloud(270, 190, 1.3, { p: P(t, .1, .6), label: 'someone’s cloud', font: F.hand(34) });
      doc(150, 290, 120, 150, { p: P(t, .6, 1.0), lines: 4 }); doc(290, 300, 120, 150, { p: P(t, .8, 1.2), lines: 4 });
      text('stack traces, requests, users', 280, 500, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 1.2, 1.8, E.lin) });
      cross(280, 300, 2.2, { p: P(t, 2.2, 2.8) });
      arrow(480, 330, 640, 330, { p: P(t, 2.8, 3.4), bend: -.12 });
      house(900, 310, 1.6, { p: P(t, 3.0, 3.6), roof: C.lime });
      brandMark(900, 330, .7, { p: P(t, 3.6, 4.0) });
      text('your server', 900, 470, { font: F.hand(40), align: 'center', p: P(t, 3.8, 4.4, E.lin) });
      check(1130, 230, 1.2, { p: P(t, 4.6, 5.0) });
      text('no tracker, no processor,', 900, 540, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 5.0, 5.7, E.lin) });
      text('no subscription in between', 900, 580, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 5.4, 6.1, E.lin) });
      caption('Boogle runs on a server you own. Nothing leaves it.', t, 1.0, 9.0, { hl: 'Nothing leaves it.', size: 31 });
    } },
    { d: 9.0, draw(t) {
      shape(SH.rect(70, 100, 500, 430, 20, 8), { p: P(t, .1, .7), fill: C.card, w: 3.4, double: true });
      text('GDPR', 320, 170, { font: F.title(56, 800), align: 'center', p: P(t, .5, 1.0) });
      underline(240, 185, 160, { p: P(t, .9, 1.3), w: 5 });
      const g = ['an audit log, deleted when due', 'IP addresses can be shortened', 'shared links hide the user', 'nothing sent to a third party'];
      g.forEach((l, i) => { check(112, 250 + i * 66, .7, { p: P(t, 1.4 + i * .6, 1.7 + i * .6) }); text(l, 138, 262 + i * 66, { font: F.hand(31), p: P(t, 1.5 + i * .6, 2.1 + i * .6, E.lin) }); });
      person(830, 230, 1.0, { p: P(t, 1.0, 1.5), hair: 'long', shirt: C.cyan, hairC: C.skin3, mood: 'happy' });
      bubble(890, 80, 330, 84, { p: P(t, 3.6, 4.1), tail: [870, 190], text: 'Where is my data?', size: 30 });
      chip(830, 470, 'on your server, nowhere else', { p: P(t, 5.0, 5.4), align: 'center', size: 22, fill: C.limeSoft, icon: 'check' });
      caption('Personal data in errors? It stays in your hands, GDPR-ready.', t, 1.0, 9.0, { hl: 'GDPR', size: 31 });
    } },
    { d: 9.0, draw(t) {
      shield(250, 300, 1.7, { p: P(t, .1, .7), hatch: true, checkP: P(t, .8, 1.3) });
      const s = ['passkeys & two factors', 'single sign-on', 'rate-limited ingestion', 'one token per project', 'updates with backup & rollback', 'audit log'];
      s.forEach((l, i) => { const x = 520 + (i % 2) * 360, y = 170 + Math.floor(i / 2) * 110; chip(x, y, l, { p: P(t, 1.2 + i * .45, 1.6 + i * .45), size: 23, fill: i % 3 === 0 ? C.limeSoft : C.card, icon: 'check' }); });
      caption('Secure by default: two factors, tokens per project, an audit log.', t, 1.0, 9.0, { hl: 'Secure by default:', size: 31 });
    } },
    { d: 7.4, draw(t) {
      doc(150, 120, 380, 380, { p: P(t, .1, .6), title: 'app/Boogle.php', lines: 13 });
      magnifier(470, 330, 1.4, { p: P(t, .8, 1.4) });
      text('MIT licence', 880, 200, { font: F.title(52, 800), align: 'center', p: P(t, 1.4, 2.0) });
      text('read every line, change any line,', 880, 280, { font: F.hand(38), align: 'center', c: C.ink2, p: P(t, 2.2, 3.0, E.lin) });
      text('host it where your rules say', 880, 330, { font: F.hand(38), align: 'center', c: C.ink2, p: P(t, 2.8, 3.6, E.lin) });
      stamp(880, 450, 'OPEN SOURCE', { p: P(t, 3.8, 4.3), size: 28 });
      caption('Open source: nothing hidden, nothing to trust blindly.', t, 1.0, 7.4, { hl: 'nothing hidden', size: 31 });
    } },
    { d: 5.8, draw(t) { endCard(t, 'Your data, your server, your rules.', 'self-hosted error tracking and uptime, for Laravel', { size: 52, ul: 'your rules.' }); } },
  ],
});
