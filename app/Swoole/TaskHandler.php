<?php

declare(strict_types=1);

namespace App\Swoole;

use App\Repositories\VoteRepository;
use App\Services\VoteService;
use Swoole\Table;
use Swoole\WebSocket\Server;
use Swoole\Server\Task;

final class TaskHandler
{
    public function __construct(
        private Table $subscriptions,
        private VoteService $voteService
    ) {}

    public function onTask(Server $server, Task $task)
    {
        try {
            $data = $task->data;
            switch ($data['type']) {
                case 'process_vote':
                    $result = $this->voteService->castVote(
                        (int)$data['poll_id'],
                        (array)$data['option_ids'],
                        (int)$data['user_id']
                    );
                    if (!$result['success']) {
                        return $result;
                    }

                    $pollData = $result['poll_data'];
                    $pollData['slug'] = $data['poll_slug'];

                    return ['success' => true, 'poll_data' => $pollData];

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
        if (($result['success'] ?? false) && isset($result['poll_data'])) {
            $pollSlug = $result['poll_data']['slug'];

            $message = json_encode([
                'type' => 'vote_update',
                'poll_slug' => $pollSlug,
                'options' => $result['poll_data']['options'],
                'total_votes' => $result['poll_data']['total_votes'],
            ]);

            foreach ($this->subscriptions as $fd => $row) {
                if ($row['poll_slug'] == $pollSlug && $server->isEstablished((int)$fd)) {
                    $server->push((int)$fd, $message);
                }
            }
            echo "Broadcasted vote update for poll: {$pollSlug}\n";
        }
    }
}
