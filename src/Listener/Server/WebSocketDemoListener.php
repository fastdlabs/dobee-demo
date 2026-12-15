<?php

declare(strict_types=1);

namespace FastD\Demo\Listener\Server;

use FastD\Swoole\Event\Server\MessageEvent;
use FastD\Swoole\Event\Server\RequestEvent;
use FastD\Swoole\Event\SwooleEvent;
use FastD\Swoole\Listener\SwooleEventListener;
use Swoole\WebSocket\Frame;
use Swoole\WebSocket\Server as SwooleWebSocketServer;
use Throwable;

/**
 * 独立的 WebSocket demo listener。
 *
 * 使用 FastD\Swoole\Server 直接启动，不修改宿主现有的 HTTP server。
 */
final class WebSocketDemoListener extends SwooleEventListener
{
    public function listen(): iterable
    {
        return [MessageEvent::class, RequestEvent::class];
    }

    public function process(object $event): void
    {
        if (!$event instanceof SwooleEvent) {
            return;
        }

        try {
            match ($event->event) {
                'handShake' => $this->onHandshake($event),
                'open' => $this->onOpen($event),
                'message' => $this->onMessage($event),
                'disconnect' => $this->onDisconnect($event),
                'request' => $this->onRequest($event),
                default => null,
            };
        } catch (Throwable $throwable) {
            // A malformed frame must not kill the WebSocket worker.
            if ($event->event === 'message' && isset($event->args[1]) && $event->args[1] instanceof Frame) {
                $this->push($event->args[0], $event->args[1]->fd, [
                    'type' => 'error',
                    'message' => $throwable->getMessage(),
                ]);
            }
        }
    }

    private function onHandshake(SwooleEvent $event): void
    {
        [$request, $response] = $event->args;

        if (!$this->ownsPort($request->server['server_port'] ?? null)) {
            return;
        }

        // FastD\Swoole\Server registers a handShake callback. Once registered,
        // Swoole 6 does not perform the default handshake and does not fire
        // onOpen, so complete RFC 6455 here and schedule the welcome frame.
        $key = $request->header['sec-websocket-key'] ?? '';
        $decoded = is_string($key) ? base64_decode($key, true) : false;

        if (!is_string($key) || $decoded === false || strlen($decoded) !== 16) {
            $response->status(400);
            $response->end();

            return;
        }

        $response->header('Upgrade', 'websocket');
        $response->header('Connection', 'Upgrade');
        $response->header('Sec-WebSocket-Accept', base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true)));
        $response->header('Sec-WebSocket-Version', '13');
        $response->status(101);
        $response->end();

        $server = $event->object->swoole;
        if ($server instanceof SwooleWebSocketServer) {
            \Swoole\Event::defer(function () use ($server, $request): void {
                $this->sendWelcome($server, $request);
            });
        }
    }

    private function onOpen(SwooleEvent $event): void
    {
        [$server, $request] = $event->args;

        if (!$server instanceof SwooleWebSocketServer || !$this->owns($server, $request->fd, $request->server['server_port'] ?? null)) {
            return;
        }

        $this->sendWelcome($server, $request);
    }

    private function sendWelcome(SwooleWebSocketServer $server, $request): void
    {
        $this->push($server, $request->fd, [
            'type' => 'welcome',
            'fd' => $request->fd,
            'pid' => getmypid(),
            'path' => $request->server['request_uri'] ?? '/',
            'commands' => ['ping', 'echo', 'broadcast'],
            'message' => 'FastD WebSocket demo connected',
        ]);
    }

    private function onMessage(SwooleEvent $event): void
    {
        [$server, $frame] = $event->args;

        if (!$server instanceof SwooleWebSocketServer || !$frame instanceof Frame || !$this->owns($server, $frame->fd)) {
            return;
        }

        $payload = json_decode((string) $frame->data, true);
        if (!is_array($payload)) {
            $payload = ['type' => 'echo', 'message' => (string) $frame->data];
        }

        $type = (string) ($payload['type'] ?? 'echo');

        if ($type === 'ping') {
            $this->push($server, $frame->fd, [
                'type' => 'pong',
                'fd' => $frame->fd,
                'pid' => getmypid(),
                'time' => microtime(true),
                'echo' => $payload['message'] ?? null,
            ]);

            return;
        }

        if ($type === 'broadcast') {
            $message = (string) ($payload['message'] ?? '');
            $clients = $server->connections ?? null;
            if ($clients === null) {
                $clients = $server->getClientList(0, -1);
            }
            if ($clients === false) {
                $clients = $server->connection_list(0, -1);
            }

            $fds = [];
            if (is_array($clients)) {
                $fds = $clients;
            } elseif (is_iterable($clients)) {
                foreach ($clients as $fd) {
                    $fds[] = $fd;
                }
            }
            foreach ($fds as $fd) {
                if ($server->isEstablished((int) $fd)) {
                    $this->push($server, (int) $fd, [
                        'type' => 'broadcast',
                        'from' => $frame->fd,
                        'message' => $message,
                        'pid' => getmypid(),
                        'time' => microtime(true),
                    ]);
                }
            }

            return;
        }

        $this->push($server, $frame->fd, [
            'type' => 'echo',
            'fd' => $frame->fd,
            'pid' => getmypid(),
            'message' => $payload['message'] ?? $frame->data,
            'time' => microtime(true),
        ]);
    }

    private function onDisconnect(SwooleEvent $event): void
    {
        // Swoole WebSocket\Server::on('disconnect') receives ($server, $fd).
        // Nothing to clean up in this stateless demo; Swoole releases the fd.
    }

    private function onRequest(SwooleEvent $event): void
    {
        [$request, $response] = $event->args;

        if (!$this->ownsPort($request->server['server_port'] ?? null)) {
            return;
        }

        $response->header('Content-Type', 'application/json; charset=UTF-8');
        $response->end(json_encode([
            'service' => 'FastD WebSocket demo',
            'transport' => 'ws',
            'pid' => getmypid(),
            'path' => $request->server['request_uri'] ?? '/',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param SwooleWebSocketServer $server
     */
    private function owns(SwooleWebSocketServer $server, int $fd, mixed $fallbackPort = null): bool
    {
        if (isset($this->port) && $this->port > 0) {
            $info = $server->getClientInfo($fd);
            if (is_array($info) && isset($info['server_port'])) {
                return (int) $info['server_port'] === $this->port;
            }

            if ($fallbackPort !== null) {
                return (int) $fallbackPort === $this->port;
            }
        }

        return true;
    }

    private function ownsPort(mixed $port): bool
    {
        return !isset($this->port) || $this->port <= 0 || $port === null || (int) $port === $this->port;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function push(SwooleWebSocketServer $server, int $fd, array $payload): void
    {
        try {
            if ($server->isEstablished($fd)) {
                $server->push($fd, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            }
        } catch (Throwable) {
            // Client may have disconnected between frame handling and push.
        }
    }
}
