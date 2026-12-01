<?php

declare(strict_types=1);

namespace App\MailCenter;

use Illuminate\Support\Facades\DB;

final class StandaloneModules
{
    public const NAMES = ['rich_templates', 'privacy_inspector', 'confidential'];

    private const PREFIX = 'mail_center.module.';

    /** @return array<string, bool> */
    public static function states(): array
    {
        $names = array_map(static fn (string $name): string => self::PREFIX.$name, self::NAMES);
        $saved = DB::table('site_settings')->whereIn('key', $names)->pluck('value', 'key');

        $states = [];
        foreach (self::NAMES as $name) {
            $states[$name] = self::resolve($name, $saved->get(self::PREFIX.$name));
        }

        return $states;
    }

    public static function enabled(string $name): bool
    {
        return config('nexvary.edition') === 'mail-center'
            && self::resolve($name, DB::table('site_settings')->where('key', self::PREFIX.$name)->value('value'));
    }

    public static function set(string $name, bool $enabled): void
    {
        DB::table('site_settings')->upsert([[
            'key' => self::PREFIX.$name,
            'value' => $enabled ? '1' : '0',
            'is_secret' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]], ['key'], ['value', 'updated_at']);
    }

    private static function resolve(string $name, ?string $value): bool
    {
        return match ($value) {
            '1' => true,
            '0' => false,
            default => (bool) config('mail-center.'.$name),
        };
    }
}
