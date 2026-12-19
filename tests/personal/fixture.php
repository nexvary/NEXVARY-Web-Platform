<?php

// Loopback-only visual test. The filename and the local URL prevent use against a real installation.
use App\Models\User;
use App\Support\PersonalCatalog as Catalog;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->isLocal() || ! config('nexvary.personal') || config('app.url') !== 'https://localhost:8445' || config('database.default') !== 'sqlite' || basename(config('database.connections.sqlite.database')) !== 'rc4-fixture.sqlite' || ! getenv('LOCAL_OWNER_PASSWORD')) {
    exit(1);
}
User::create(['name' => 'Fixture', 'email' => 'owner@example.test', 'password' => getenv('LOCAL_OWNER_PASSWORD'), 'is_admin' => true, 'role' => 'owner', 'email_verified_at' => now()]);
foreach (range(1, 4) as $i) {
    Catalog::write("me.projects.qa-$i", ['en' => ['title' => "QA $i", 'stage' => 'Concept', 'summary' => 'Fixture only', 'contribution' => 'QA role', 'impact' => 'Test outcome'], 'ar' => ['title' => "اختبار $i", 'summary' => 'للاختبار فقط']], 'published', $i, true);
}
Catalog::write('me.achievements.AM-TEST', ['en' => ['title' => 'Test only', 'verification' => 'Self-Declared'], 'ar' => ['title' => 'اختبار فقط', 'verification' => 'Self-Declared']], 'published', 1, false);
foreach (config('portfolio.options.program') as $i => $program) {
    $v = ['program' => $program, 'selection' => 'me.projects.qa-1,me.achievements.AM-TEST'];
    Catalog::write('me.portfolio.test-'.strtolower($program), ['en' => ['title' => 'QA only'] + $v, 'ar' => ['title' => 'للاختبار فقط'] + $v], 'draft', $i + 10, false);
}
