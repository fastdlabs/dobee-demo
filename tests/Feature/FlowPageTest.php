<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class FlowPageTest extends TestCase
{
    public function testExecutionFlowPageIsServed(): void
    {
        $response = $this->handleRequest('GET', '/demo/flow.html');
        $body = (string) $response->getBody();

        $this->isSuccessful($response);
        $this->assertStringContainsString('FastD 8 · EXECUTION FLOW', $body);
        $this->assertStringContainsString('/demo/fastd-flow.mp4', $body);
    }

    public function testExecutionFlowAssetsAreServed(): void
    {
        $video = $this->handleRequest('GET', '/demo/fastd-flow.mp4');
        $poster = $this->handleRequest('GET', '/demo/fastd-flow-poster.png');

        $this->assertSame(200, $video->getStatusCode());
        $this->assertSame('video/mp4', $video->getHeaderLine('Content-Type'));
        $this->assertSame(200, $poster->getStatusCode());
        $this->assertSame('image/png', $poster->getHeaderLine('Content-Type'));
    }
}
