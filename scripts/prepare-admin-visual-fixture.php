<?php

// Explicitly opted-in, loopback-only CLI fixture. Never packaged or web-routable.
declare(strict_types=1);
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

if (PHP_SAPI !== 'cli' || getenv('NEXVARY_VISUAL_TESTS') !== '1') {
    exit(1);
}
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! in_array(parse_url(config('app.url'), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
    exit(1);
}
foreach (['desktop', 'android15', 'firefox', 'iphone-safari'] as $project) {
    foreach (['visual-', 'mail-visual-', 'mail-nav-'] as $prefix) {
        User::query()->updateOrCreate(['email' => $prefix.$project.'@example.test'], [
            'name' => 'Visual QA Owner', 'password' => 'visual-fixture-only-password',
            'email_verified_at' => now(), 'is_admin' => true, 'role' => 'owner',
        ]);
    }
}
