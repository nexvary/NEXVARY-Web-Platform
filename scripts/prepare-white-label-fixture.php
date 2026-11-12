<?php

declare(strict_types=1);
use App\Models\User;
use App\Support\Brand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Disposable CI fixture only. This file is not part of either runtime package.
$root = $argv[1] ?? '';
if (getenv('WHITE_LABEL_QA') !== '1' || ! str_ends_with($root, '/white-label-runtime/site_app')) {
    throw new RuntimeException('Disposable white-label runtime required.');
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
foreach (['desktop', 'mobile'] as $device) {
    foreach (['en', 'ar'] as $language) {
        User::query()->create(['name' => 'Atlas Owner', 'email' => 'qa-'.$device.'-'.$language.'@example.test', 'password' => Hash::make('disposable-white-label-password'), 'role' => 'owner', 'is_admin' => true, 'email_verified_at' => now()]);
    }
}
foreach (['name' => 'Atlas Systems', 'legal_name' => 'Atlas Systems Limited', 'email' => 'hello@atlas.example', 'origin' => 'https://atlas.example', 'tagline' => 'Research with purpose'] as $key => $value) {
    DB::table('site_settings')->updateOrInsert(['key' => 'brand.'.$key], ['value' => $value, 'created_at' => now(), 'updated_at' => now()]);
}
foreach (Brand::paths() as $path => $labels) {
    foreach (['en', 'ar'] as $locale) {
        $page = Brand::page($path, $locale);
        $page['body'] = $locale === 'ar' ? 'نطوّر حلولًا عملية من خلال البحث والهندسة.' : 'We develop practical solutions through research and engineering.';
        DB::table('site_settings')->updateOrInsert(['key' => Brand::pageKey($path, $locale)], ['value' => json_encode($page, JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }
}
