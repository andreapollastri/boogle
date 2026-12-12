/* What is Boogle? A Friday evening, a broken checkout, and the four minutes after. */
const S = (n) => '/docs/img/shots/' + n + '.webp';
boot({
  scenes: [
    { d: 5.2, draw(t) {
      brandMark(640, 230, 2.2, { p: P(t, .2, 1.0, E.lin) });
      heading('Meet Boogle.', 640, 420, t, .9, { size: 92 });
      text('it tells you what broke in your Laravel apps — before your users do', 640, 492, { font: F.hand(40), align: 'center', c: C.ink2, p: P(t, 1.8, 3.0, E.lin) });
    } },
    { d: 7.4, draw(t) {
      clock(150, 150, 56, { p: P(t, .1, .5), angle: 4.7 });
      text('Friday, 18:04', 150, 250, { font: F.title(30, 800), align: 'center', p: P(t, .4, .9) });
      person(150, 340, .9, { p: P(t, .6, 1.1), hair: 'short', shirt: C.lime, mood: 'closed' });
      bubble(220, 270, 210, 64, { p: P(t, 1.0, 1.4), tail: [200, 330], text: 'Deployed. Weekend!', size: 26 });
      browser(480, 120, 420, 300, { p: P(t, 1.6, 2.1), url: 'shop.example.com/checkout' });
      alpha(P(t, 2.4, 2.8), () => { text('500', 690, 270, { font: F.title(100, 800), align: 'center', c: C.red }); text('Server Error', 690, 320, { font: F.title(26, 700), align: 'center', c: C.ink2 }); });
      person(1090, 250, .9, { p: P(t, 2.8, 3.3), hair: 'long', shirt: C.amber, hairC: C.skin3, mood: t > 3.6 ? 'worried' : 'happy' });
      bubble(1000, 90, 240, 70, { p: P(t, 3.8, 4.2), tail: [1080, 180], text: 'Never mind…', size: 30 });
      arrow(1090, 400, 1200, 520, { p: P(t, 4.6, 5.2), dash: [8, 8] });
      text('another cart, gone', 1060, 560, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 5.0, 5.6, E.lin) });
      caption('Checkout is failing. Nobody has told you yet.', t, .9, 7.4, { hl: 'Nobody has told you yet.' });
    } },
    { d: 7.6, draw(t) {
      browser(60, 160, 330, 230, { p: P(t, .1, .5), url: 'shop.example.com' });
      bug(225, 290, .75, { p: P(t, .3, .7) });
      const fly = P(t, .9, 2.0, E.inOut);
      envelope(lerp(410, 700, fly), lerp(270, 230, fly) - Math.sin(fly * Math.PI) * 50, .55, { p: P(t, .8, 1.0), seal: true });
      server(720, 140, 190, 220, { p: P(t, .4, .9), mood: 'happy' }); brandMark(815, 120, .5, { p: P(t, .7, 1.0) });
      bell(1090, 140, 1.0, { p: P(t, 1.9, 2.3), ring: t > 2.4 && t < 4.0 });
      toast(930, 230, 320, 'Boogle · #SHOP54', 'ErrorException · POST /checkout', { p: P(t, 2.4, 2.9), h: 80 });
      counter(810, 470, 1, 14, P(t, 3.2, 5.6, E.lin), { pre: '×', size: 64, p: P(t, 3.0, 3.3) });
      text('same error, counted — not 14 emails', 810, 520, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 3.6, 4.4, E.lin) });
      caption('Seconds later, Boogle knows. And so do you.', t, .9, 7.6, { hl: 'And so do you.' });
    } },
    { d: 8.4, draw(t) {
      const map = screen(70, 70, 760, 500, { p: P(t, .1, .5), img: S('exception'), url: 'boogle.example.com/…/SHOP54', focus: [.36, .78, 1.9], k: P(t, 1.2, 2.6) });
      if (t > 2.8) { const [x, y] = map(.36, .78); ring(x, y, 230, 34, { p: P(t, 2.8, 3.6), c: C.red }); }
      note(880, 120, 330, 120, ['the line that threw,', 'not the framework'], { p: P(t, 3.2, 3.7), rot: .03 });
      note(900, 290, 310, 120, ['the request and', 'the user it hit'], { p: P(t, 4.2, 4.7), rot: -.04, fill: C.limeSoft });
      note(880, 450, 330, 90, ['seen 14 times since 17:58'], { p: P(t, 5.2, 5.7), rot: .02, fill: C.cyanSoft });
      caption('Your code first, vendor frames folded away.', t, .9, 8.4, { hl: 'Your code first' });
    } },
    { d: 8.0, draw(t) {
      const map = screen(70, 70, 760, 500, { p: P(t, .1, .5), img: S('exception-note'), url: 'boogle.example.com/…/SHOP54', focus: [.82, .42, 1.8], k: P(t, .8, 2.0) });
      if (t > 2.2) { const [x, y] = map(.85, .58); ring(x, y, 190, 46, { p: P(t, 2.2, 2.9), c: C.limeInk }); }
      if (t > 4.2) { const [ax, ay] = map(.85, .265); ring(ax, ay, 90, 26, { p: P(t, 4.2, 4.9), c: C.limeInk, w: 4 }); }
      chip(1040, 170, 'Fixed, with a note', { p: P(t, 2.6, 3.0), align: 'center', size: 24, fill: C.limeSoft, icon: 'check' });
      chip(1040, 260, 'J · K · U to the next one', { p: P(t, 3.4, 3.8), align: 'center', size: 22, font: F.mono(20, 700), fill: C.card });
      robot(1040, 420, .75, { p: P(t, 4.4, 4.9), wave: true });
      text('or: Copy AI prompt', 1040, 560, { font: F.hand(32), align: 'center', p: P(t, 4.8, 5.4, E.lin) });
      caption('Mark it fixed — or hand it to your AI agent as a ready prompt.', t, .9, 8.0, { hl: 'ready prompt.', size: 31 });
    } },
    { d: 8.4, draw(t) {
      moon(140, 140, .8, { p: P(t, .1, .5) });
      text('03:12', 140, 250, { font: F.title(32, 800), align: 'center', p: P(t, .3, .8) });
      const down = t > 1.4 && t < 5.2;
      server(60, 300, 170, 200, { p: P(t, .2, .7), mood: down ? 'dead' : 'sleep', leds: !down });
      const map = screen(300, 70, 600, 400, { p: P(t, .5, 1.0), img: S('project-uptime'), url: 'billing.example.com', focus: [.42, .64, 1.6], k: P(t, 1.0, 2.2) });
      toast(930, 130, 320, 'Boogle · #OUT3', 'Billing Service is offline', { p: P(t, 2.2, 2.7), fill: C.redSoft });
      toast(930, 240, 320, 'Boogle · #OUT3 closed', 'back online after 4 min', { p: P(t, 5.2, 5.7), fill: C.limeSoft });
      text('checked every minute,', 600, 540, { font: F.hand(34), align: 'center', p: P(t, 3.0, 3.6, E.lin) });
      text('confirmed twice before it wakes anyone', 600, 585, { font: F.hand(34), align: 'center', c: C.ink2, p: P(t, 3.4, 4.2, E.lin) });
      caption('An outage opens an issue — and closes it, with how long it lasted.', t, .9, 8.4, { hl: 'closes it', size: 30 });
    } },
    { d: 7.0, draw(t) {
      const cols = [['on your server', () => house(250, 260, 1.4, { p: P(t, .2, .7), roof: C.lime }), 'stack traces never leave it'], ['open source', () => doc(570, 160, 140, 180, { p: P(t, .6, 1.1), title: 'MIT', lines: 6 }), 'free, for as many apps as you like'], ['no bill per event', () => priceTag(1030, 250, 'per event', '€0', { p: P(t, 1.0, 1.5), w: 240 }), 'a burst of errors costs nothing']];
      cols.forEach(([h, draw, sub], i) => { draw(); text(h, 250 + i * 390, 420, { font: F.title(32, 800), align: 'center', p: P(t, .5 + i * .4, 1.0 + i * .4) }); text(sub, 250 + i * 390, 465, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, .9 + i * .4, 1.6 + i * .4, E.lin) }); });
      caption('Self-hosted, open source, and no bill per event.', t, .9, 7.0, { hl: 'no bill per event.' });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Your errors, on your server.', 'free and open source · self-hosted · for Laravel', { size: 56, ul: 'on your server.' }); } },
  ],
}, [S('exception'), S('exception-note'), S('project-uptime')]);
