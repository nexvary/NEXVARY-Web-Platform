<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

final class ImapThreadReference
{
    private const ID = ":<([A-Za-z0-9!#$%&'*+/=?^_`{|}\x7e.-]{1,254}@[A-Za-z0-9.-]{1,253})>:";

    public static function root(string $unfoldedHeaders): ?string
    {
        foreach (['References', 'In-Reply-To', 'Message-ID'] as $name) {
            if (preg_match_all('/^'.$name.':[ \t]*([^\r\n]*)/mi', $unfoldedHeaders, $headers) !== 1) {
                continue;
            }
            $value = trim($headers[1][0]);
            if (strlen($value) > 4096 || ! preg_match(self::ID, $value, $id)) {
                continue;
            }
            if ($name === 'Message-ID' && $value !== $id[0]) {
                continue;
            }

            return 'imap:'.$id[1];
        }

        return null;
    }
}
