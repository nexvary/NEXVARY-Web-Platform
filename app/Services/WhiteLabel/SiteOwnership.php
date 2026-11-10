<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use App\Support\Brand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SiteOwnership
{
    public const PATH = '/.well-known/platform-verification.txt';

    public function verify(): void
    {
        $origin = Brand::profile()['origin'];
        $token = Str::random(64);
        DB::table('site_settings')->updateOrInsert(['key' => 'white_label.ownership_token'], ['value' => $token, 'is_secret' => true, 'created_at' => now(), 'updated_at' => now()]);
        $result = app(SafeSiteClient::class)->get($origin.self::PATH, $origin, [self::PATH], 1024);
        if ($result['status'] !== 200 || ! hash_equals($token, trim($result['body']))) {
            throw new ProviderUnavailable('Ownership challenge did not match. Check the installation origin and public verification route.');
        }
        DB::table('site_settings')->updateOrInsert(['key' => 'white_label.verified_origin'], [
            'value' => json_encode(['origin' => $origin, 'expires_at' => now()->addDays(30)->timestamp], JSON_THROW_ON_ERROR), 'is_secret' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function verified(): bool
    {
        $stored = DB::table('site_settings')->where('key', 'white_label.verified_origin')->value('value');
        $value = $stored ? json_decode($stored, true, flags: JSON_THROW_ON_ERROR) : [];

        return ($value['origin'] ?? null) === Brand::profile()['origin'] && ($value['expires_at'] ?? 0) > now()->timestamp;
    }
}
