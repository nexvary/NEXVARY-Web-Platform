<?php

declare(strict_types=1);

namespace App\MailCenter\Mailbox;

final class ImapThreadReference
{
    public static function root(string $unfoldedHeaders): ?string
    {
        foreach (['References', 'In-Reply-To', 'Message-ID'] as $name) {
            if (preg_match_all('/^'.$name.':[ \t]*([^\r\n]*)/mi', $unfoldedHeaders, $headers) !== 1) {
                continue;
            }
            $value = trim($headers[1][0]);
            $id = $name === 'Message-ID' ? MessageIdentifiers::single($value) : (MessageIdentifiers::in($value)[0] ?? null);
            if ($id === null) {
                continue;
            }

            return 'imap:'.$id;
        }

        return null;
    }
}
