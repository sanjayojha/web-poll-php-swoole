<?php

declare(strict_types=1);

namespace App\Swoole;

use Swoole\Table;
use Swoole\WebSocket\Frame;
use Swoole\WebSocket\Server;
use Swoole\Http\Request;

final class WebSocketHandler
{
    public function __construct(private Table $subscriptions) {}

    public function onOpen(Server $server, Request $request): void
    {
        echo "WebSocket Connection open: {$request->fd}\n";
    }

    public function onMessage(Server $server, Frame $frame): void
    {
        $fd = $frame->fd;
        $data = json_decode($frame->data, true);

        if (!$data || !isset($data['type'])) {
            $server->push($fd, json_encode(['error' => 'Invalid message format']));
            return;
        }

        switch ($data['type']) {
            case 'join_poll':
                if (!isset($data['poll_slug'])) {
                    $server->push($fd, json_encode(['error' => 'poll_slug required']));
                    return;
                }

                $pollSlug = $data['poll_slug'];
                $this->subscriptions->set((string)$fd, ['poll_slug' => $pollSlug]);
                echo "Connection {$fd} joined poll: {$pollSlug}\n";

                $server->push($fd, json_encode([
                    'type' => 'joined',
                    'poll_slug' => $pollSlug,
                    'message' => 'Successfully joined poll updates'
                ]));
                break;

            default:
                $server->push($fd, json_encode(['error' => 'Unknown message type']));
                break;
        }
    }

    public function onClose(Server $server, int $fd): void
    {
        $this->subscriptions->del((string)$fd);
        echo "Connection closed: {$fd}\n";
    }
}
