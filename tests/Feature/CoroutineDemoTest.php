<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class CoroutineDemoTest extends TestCase
{
    public function testCoroutineDemoReturnsRuntimeAndConnectionIds(): void
    {
        $response = $this->handleRequest('GET', '/coroutine-demo');
        $body = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('testcase', $body['runtime']);
        $this->assertIsInt($body['coroutine_id']);
        $this->assertIsInt($body['db_connection_id']);
        $this->assertIsInt($body['cache_adapter_id']);
        $this->assertArrayHasKey('session_enabled', $body);
        $this->assertArrayHasKey('http_client_bound', $body);
    }
}
