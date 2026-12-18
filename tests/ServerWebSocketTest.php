<?php

declare(strict_types=1);

use FastD\Swoole\Event\Server\ReceiveEvent;
use FastD\Swoole\Listener\SwooleEventListener;
use FastD\Swoole\Server;
use PHPUnit\Framework\TestCase;

final class ServerWebSocketTest extends TestCase
{
    public function testWebSocketEventsLeaveDefaultHandshakeToSwoole(): void
    {
        $events = $this->eventsForProtocol('ws');

        $this->assertNotContains('handShake', $events);
        $this->assertNotContains('beforeHandshakeResponse', $events);
        $this->assertContains('open', $events);
        $this->assertContains('message', $events);
        $this->assertContains('close', $events);
    }

    public function testHttpEventsAreUnchanged(): void
    {
        $events = $this->eventsForProtocol('http');

        $this->assertContains('request', $events);
        $this->assertNotContains('open', $events);
        $this->assertNotContains('handShake', $events);
    }

    public function testWebSocketMasterIsSelectedWhenHttpWasRegisteredFirst(): void
    {
        $listens = [
            ['protocol' => 'http', 'host' => '127.0.0.1', 'port' => 9997, 'mode' => SWOOLE_PROCESS, 'type' => SWOOLE_SOCK_TCP],
            ['protocol' => 'ws', 'host' => '127.0.0.1', 'port' => 9998, 'mode' => SWOOLE_PROCESS, 'type' => SWOOLE_SOCK_TCP],
        ];

        [$master, $rest] = $this->selectMasterListener($listens);

        $this->assertSame('ws', $master['protocol']);
        $this->assertSame('http', $rest[0]['protocol']);
    }

    public function testMessageListenerSubscribesToCloseEvent(): void
    {
        $listener = new class extends \FastD\Swoole\Listener\Server\MessageListener {
            public function onOpen(Swoole\WebSocket\Server $server, Swoole\Http\Request $request): void {}
            public function onMessage(Swoole\WebSocket\Server $server, Swoole\WebSocket\Frame $frame): void {}
        };

        $this->assertContains(ReceiveEvent::class, iterator_to_array($listener->listen()));
    }

    /** @return string[] */
    private function eventsForProtocol(string $protocol): array
    {
        $method = new ReflectionMethod(Server::class, 'eventsForProtocol');
        $method->setAccessible(true);

        return $method->invoke(new Server([]), $protocol);
    }

    /** @param array<int, array<string, mixed>> $listens */
    private function selectMasterListener(array $listens): array
    {
        $method = new ReflectionMethod(Server::class, 'selectMasterListener');
        $method->setAccessible(true);

        return $method->invoke(new Server([]), $listens);
    }
}
