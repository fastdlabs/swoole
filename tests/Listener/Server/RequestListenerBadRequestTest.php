<?php

declare(strict_types=1);

use FastD\Swoole\Event\SwooleEvent;
use FastD\Swoole\Listener\Server\RequestListener;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Swoole\Http\Request;
use Swoole\Http\Response;

final class RequestListenerBadRequestTest extends TestCase
{
    public function testInvalidMethodReturnsBadRequest(): void
    {
        $listener = $this->listener();

        $listener->process($this->event($this->request('KTUC')));

        $this->assertSame(400, $listener->captured?->getStatusCode());
        $this->assertSame('', (string)$listener->captured?->getBody());
        $this->assertTrue($listener->captured?->getHeaderLine('content-type') === 'text/plain; charset=UTF-8');
        $this->assertFalse($listener->exceptionHandled);
    }

    public function testInvalidUriReturnsBadRequest(): void
    {
        $listener = $this->listener();

        $listener->process($this->event($this->request('GET', ['host' => 'example.com:99999'])));

        $this->assertSame(400, $listener->captured?->getStatusCode());
        $this->assertFalse($listener->exceptionHandled);
    }

    public function testNormalRequestStillDispatches(): void
    {
        $listener = $this->listener();

        $listener->process($this->event($this->request('GET')));

        $this->assertSame(200, $listener->captured?->getStatusCode());
        $this->assertSame('ok', (string)$listener->captured?->getBody());
        $this->assertFalse($listener->exceptionHandled);
    }

    private function listener(): RequestListener
    {
        $listener = new class extends RequestListener {
            public ?ResponseInterface $captured = null;
            public bool $exceptionHandled = false;

            public function onRequest(ServerRequestInterface $serverRequest): ResponseInterface
            {
                return new FastD\Http\Response\Text(200, 'ok');
            }

            public function onException(Throwable $e): ResponseInterface
            {
                $this->exceptionHandled = true;

                return parent::onException($e);
            }

            protected function sendResponse(Response $swooleResponse, ResponseInterface $response): void
            {
                $this->captured = $response;
            }
        };

        $listener->port = 80;

        return $listener;
    }

    private function request(string $method, array $headers = []): Request
    {
        $request = new Request();
        $request->fd = 1;
        $request->header = array_merge([
            'host' => 'localhost',
            'server_protocol' => 'HTTP/1.1',
        ], $headers);
        $request->server = [
            'request_method' => $method,
            'request_uri' => '/',
            'path_info' => '/',
            'request_time' => time(),
            'server_protocol' => 'HTTP/1.1',
            'remote_addr' => '127.0.0.1',
            'remote_port' => 12345,
            'server_port' => 80,
            'query_string' => '',
        ];
        $request->get = [];
        $request->post = [];
        $request->cookie = [];
        $request->files = [];

        return $request;
    }

    private function event(Request $request): SwooleEvent
    {
        $swoole = new class {
            public function getClientInfo(int $fd): array
            {
                return ['server_port' => 80];
            }
        };

        $object = new class($swoole) {
            public function __construct(public object $swoole)
            {
            }
        };

        return new SwooleEvent('request', $object, $request, new Response());
    }
}
