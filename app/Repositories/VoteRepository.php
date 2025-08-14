<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Swoole\Database\PDOPool;

final class VoteRepository
{
    public function __construct(private PDOPool $pool) {}

    /**
     * Casts a vote within a transaction.
     * @throws \Exception on failure (e.g., duplicate vote).
     */
    public function castVote(int $pollId, array $optionIds, ?int $userId): array
    {
        $pdo = null;
        try {
            $pdo = $this->pool->get();
            $pdo->beginTransaction();

            // 1. Check if user already voted in this poll (not just this option)
            $checkSql = "SELECT COUNT(*) FROM vote_tracks WHERE user_id = ? AND poll_id = ?";
            $checkStmt = $pdo->prepare($checkSql);
            $checkStmt->execute([$userId, $pollId]);

            if ($checkStmt->fetchColumn() > 0) {
                $pdo->rollBack();
                return ['success' => false, 'error' => 'User has already voted in this poll'];
            }

            // 2. Insert the votes for each selected option
            $trackSql = "INSERT INTO vote_tracks (poll_id, option_id, user_id, voted_at) VALUES (?, ?, ?, NOW())";
            $trackStmt = $pdo->prepare($trackSql);
            foreach ($optionIds as $optionId) {
                $trackStmt->execute([$pollId, $optionId, $userId]);
            }

            // 3. Increment vote counts for selected options
            $updateSql = "UPDATE poll_options SET vote_count = vote_count + 1 WHERE id = ?";
            $updateStmt = $pdo->prepare($updateSql);
            foreach ($optionIds as $optionId) {
                $updateStmt->execute([$optionId]);
            }

            // 4. Get updated poll data for broadcasting
            $pollSql = "SELECT 
                        po.id, po.option_name, po.vote_count,
                        (SELECT SUM(vote_count) FROM poll_options WHERE poll_id = ?) as total_votes
                    FROM poll_options po 
                    WHERE po.poll_id = ? 
                    ORDER BY po.id";
            $pollStmt = $pdo->prepare($pollSql);
            $pollStmt->execute([$pollId, $pollId]);
            $options = $pollStmt->fetchAll(PDO::FETCH_ASSOC);

            $totalVotes = $options[0]['total_votes'] ?? 0;

            $formattedOptions = array_map(function ($option) {
                return [
                    'id' => $option['id'],
                    'name' => $option['option_name'],
                    'votes' => (int)$option['vote_count']
                ];
            }, $options);

            $pdo->commit();

            return [
                'success' => true,
                'poll_data' => [
                    'options' => $formattedOptions,
                    'total_votes' => (int)$totalVotes
                ]
            ];
        } catch (\Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Re-throw to be caught by the task worker
            throw new \Exception("Database error while casting vote: " . $e->getMessage());
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }
}
