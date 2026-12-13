<?php

declare(strict_types=1);

namespace FastD\Demo\Tests\Feature;

use FastD\Testing\TestCase;

class GamePageTest extends TestCase
{
    public function testStarRunnerPageIsServed(): void
    {
        $response = $this->handleRequest('GET', '/demo/game.html');
        $body = (string) $response->getBody();

        $this->isSuccessful($response);
        $this->assertStringContainsString('FastD 星流跑酷', $body);
        $this->assertStringContainsString('id="game-canvas"', $body);
        $this->assertStringContainsString('three', $body);
    }
}
