/* Connect a Laravel app to Boogle: the client package, three lines of .env, a test. */
boot({
  scenes: [
    { d: 4.6, draw(t) {
      titleCard(t, 'Docs · Connect', 'Connect an app', { sub: 'a package, three lines of .env, a test', ul: 'an app' });
      brandMark(640, 560, .9, { p: P(t, 1.6, 2.2) });
    } },
    { d: 8.0, draw(t) {
      const lines = [
        { c: 'composer require andreapollastri/boogle-client', p: '~/shop $' },
        { o: 'Installing andreapollastri/boogle-client', col: C.termDim },
        { o: 'Package installed', ok: 1 },
        { c: 'php artisan boogle:install', p: '~/shop $' },
        { o: 'config/boogle.php published', ok: 1 },
      ];
      const ch = typed(t, .8, 30) + (t > 2.6 ? (t - 2.6) * 26 : 0);
      terminal(70, 100, 760, 330, { p: P(t, .1, .6), lines, chars: ch, title: 'shop — the app to watch', size: 19 });
      text('any Laravel app', 1040, 170, { font: F.hand(40), align: 'center', p: P(t, 2.0, 2.8, E.lin) });
      chip(1040, 250, 'any app, any server', { p: P(t, 2.8, 3.2), align: 'center', size: 22, fill: C.card });
      check(950, 330, .9, { p: P(t, 5.2, 5.6) }); text('installed', 1060, 342, { font: F.hand(40), align: 'center', p: P(t, 5.3, 5.9, E.lin) });
      caption('Step 1: install the client in your app.', t, 1.0, 8.0, { hl: 'install the client' });
    } },
    { d: 8.4, draw(t) {
      doc(50, 110, 640, 220, { p: P(t, .1, .6), title: '.env', lines: 0 });
      const env = [['BOOGLE_KEY=', '••••••••••••'], ['BOOGLE_PROJECT_KEY=', 'shop'], ['BOOGLE_SERVER=', 'https://boogle.example.com/api/log']];
      env.forEach(([k, v], i) => {
        const y = 200 + i * 40, a = 1.0 + i * .9;
        text(k, 70, y, { font: F.mono(17, 700), p: P(t, a, a + .4, E.lin) });
        text(v, 70 + measure(k, F.mono(17, 700)), y, { font: F.mono(17), c: C.limeInk, p: P(t, a + .3, a + .8, E.lin) });
      });
      text('from the project’s Installation tab', 370, 380, { font: F.hand(34), align: 'center', c: C.ink2, p: P(t, 3.6, 4.4, E.lin) });
      doc(720, 110, 500, 220, { p: P(t, 4.2, 4.7), title: 'bootstrap/app.php', lines: 0 });
      text('->withExceptions(function ($e) {', 740, 200, { font: F.mono(17), c: C.muted, p: P(t, 4.8, 5.3, E.lin) });
      text('    $e->reportable(fn ($x) =>', 740, 236, { font: F.mono(17), c: C.muted, p: P(t, 5.0, 5.5, E.lin) });
      text('        Boogle::handle($x));', 740, 272, { font: F.mono(17, 700), c: C.limeInk, p: P(t, 5.3, 5.9, E.lin) });
      sparkle(1170, 300, .8, { p: P(t, 6.0, 6.4) });
      caption('Step 2: three lines of .env, one line in bootstrap/app.php.', t, 1.0, 8.4, { hl: 'three lines', size: 31 });
    } },
    { d: 9.0, draw(t) {
      const lines = [{ c: 'php artisan boogle:test', p: '~/shop $' }, { o: 'Test exception sent to boogle.example.com', ok: 1 }];
      terminal(60, 110, 520, 170, { p: P(t, .1, .5), lines, chars: typed(t, .6, 26) + (t > 1.8 ? 60 : 0), size: 18, title: 'shop' });
      arrow(600, 200, 760, 240, { p: P(t, 2.0, 2.6), bend: -.2 });
      envelope(680, 190, .5, { p: P(t, 2.1, 2.5), seal: true });
      browser(770, 100, 440, 300, { p: P(t, 1.2, 1.8), url: 'boogle.example.com', img: '/docs/img/shots/installation.webp', bar: 34 });
      const ok = t > 3.4;
      chip(990, 450, ok ? 'first exception received' : 'waiting for the first exception…', { p: P(t, 2.6, 3.0), align: 'center', size: 22, fill: ok ? C.lime : C.paper2, icon: ok ? 'check' : null, tc: ok ? (C.onLime || C.ink) : C.ink });
      burst(990, 450, 120, P(t, 3.4, 4.1, E.lin), C.lime, 10);
      person(300, 410, .75, { p: P(t, 3.6, 4.1), hair: 'bun', shirt: C.lime, mood: 'grin', hairC: C.skin3 });
      caption('Step 3: send a test, and watch it arrive.', t, 1.0, 9.0, { hl: 'watch it arrive.' });
    } },
    { d: 6.0, draw(t) { endCard(t, 'Connected in two minutes.', 'then every exception has a code, a count and an owner', { size: 56, ul: 'two minutes.' }); } },
  ],
}, ['/docs/img/shots/installation.webp']);
