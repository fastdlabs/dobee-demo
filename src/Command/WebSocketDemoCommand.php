<?php

declare(strict_types=1);

namespace FastD\Demo\Command;

use FastD\Application;
use FastD\Demo\Listener\Server\WebSocketDemoListener;
use FastD\Swoole\Server;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * 启动独立的 WebSocket demo server。
 *
 * 不修改宿主现有的 HTTP Server，FPM 环境仍使用 SSE / 轮询。
 */
final class WebSocketDemoCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->setName('demo:websocket')
            ->setDescription('Start the FastD WebSocket demo server')
            ->addOption('host', null, InputOption::VALUE_OPTIONAL, 'WebSocket bind host')
            ->addOption('port', null, InputOption::VALUE_OPTIONAL, 'WebSocket bind port')
            ->addOption('workers', null, InputOption::VALUE_OPTIONAL, 'Swoole worker count', '1');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!extension_loaded('swoole')) {
            $output->writeln('<error>WebSocket demo requires ext-swoole.</error>');

            return Command::FAILURE;
        }

        $application = Application::$application ?? null;
        if (!$application instanceof Application) {
            $output->writeln('<error>WebSocket demo must run inside a bootstrapped FastD application.</error>');

            return Command::FAILURE;
        }

        $config = [];
        try {
            $swoole = $application->config('swoole');
            $config = is_array($swoole['servers']['ws_demo'] ?? null) ? $swoole['servers']['ws_demo'] : [];
        } catch (Throwable) {
            // The standalone command can still use its default address.
        }

        $host = (string) ($input->getOption('host') ?: ($config['host'] ?? '127.0.0.1'));
        $port = (int) ($input->getOption('port') ?: ($config['port'] ?? 9530));
        $workers = max(1, (int) $input->getOption('workers'));

        $server = new Server([
            'worker_num' => $workers,
            'pid_file' => $application->getRootPath() . '/runtime/ws-demo.pid',
            'log_file' => $application->getRootPath() . '/runtime/logs/ws-demo.log',
            'enable_coroutine' => true,
        ]);
        $server->rename('fastd-websocket-demo');
        $server->listen($host, $port, new WebSocketDemoListener(), 'ws');

        $output->writeln(sprintf('FastD WebSocket demo listening on ws://%s:%d (workers=%d)', $host, $port, $workers));
        $output->writeln('Press Ctrl+C to stop.');

        return $server->start() ? Command::SUCCESS : Command::FAILURE;
    }
}
