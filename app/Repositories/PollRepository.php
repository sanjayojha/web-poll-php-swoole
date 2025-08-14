<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Swoole\Database\PDOPool;

final class PollRepository
{
    public function __construct(private PDOPool $pool) {}

    /**
     * Finds a poll by its slug and joins its options.
     * Returns a structured array with poll details and a list of options.
     */
    public function findBySlug(string $slug): ?array
    {
        $sql = "SELECT 
                    p.id, p.title, p.description, p.poll_type,
                    o.id as option_id, o.option_name, o.vote_count
                FROM polls p
                LEFT JOIN poll_options o ON p.id = o.poll_id
                WHERE p.slug = ?
                ORDER BY o.id";

        $pdo = null;
        try {
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$slug]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($results)) {
                return null;
            }

            // Structure the data to be more useful
            $poll = [
                'id' => $results[0]['id'],
                'title' => $results[0]['title'],
                'slug' => $slug,
                'description' => $results[0]['description'],
                'poll_type' => $results[0]['poll_type'],
                'options' => []
            ];

            foreach ($results as $row) {
                if ($row['option_id']) {
                    $poll['options'][] = [
                        'id' => $row['option_id'],
                        'name' => $row['option_name'],
                        'votes' => $row['vote_count']
                    ];
                }
            }

            return $poll;
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }

    /**
     * Creates a poll and its options within a database transaction.
     * @throws \Exception if creation fails.
     */
    public function create(array $pollData, array $options): string
    {
        $pdo = null;
        try {
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $pdo->beginTransaction();

            // 1. Insert into the main polls table
            $sql = "INSERT INTO polls (user_id, slug, title, description, poll_type, results_visibility) 
                    VALUES (:user_id, :slug, :title, :description, :poll_type, :results_visibility)";

            $slug = substr(bin2hex(random_bytes(10)), 0, 10);
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':user_id' => $pollData['user_id'],
                ':slug' => $slug,
                ':title' => $pollData['title'],
                ':description' => $pollData['description'],
                ':poll_type' => $pollData['poll_type'],
                ':results_visibility' => $pollData['results_visibility'],
            ]);
            $pollId = $pdo->lastInsertId();

            // 2. Insert the options
            $optionSql = "INSERT INTO poll_options (poll_id, option_name) VALUES (:poll_id, :option_name)";
            $optionStmt = $pdo->prepare($optionSql);
            foreach ($options as $optionName) {
                if (!empty($optionName)) {
                    $optionStmt->execute([':poll_id' => $pollId, ':option_name' => $optionName]);
                }
            }

            // 3. If all is well, commit the transaction
            $pdo->commit();

            return $slug;
        } catch (\Throwable $e) {
            // If anything goes wrong, roll back the transaction
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // Re-throw the exception to be handled by the global error handler
            throw new \Exception("Failed to create poll: " . $e->getMessage());
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }

    /**
     * Check if a user has already voted in a specific poll
     */
    public function hasUserVoted(int $userId, int $pollId): bool
    {
        $sql = "SELECT COUNT(*) FROM vote_tracks WHERE user_id = ? AND poll_id = ?";

        $pdo = null;
        try {
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $pollId]);

            return $stmt->fetchColumn() > 0;
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }

    /**
     * Get user's vote for a specific poll (if any)
     */
    public function getUserVote(int $userId, int $pollId): ?array
    {
        $sql = "SELECT v.option_id, po.option_name 
                FROM votes v 
                JOIN poll_options po ON v.option_id = po.id 
                WHERE v.user_id = ? AND v.poll_id = ?";

        $pdo = null;
        try {
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $pollId]);

            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ?: null;
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }

    /**
     * Fetch valid option ids for a poll (used for validation in the service).
     */
    public function getOptionIdsForPoll(PDO $pdo, int $pollId): array
    {
        $sql = "SELECT id FROM poll_options WHERE poll_id = ? ORDER BY id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pollId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Build the payload used for WebSocket broadcasting after votes update.
     */
    public function getPollOptionsWithTotals(PDO $pdo, int $pollId): array
    {
        $sql = "SELECT 
                    po.id, po.option_name, po.vote_count,
                    (SELECT COALESCE(SUM(vote_count), 0) FROM poll_options WHERE poll_id = ?) as total_votes
                FROM poll_options po
                WHERE po.poll_id = ?
                ORDER BY po.id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$pollId, $pollId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalVotes = (int)($rows[0]['total_votes'] ?? 0);
        $options = array_map(static fn($row) => [
            'id' => (int)$row['id'],
            'name' => $row['option_name'],
            'votes' => (int)$row['vote_count'],
        ], $rows);

        return [
            'options' => $options,
            'total_votes' => $totalVotes,
        ];
    }
}
