<?php

declare(strict_types=1);

namespace App\Swoole;

use App\Repositories\VoteRepository;
use Swoole\Table;
use Swoole\WebSocket\Server;
use Swoole\Server\Task;

use function Swoole\Coroutine\run;

final class TaskHandler
{
    public function __construct(
        private Table $subscriptions,
        private VoteRepository $voteRepository
    ) {}

    public function onTask(Server $server, Task $task)
    {
        try {
            $data = $task->data;
            switch ($data['type']) {
                case 'process_vote':
                    $result = $this->voteRepository->castVote($data['poll_id'], $data['option_ids'], $data['user_id']);
                    if (!$result['success']) {
                        return $result;
                    }
                    $poll_data = $result['poll_data'];
                    $poll_data['slug'] = $data['poll_slug'];
                    return [
                        'success' => true,
                        'poll_data' => $poll_data
                    ];
                default:
                    return ['success' => false, 'error' => 'Unknown task type'];
            }
        } catch (\Throwable $e) {
            getLogger()->error($e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function onFinish(Server $server, int $taskId, array $result): void
    {
        echo "Task {$taskId} finished\n";
        // If vote was successful, broadcast to WebSocket connections
        if (isset($result['success']) && $result['success'] && isset($result['poll_data'])) {
            $pollSlug = $result['poll_data']['slug'];


            $message = json_encode([
                'type' => 'vote_update',
                'poll_slug' => $pollSlug,
                'options' => $result['poll_data']['options'],
                'total_votes' => $result['poll_data']['total_votes']
            ]);

            // Broadcast to all connections in this poll
            foreach ($this->subscriptions as $fd => $row) {
                if ($row['poll_slug'] == $pollSlug && $server->isEstablished((int)$fd)) {
                    $server->push((int)$fd, $message);
                }
            }
            echo "Broadcasted vote update for poll: {$pollSlug}\n";
        }
    }
}
