<?php

/**
 * The installation, step by step, for the terminal player of the home page and of the Quickstart:
 * what you type and what it prints. Steps: ['c' => command] typed, ['o' => line | [[text, class], …]] printed,
 * ['bar' => label, 'ms' => …] a progress bar, ['wait' => ms].
 */

return [
    [
        'label' => 'Clone',
        'text' => 'Get the code, on a server with PHP 8.6 (8.4 or newer), Composer and Node.',
        'title' => 'boogle — clone',
        'script' => [
            ['c' => 'git clone https://github.com/andreapollastri/boogle.git && cd boogle'],
            ['o' => "Cloning into 'boogle'…", 'd' => 300],
            ['o' => [['Receiving objects: 100%', 'dim'], [' done.', 'ok']], 'd' => 500],
        ],
    ],
    [
        'label' => 'Set up',
        'text' => 'One command: dependencies, <code>.env</code>, key, database, assets.',
        'title' => 'boogle — composer run setup',
        'script' => [
            ['c' => 'composer run setup'],
            ['bar' => 'composer install', 'ms' => 1400],
            ['o' => [['.env', 'key'], ' created from .env.example'], 'd' => 200],
            ['o' => [['INFO', 'ok'], ' Application key set successfully.'], 'd' => 200],
            ['bar' => 'php artisan migrate --force', 'ms' => 900],
            ['bar' => 'npm ci && npm run build', 'ms' => 1300],
            ['o' => [['✓', 'ok'], ' built in 0.8s'], 'd' => 200],
        ],
    ],
    [
        'label' => 'Try the demo',
        'text' => 'Six projects, five people, a month of exceptions and uptime. Optional.',
        'title' => 'boogle — demo data',
        'script' => [
            ['c' => 'php artisan migrate:fresh --seed --seeder=DemoSeeder'],
            ['bar' => 'Database\\Seeders\\DemoSeeder', 'ms' => 1500],
            ['o' => [['DONE', 'ok'], ' 6 projects · 77 exceptions · 30 days of uptime checks'], 'd' => 200],
            ['o' => [['Sign in as ', 'dim'], ['admin@users.test', 'key'], [' / ', 'dim'], ['password', 'key']], 'd' => 200],
        ],
    ],
    [
        'label' => 'Run it',
        'text' => 'Web server, queue worker, scheduler, logs and Vite in one terminal.',
        'title' => 'boogle — composer run dev',
        'script' => [
            ['c' => 'composer run dev'],
            ['o' => [['[server]', 'key'], ' Server running on http://127.0.0.1:8000'], 'd' => 500],
            ['o' => [['[queue]', 'cyan'], ' Processing jobs from the [default] queue.'], 'd' => 300],
            ['o' => [['[schedule]', 'lime'], ' Running scheduled tasks every minute.'], 'd' => 300],
            ['o' => [['[vite]', 'ok'], ' VITE ready in 312 ms'], 'd' => 300],
        ],
    ],
    [
        'label' => 'Connect an app',
        'text' => 'In each Laravel app you watch: the client, its <code>.env</code>, a test.',
        'title' => 'your-app — boogle-client',
        'script' => [
            ['c' => 'composer require andreapollastri/boogle-client'],
            ['bar' => 'Installing andreapollastri/boogle-client', 'ms' => 900],
            ['c' => 'php artisan boogle:install'],
            ['o' => [['Published', 'ok'], ' config/boogle.php'], 'd' => 200],
            ['c' => 'php artisan boogle:test'],
            ['o' => [['✓', 'ok'], ' Test exception sent to Boogle. It shows up in the project within seconds.'], 'd' => 500],
        ],
    ],
];
