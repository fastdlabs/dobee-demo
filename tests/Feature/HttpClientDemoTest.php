<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class HttpClientDemoTest extends TestCase
{
    public function testHttpClientDemoResolvesAClientWithoutNetworkRequest(): void
    {
        $response = $this->handleRequest('GET', '/http-client-demo');
        $body = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('testcase', $body['runtime']);
        $this->assertArrayHasKey('client', $body);
        $this->assertArrayHasKey('client_bound', $body);
        $this->assertArrayHasKey('client_factory', $body);
        $this->assertNull($body['request_status']);
    }

    public function testCoroutinePageIsServed(): void
    {
        $response = $this->handleRequest('GET', '/demo/coroutine.html');

        $this->isSuccessful($response);
        $this->assertStringContainsString('协程适配示例', (string) $response->getBody());
    }
}
