<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class Flow3dPageTest extends TestCase
{
    public function testRequestStarportPageIsServed(): void
    {
        $response = $this->handleRequest('GET', '/demo/flow-3d.html');
        $body = (string) $response->getBody();

        $this->isSuccessful($response);
        $this->assertStringContainsString('FastD 8 · Request Starport', $body);
        $this->assertStringContainsString('id="scene"', $body);
        $this->assertStringContainsString('three@0.180.0', $body);
        $this->assertStringContainsString('data-mode="60"', $body);
    }
}
