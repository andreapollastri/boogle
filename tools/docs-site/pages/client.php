<?php

$laravel11 = <<<'PHP'
use Boogle\Facade as Boogle;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;

return Application::configure(basePath: dirname(__DIR__))
    // ->withRouting(…), ->withMiddleware(…)
    ->withExceptions(function (Exceptions $exceptions): void {
        Boogle::registerExceptionHandler($exceptions);
    })->create();
PHP;

$laravel10 = <<<'PHP'
use Boogle\Facade as Boogle;
use Throwable;

public function register(): void
{
    $this->reportable(function (Throwable $e) {
        Boogle::handle($e);
    });
}
PHP;

return [
    'path' => '/docs/client/',
    'title' => 'Client apps',
    'description' => 'Report the exceptions of a Laravel 9 to 13 application to Boogle with andreapollastri/boogle-client: install, configure, register the reporter, test.',
    'lead' => 'A Laravel app reports to Boogle through a small package, andreapollastri/boogle-client. Every project’s Installation tab shows these steps with its own values filled in.',
    'og' => ['title' => 'Connect an app in {three lines of .env}', 'kicker' => 'Docs · Connect'],
    'body' => function () use ($laravel11, $laravel10) { ?>

<?= clips(['install'], ['caption' => 'The Installation tab of a project, and the first exception arriving.']) ?>

<h2>1. Install the client</h2>
<?= code("composer require andreapollastri/boogle-client\nphp artisan boogle:install") ?>

<h2>2. Add the credentials</h2>
<p>From the project’s <strong>Installation</strong> tab. The token belongs to that project only; you can replace it from <strong>Settings</strong>.</p>
<?= code("BOOGLE_KEY=<the project's API token>\nBOOGLE_PROJECT_KEY=<the project key>\nBOOGLE_SERVER=https://boogle.example.com/api/log", 'dotenv') ?>

<h2>3. Report the exceptions</h2>
<h3>Laravel 11 and later</h3>
<?= code($laravel11, 'php', 'bootstrap/app.php') ?>
<h3>Laravel 9 and 10</h3>
<?= code($laravel10, 'php', 'app/Exceptions/Handler.php') ?>

<h2>4. Test</h2>
<?= code('php artisan boogle:test') ?>
<p>With a queue worker running on the Boogle side, the test exception shows up in the project within seconds, and the Installation tab turns green.</p>
<?= callout('<p><strong>Nothing arrives?</strong> The client reports only from the environments listed in its <code>config/boogle.php</code> (<code>production</code> by default): add yours to try it elsewhere. Then check the queue worker of Boogle, and that <code>BOOGLE_SERVER</code> ends with <code>/api/log</code>.</p>', 'warn') ?>

<h2 id="payload">What the client sends</h2>
<p><code>POST /api/log</code> with the project key, the token and the exception: class, message, file, line, the stack frames, the HTTP context (<code>http</code>: URL, method, IP, client, headers, query, payload, cookies, session), the signed-in user (<code>user</code>), and whatever the client puts in <code>storage</code> and <code>additional</code>. Boogle answers <code>200</code> right away and stores it from the queue; the whole payload is kept and returned by the <a href="/docs/api/">admin API</a>.</p>
<?= table(['Answer', 'Means'], [
    ['<code>200</code>', 'Accepted and queued'],
    ['<code>401</code>', 'Wrong project key or token'],
    ['<code>422</code>', 'The body is missing the key, the token or the exception'],
    ['<code>429</code>', 'Too many reports from this project in the last minute (<code>BOOGLE_INGEST_PER_MINUTE</code>, 600 by default)'],
]) ?>
<p>After <code>php artisan vendor:publish --tag=boogle-config</code> in the monitored app, keep its <code>http</code> section aligned with what you want Boogle to receive — and see <a href="/docs/security/#privacy">Privacy</a> for what Boogle shows.</p>
<?php },
];
