<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class ContextDemoTest extends TestCase
{
    public function testContextDemoReturnsIncomingRequestId(): void
    {
        $response = $this->handleRequest('GET', '/context-demo', [], ['X-Request-Id' => 'demo-request-1']);
        $body = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('demo-request-1', $body['incoming_request_id']);
        $this->assertArrayHasKey('available', $body);
        $this->assertArrayHasKey('request_id', $body);
        $this->assertArrayHasKey('trace_id', $body);
    }
}
