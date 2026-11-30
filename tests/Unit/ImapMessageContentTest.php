<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\MailCenter\Mailbox\ImapMessageContent;
use PHPUnit\Framework\TestCase;

final class ImapMessageContentTest extends TestCase
{
    public function test_multipart_selects_plain_text_over_html_and_ignores_attachment_content(): void
    {
        $message = "Content-Type: multipart/alternative; boundary=\"mail:part\"\r\n\r\n"
            ."--mail:part\r\nContent-Type: text/plain; name*=utf-8''notes.txt\r\n\r\nAttachment\r\n"
            ."--mail:part\r\nContent-Type: text/html\r\n\r\n<p>HTML alternative</p>\r\n"
            ."--mail:part\r\nContent-Type: text/plain\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            .base64_encode('نص الرسالة')."\r\n--mail:part--\r\n";

        self::assertSame('نص الرسالة', ImapMessageContent::read($message)['body']);
    }

    public function test_truncated_multipart_fails_closed_and_html_only_extracts_visible_text(): void
    {
        $message = "Content-Type: multipart/mixed; boundary=part\r\n\r\n"
            ."--part\r\nContent-Type: text/html\r\n\r\n<p>Hello</p><style>Ignored</style><img src=\"https://example.test/fixture\">\r\n";

        self::assertNull(ImapMessageContent::read($message)['body']);
        self::assertSame('Hello', ImapMessageContent::read($message."--part--\r\n")['body']);
    }
}
