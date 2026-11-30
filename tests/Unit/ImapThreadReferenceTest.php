<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\MailCenter\Mailbox\ImapThreadReference;
use PHPUnit\Framework\TestCase;

final class ImapThreadReferenceTest extends TestCase
{
    public function test_oldest_valid_reference_takes_precedence_over_the_direct_parent_and_own_id(): void
    {
        $headers = "Message-ID: <child@thread.test>\r\n"
            ."In-Reply-To: <parent@thread.test>\r\n"
            ."REFERENCES: <invalid> <root+thread@thread.test> <parent@thread.test>\r\n";
        $this->assertSame('imap:root+thread@thread.test', ImapThreadReference::root($headers));
        $this->assertSame('imap:parent@thread.test', ImapThreadReference::root("In-Reply-To: <parent@thread.test>\r\n"));
        $this->assertSame('imap:child@thread.test', ImapThreadReference::root("Message-ID: <child@thread.test>\r\n"));
    }

    public function test_ambiguous_malformed_and_oversized_thread_identifiers_are_ignored(): void
    {
        $this->assertNull(ImapThreadReference::root("Message-ID: <first@thread.test> <second@thread.test>\r\n"));
        $this->assertNull(ImapThreadReference::root("Message-ID: <invalid name@thread.test>\r\n"));
        $this->assertSame('imap:child@thread.test', ImapThreadReference::root(
            "References: <first@thread.test>\r\nReferences: <second@thread.test>\r\nMessage-ID: <child@thread.test>\r\n"
        ));
        $this->assertNull(ImapThreadReference::root('References: <root@thread.test> '.str_repeat('x', 4096)));
    }
}
