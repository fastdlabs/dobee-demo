<?php

declare(strict_types=1);

namespace FastD\Demo\Controller;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * 协程适配示例：展示当前运行时、协程 id、上下文和连接对象隔离。
 */
final class CoroutineDemoController implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $runtime = container()->getRuntime();
        $cid = class_exists('Swoole\\Coroutine') ? \Swoole\Coroutine::getCid() : -1;
        $database = container()->get('medoodb')->getDatabase('default');
        $cache = container()->get('cache')->getCache('file');
        $context = $request->getAttribute('request_context');

        return json([
            'runtime' => $runtime,
            'coroutine_id' => $cid,
            'db_connection_id' => spl_object_id($database),
            'cache_adapter_id' => spl_object_id($cache),
            'context' => is_object($context) && method_exists($context, 'toArray') ? $context->toArray() : null,
            'session_enabled' => container()->has('session.handler'),
            'http_client_bound' => container()->has(ClientInterface::class),
        ]);
    }
}
