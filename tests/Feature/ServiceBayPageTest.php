<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class ServiceBayPageTest extends TestCase
{
    public function testServiceBayPageIsServed(): void
    {
        $response = $this->handleRequest('GET', '/demo/service-bay.html');
        $body = (string) $response->getBody();

        $this->isSuccessful($response);
        $this->assertStringContainsString('FastD 8 · Service Bay', $body);
        $this->assertStringContainsString('id="scene"', $body);
        $this->assertStringContainsString('three@0.180.0', $body);
        $this->assertStringContainsString('data-mode="60"', $body);
    }

    public function testServiceBayLogoAssetIsServed(): void
    {
        $response = $this->handleRequest('GET', '/demo/fastd-logo.png');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('image/png', $response->getHeaderLine('Content-Type'));
    }
}
