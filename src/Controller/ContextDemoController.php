<?php

declare(strict_types=1);

namespace FastD\Demo\Controller;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * 请求上下文示例：从 RequestContextMiddleware 注入的属性读取 request/trace id。
 */
final class ContextDemoController implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $context = $request->getAttribute('request_context');

        return json([
            'runtime' => container()->getRuntime(),
            'available' => is_object($context) && method_exists($context, 'toArray'),
            'request_id' => is_object($context) && method_exists($context, 'toArray') ? $context->toArray()['request_id'] : null,
            'trace_id' => is_object($context) && method_exists($context, 'toArray') ? $context->toArray()['trace_id'] : null,
            'incoming_request_id' => $request->getHeaderLine('X-Request-Id') ?: null,
        ]);
    }
}
