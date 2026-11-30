<?php

declare(strict_types=1);

namespace App\MailCenter\Delivery;

final class StagingRecipients
{
    public static function allows(array $recipients): bool
    {
        if (! app()->environment('staging')) {
            return true;
        }

        $allowed = self::allowlist();
        if ($allowed === [] || $recipients === []) {
            return false;
        }

        foreach ($recipients as $recipient) {
            if (! in_array(self::address($recipient), $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    public static function configured(): bool
    {
        return self::allowlist() !== [];
    }

    /** @return list<string> */
    private static function allowlist(): array
    {
        $configuration = config('mail-center.staging_recipients');
        if (! is_string($configuration) || trim($configuration) === '') {
            return [];
        }

        $allowed = [];
        foreach (explode(',', $configuration) as $entry) {
            $address = self::address(trim($entry));
            if ($address === null || str_contains($address, '*')) {
                return [];
            }
            $allowed[] = $address;
        }

        return $allowed;
    }

    private static function address(mixed $address): ?string
    {
        if (! is_string($address) || ! filter_var($address, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        $separator = strrpos($address, '@');

        return substr($address, 0, $separator + 1).strtolower(substr($address, $separator + 1));
    }
}
