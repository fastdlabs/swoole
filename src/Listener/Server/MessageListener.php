<?php

declare(strict_types=1);

namespace FastD\Swoole\Listener\Server;

use FastD\Swoole\Event\Server\MessageEvent;
use FastD\Swoole\Event\Server\ReceiveEvent;
use FastD\Swoole\Event\SwooleEvent;
use Swoole\Http\Request;
use Swoole\WebSocket\Frame;
use Swoole\WebSocket\Server;

abstract class MessageListener extends ServerEventListener
{
    abstract public function onOpen(Server $server, Request $request): void;

    abstract public function onMessage(Server $server, Frame $frame): void;

    public function listen(): iterable
    {
        return [
            MessageEvent::class,
            ReceiveEvent::class,
        ];
    }

    public function process(object $event): void
    {
        if (!$event instanceof SwooleEvent || !isset($event->object->swoole)) {
            return;
        }

        $server = $event->object->swoole;
        if (!$server instanceof Server) {
            return;
        }

        if ($event->event === 'open' && isset($event->args[1]) && $event->args[1] instanceof Request) {
            $this->onOpen($server, $event->args[1]);
        } elseif ($event->event === 'message' && isset($event->args[1]) && $event->args[1] instanceof Frame) {
            $this->onMessage($server, $event->args[1]);
        } elseif ($event->event === 'close' && isset($event->args[1])) {
            $this->onClose($server, (int) $event->args[1]);
        }
    }

    public function onClose(Server $server, int $fd): void
    {
    }
}
