<?php

declare(strict_types=1);

namespace FastD\Demo;

use FastD\Cache\ServiceProvider\CacheServiceProvider;
use FastD\Container\Container;
use FastD\Config\FileParser;
use FastD\Container\ServiceProviderInterface;
use FastD\Demo\Command\DemoCommand;
use FastD\Demo\Command\WebSocketDemoCommand;
use FastD\Demo\Listener\App\DemoEventListener;
use FastD\Demo\Listener\App\DemoRequestEventListener;
use FastD\Demo\Listener\Process\DemoSignalListener;
use FastD\Demo\Middleware\DemoCorsMiddleware;
use FastD\Demo\Process\DemoWorker;
use FastD\Demo\Support\InjectionDemoGreeting;
use FastD\MedooDB\ServiceProvider\DatabaseServiceProvider;
use FastD\ServiceProvider\SessionServiceProvider;
use Psr\Log\LoggerInterface;

/**
 * Demo 包入口。
 *
 * 宿主只需要条件注册本 Provider；Demo 路由、Session/Cache/Database 服务
 * 和构造器注入绑定都由这里统一装配。
 */
final class DemoServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $this->registerCoreProviders($container);
        $this->registerDemoServices($container);
        $this->registerDemoListener($container);
        $this->registerRoutes($container);
    }

    /**
     * 命令、进程 Worker / Listener 都注册到容器，由 Terminal 从容器解析。
     */
    private function registerDemoServices(Container $container): void
    {
        $container->add(InjectionDemoGreeting::class, new InjectionDemoGreeting('Hello FastD'));

        // 命令 / 进程注册：注册时写入配置，宿主不需要修改 command.php / process.php。
        $this->registerTerminalConfig($container);
    }

    private function registerTerminalConfig(Container $container): void
    {
        if (!$container->has('config')) {
            return;
        }

        $config = $container->get('config');

        if (!$config instanceof FileParser) {
            return;
        }

        $commands = (array) $config->parsed->get('command', []);
        $commands[] = DemoCommand::class;
        $commands[] = WebSocketDemoCommand::class;
        $config->parsed->set('command', array_values(array_unique($commands)));

        $process = (array) $config->parsed->get('process', []);
        $process['worker']['demo'] = DemoWorker::class;
        $process['worker']['demo-2'] = DemoWorker::class;
        $process['listener'][] = DemoSignalListener::class;
        $config->parsed->set('process', $process);
    }

    private function registerDemoListener(Container $container): void
    {
        if (!$container->has('event') || !$container->has('logger') || !interface_exists(LoggerInterface::class)) {
            return;
        }

        if (!$container->has(LoggerInterface::class)) {
            $container->add(LoggerInterface::class, $container->get('logger'));
        }

        $container->get('event')->addListener($container->make(DemoEventListener::class));
        $container->get('event')->addListener($container->make(DemoRequestEventListener::class));
    }

    private function registerCoreProviders(Container $container): void
    {
        if (!$container->has('session.middleware') && class_exists(SessionServiceProvider::class)) {
            (new SessionServiceProvider())->register($container);
        }

        if (!$container->has('cache') && class_exists(CacheServiceProvider::class)) {
            (new CacheServiceProvider())->register($container);
        }

        if (!$container->has('medoodb') && class_exists(DatabaseServiceProvider::class)) {
            (new DatabaseServiceProvider())->register($container);
        }
    }

    /**
     * Demo 路由随 Provider 自动注册，宿主无需修改 routes/web.php。
     */
    private function registerRoutes(Container $container): void
    {
        if (!$container->has('matcher')) {
            return;
        }

        $matcher = $container->get('matcher');

        if (!property_exists($matcher, 'routeCollection')) {
            return;
        }

        $optionPaths = [];

        foreach (Routes::all() as $route) {
            if (($route[0] ?? 'GET') === 'OPTIONS') {
                $optionPaths[$route[1]] = true;
            }
        }

        foreach (Routes::all() as $route) {
            $middleware = $route[3] ?? [];
            $middleware[] = DemoCorsMiddleware::class;
            $route[3] = array_values(array_unique($middleware));

            $matcher->routeCollection->addRoute(...$route);

            $method = $route[0] ?? 'GET';
            $path = $route[1];

            if ($method !== 'OPTIONS' && !isset($optionPaths[$path])) {
                $optionPaths[$path] = true;
                $matcher->routeCollection->addRoute(
                    'OPTIONS',
                    $path,
                    $route[2],
                    [DemoCorsMiddleware::class],
                );
            }
        }
    }
}
