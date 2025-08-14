<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Swoole\Database\PDOPool;

final class VoteRepository
{
    public function __construct(private PDOPool $pool) {}

    /**
     * Return option_ids the user has already voted for among the given optionIds.
     */
    public function findAlreadyVotedOptionIds(PDO $pdo, int $userId, int $pollId, array $optionIds): array
    {
        $placeholders = implode(',', array_fill(0, count($optionIds), '?'));
        $sql = "SELECT option_id FROM vote_tracks
                WHERE user_id = ? AND poll_id = ? AND option_id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(array_merge([$userId, $pollId], $optionIds));
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Insert vote_tracks rows for selected options.
     */
    public function insertVotes(PDO $pdo, int $pollId, array $optionIds, int $userId): void
    {
        $sql = "INSERT INTO vote_tracks (poll_id, option_id, user_id, voted_at) VALUES (?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        foreach ($optionIds as $oid) {
            $stmt->execute([$pollId, $oid, $userId]);
        }
    }

    /**
     * Increment vote_count for selected poll_options.
     */
    public function incrementOptionCounts(PDO $pdo, array $optionIds): void
    {
        $sql = "UPDATE poll_options SET vote_count = vote_count + 1 WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        foreach ($optionIds as $oid) {
            $stmt->execute([$oid]);
        }
    }
}
