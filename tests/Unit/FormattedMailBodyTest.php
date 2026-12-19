<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\MailCenter\Composition\FormattedBody;
use PHPUnit\Framework\TestCase;

final class FormattedMailBodyTest extends TestCase
{
    public function test_it_renders_bounded_markup_and_discards_network_content_and_unsafe_links(): void
    {
        $formatter = new FormattedBody;
        $source = <<<'MD'
        ## رسالة

        **عريض** and *emphasis*

        - unordered item

        3. first
        4. second

        | Name | Status |
        | --- | --- |
        | Test | Approved |

        [Visit](https://example.test/guide?q=1&v=2)
        [Script](javascript:alert%281%29)
        [Relative](//example.test/)
        [Misleading](https://legitimate.test@other.test/)
        [Local file](file:///etc/hosts)
        ![Company photo](https://example.test/pixel)

        <script>untrusted-script</script>
        <img src="https://example.test/remote" onerror="untrusted-handler">
        MD;

        $html = $formatter->render($source);
        $this->assertStringContainsString('<h2 dir="auto">رسالة</h2>', $html);
        $this->assertStringContainsString('<strong>عريض</strong> and <em>emphasis</em>', $html);
        $this->assertStringContainsString('<li dir="auto">unordered item</li>', $html);
        $this->assertStringContainsString('<ol start="3">', $html);
        $this->assertStringContainsString('<td dir="auto">Approved</td>', $html);
        $this->assertStringContainsString('<a href="https://example.test/guide?q=1&amp;v=2">Visit</a>', $html);
        $this->assertStringContainsString('Company photo', $html);
        $this->assertSame(1, substr_count($html, 'href='));
        $this->assertDoesNotMatchRegularExpression('~<img|<script|untrusted-|/pixel|/remote|javascript:|file:///~i', $html);
        $this->assertStringContainsString('Test | Approved', $formatter->text($html));
        $this->assertStringContainsString('Visit (https://example.test/guide?q=1&v=2)', $formatter->text($html));
        $this->assertStringNotContainsString('href=', $formatter->render($source, activeLinks: false));
        $this->assertStringContainsString('&lt;em&gt;Signature&lt;/em&gt;<br>', $formatter->appendSignature($html, "<em>Signature</em>\nName"));
        $this->assertNull($formatter->text($formatter->render('<script>ignored</script>')));
    }
}
