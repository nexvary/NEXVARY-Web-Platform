<?php

declare(strict_types=1);

use App\MailCenter\Delivery\StagingRecipients;
use Illuminate\Contracts\Console\Kernel;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('staging')) {
    fwrite(STDERR, "FAIL Staging preflight requires APP_ENV=staging.\n");
    exit(1);
}

$origin = parse_url((string) config('app.url'));
$host = strtolower(rtrim($origin['host'] ?? '', '.'));
$https = ($origin['scheme'] ?? '') === 'https' && $host !== ''
    && ! in_array($host, ['nexvary.com', 'www.nexvary.com'], true)
    && ! isset($origin['user']) && ! isset($origin['pass'])
    && ! isset($origin['query']) && ! isset($origin['fragment'])
    && in_array($origin['path'] ?? '', ['', '/'], true);

try {
    $app->make('encrypter');
    $encryption = true;
} catch (Throwable) {
    $encryption = false;
}

$checks = [
    'Dedicated HTTPS origin' => $https,
    'Application encryption key' => $encryption,
    'Debug disabled' => config('app.debug') === false,
    'Encrypted host-only HTTPS session' => config('session.encrypt') && config('session.secure')
        && config('session.http_only') && blank(config('session.domain')),
    'Exact recipient allowlist' => StagingRecipients::configured(),
];

foreach ($checks as $name => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ').$name.PHP_EOL;
}
foreach (['google' => 'Google', 'microsoft' => 'Microsoft'] as $provider => $label) {
    $configured = filled(config("mail-center.oauth.{$provider}.client_id"))
        && filled(config("mail-center.oauth.{$provider}.client_secret"));
    echo ($configured ? 'CONFIGURED ' : 'PENDING ').$label.' staging OAuth credentials'.PHP_EOL;
}

exit(count(array_filter($checks)) === count($checks) ? 0 : 1);
