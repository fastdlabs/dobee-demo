<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Demo\Command\WebSocketDemoCommand;
use FastD\Demo\Listener\Server\WebSocketDemoListener;
use FastD\Swoole\Event\Server\MessageEvent;
use FastD\Swoole\Event\Server\RequestEvent;
use FastD\Testing\TestCase;

class WebSocketDemoTest extends TestCase
{
    public function testWebSocketPageIsServedAndExposesRuntimeBase(): void
    {
        $response = $this->handleRequest('GET', '/demo/websocket.html');
        $body = (string) $response->getBody();

        $this->isSuccessful($response);
        $this->assertStringContainsString('WebSocket Demo', $body);
        $this->assertStringContainsString('window.__DEMO_RUNTIME__', $body);
        $this->assertStringContainsString('ws_base', $body);
        $this->assertStringContainsString('demo:websocket', $body);
    }

    public function testWebSocketCommandIsRegistered(): void
    {
        $commands = container()->config('command');

        $this->assertContains(WebSocketDemoCommand::class, $commands);
    }

    public function testWebSocketListenerSubscribesToMessageAndRequestEvents(): void
    {
        if (!class_exists(MessageEvent::class)) {
            $this->markTestSkipped('fastd/swoole event classes are required.');
        }

        $events = iterator_to_array((new WebSocketDemoListener())->listen());

        $this->assertSame([MessageEvent::class, RequestEvent::class], $events);
    }
}
