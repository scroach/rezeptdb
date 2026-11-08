<?php

namespace App\Tests\Unit;

use App\Service\RemoteUrlException;
use App\Service\RemoteUrlFetcher;
use PHPUnit\Framework\TestCase;

class RemoteUrlFetcherTest extends TestCase
{
    public function testRejectsNonHttpSchemes(): void
    {
        $this->expectException(RemoteUrlException::class);

        (new RemoteUrlFetcher())->assertAllowedUrl('file:///etc/passwd');
    }

    public function testRejectsUrlsWithCredentials(): void
    {
        $this->expectException(RemoteUrlException::class);

        (new RemoteUrlFetcher())->assertAllowedUrl('https://user:pass@example.com/');
    }

    public function testRejectsUrlsWithoutHost(): void
    {
        $this->expectException(RemoteUrlException::class);

        (new RemoteUrlFetcher())->assertAllowedUrl('https:///recipe');
    }

    public function testAllowsPublicHttpAndHttpsUrls(): void
    {
        $fetcher = new RemoteUrlFetcher();

        self::assertSame('https://example.com/recipe', $fetcher->assertAllowedUrl('https://example.com/recipe'));
        self::assertSame('http://example.com:8080/recipe', $fetcher->assertAllowedUrl('http://example.com:8080/recipe'));
    }
}
