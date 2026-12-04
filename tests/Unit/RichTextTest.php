<?php

namespace Tests\Unit;

use App\Support\RichText;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    public function test_keeps_formatting_and_safe_links(): void
    {
        $html = RichText::clean('<p>Hello <strong>Melbourne</strong> <a href="https://example.com">site</a></p>');

        $this->assertStringContainsString('<strong>Melbourne</strong>', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
    }

    public function test_removes_scripts_event_handlers_and_javascript_urls(): void
    {
        $html = RichText::clean(
            '<p>Hi</p><script>alert(1)</script><img src="x.png" onerror="alert(2)"><a href="javascript:alert(3)">x</a>'
        );

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('<p>Hi</p>', $html);
    }

    public function test_handles_empty_input(): void
    {
        $this->assertSame('', RichText::clean(null));
        $this->assertSame('', RichText::clean(''));
    }
}
