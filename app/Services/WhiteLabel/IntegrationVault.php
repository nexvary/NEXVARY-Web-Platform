<?php

declare(strict_types=1);

namespace App\Services\WhiteLabel;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

final class IntegrationVault
{
    public function read(string $provider): ?array
    {
        $cipher = DB::table('white_label_integrations')->where('provider', $provider)->value('credentials_encrypted');

        return $cipher ? json_decode(Crypt::decryptString($cipher), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function save(string $provider, array $credentials): void
    {
        DB::table('white_label_integrations')->updateOrInsert(['provider' => $provider], [
            'credentials_encrypted' => Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function snapshot(string $provider, array $data): void
    {
        DB::table('white_label_provider_snapshots')->insert(['provider' => $provider, 'data' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
