<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Exception\RfcComplianceException;

final class MessageIdentifiers
{
    private const ID = ":<([A-Za-z0-9!#$%&'*+/=?^_\x60{|}\x7e.-]{1,254}@[A-Za-z0-9.-]{1,253})>:";

    /** @return list<string> */
    public static function in(string $value): array
    {
        if (strlen($value) > 4096 || preg_match('/[\x00-\x08\x0a-\x1f\x7f]/', $value)) {
            return [];
        }

        preg_match_all(self::ID, $value, $ids);

        return array_values(array_filter($ids[1], static function (string $id): bool {
            try {
                new Address($id);

                return true;
            } catch (RfcComplianceException|\InvalidArgumentException) {
                return false;
            }
        }));
    }

    public static function single(string $value): ?string
    {
        $value = trim($value, " \t");
        $ids = self::in($value);

        return isset($ids[0]) && $value === '<'.$ids[0].'>' ? $ids[0] : null;
    }
}
