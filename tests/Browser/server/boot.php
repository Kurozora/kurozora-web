<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

$settings = [
    'BROADCAST_CONNECTION' => 'null',
    'BROADCAST_DRIVER' => 'null',
    'CACHE_STORE' => 'array',
    'DEBUGBAR_ENABLED' => 'false',
    'MAIL_MAILER' => 'array',
    'PULSE_ENABLED' => 'false',
    'QUEUE_CONNECTION' => 'null',
    'SCOUT_DRIVER' => 'null',
    'SCOUT_QUEUE' => 'false',
    'SESSION_DRIVER' => 'array',
    'TELESCOPE_ENABLED' => 'false',
];

foreach ($settings as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}

require __DIR__ . '/../../../vendor/autoload.php';

$app = require __DIR__ . '/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (!$app->isLocal()) {
    echo "The browser tests only run locally.\n";
    exit(1);
}

$user = User::firstWhere('slug', '=', (string) env('BROWSER_TEST_USER'));

if ($user === null) {
    echo "Set BROWSER_TEST_USER in your .env file to the profile name of an account in your local database.\n";
    exit(1);
}

// The tests expect the same settings for every account.
$user->setRawAttributes([
    ...$user->getAttributes(),
    'is_pro' => 0,
    'is_subscribed' => 0,
    'language_id' => 'en',
    'timezone' => 'UTC',
    'tv_rating' => -1,
], true);

require __DIR__ . '/library.php';
