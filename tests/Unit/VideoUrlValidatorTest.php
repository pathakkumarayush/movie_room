<?php

namespace Tests\Unit;

use App\Services\VideoUrlValidator;
use PHPUnit\Framework\TestCase;

class VideoUrlValidatorTest extends TestCase
{
    public function test_accepts_valid_http_and_https_urls(): void
    {
        $validator = new VideoUrlValidator;

        $this->assertTrue($validator->isValid('https://example.com/movie.mp4'));
        $this->assertTrue($validator->isValid('http://cdn.example.org/videos/sample.webm?token=123'));
    }

    public function test_rejects_unsafe_or_malformed_urls(): void
    {
        $validator = new VideoUrlValidator;

        $this->assertFalse($validator->isValid(''));
        $this->assertFalse($validator->isValid('javascript:alert(1)'));
        $this->assertFalse($validator->isValid('data:text/html,<script>alert(1)</script>'));
        $this->assertFalse($validator->isValid('file:///etc/passwd'));
        $this->assertFalse($validator->isValid('not-a-valid-url'));
    }
}
