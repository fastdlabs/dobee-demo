<?php

declare(strict_types=1);

namespace FastD\Demo\Controller;

use FastD\Http\Request\Client;
use FastD\Http\Request\ClientFactory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * PSR-18 Client 示例：FPM 使用 cURL，Swoole 协程使用 SwooleClient。
 */
final class HttpClientDemoController implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $client = $this->resolveClient();
        $url = (string)($request->getQueryParams()['url'] ?? '');

        if ($url === '') {
            return json([
                'runtime' => container()->getRuntime(),
                'client' => get_class($client),
                'client_bound' => container()->has(ClientInterface::class),
                'client_factory' => class_exists(ClientFactory::class),
                'request_url' => null,
                'request_status' => null,
            ]);
        }

        $response = $client->sendRequest(new \FastD\Http\Request\Request('GET', $url));

        return json([
            'runtime' => container()->getRuntime(),
            'client' => get_class($client),
            'client_bound' => container()->has(ClientInterface::class),
            'client_factory' => class_exists(ClientFactory::class),
            'request_url' => $url,
            'request_status' => $response->getStatusCode(),
        ]);
    }

    private function resolveClient(): ClientInterface
    {
        if (container()->has(ClientInterface::class)) {
            $client = container()->get(ClientInterface::class);
            if ($client instanceof ClientInterface) {
                return $client;
            }
        }

        if (class_exists(ClientFactory::class)) {
            return ClientFactory::create();
        }

        return new Client();
    }
}
