<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PollRepository;
use App\Repositories\VoteRepository;
use PDO;
use Swoole\Database\PDOPool;

final class VoteService
{
    private PollRepository $pollRepository;
    private VoteRepository $voteRepository;

    public function __construct(
        private PDOPool $pool,
        ?PollRepository $pollRepository = null,
        ?VoteRepository $voteRepository = null
    ) {
        // Allow passing repositories for testing, or build them from the pool by default
        $this->pollRepository = $pollRepository ?? new PollRepository($this->pool);
        $this->voteRepository = $voteRepository ?? new VoteRepository($this->pool);
    }

    /**
     * Convenience factory for the common case.
     */
    public static function fromPool(PDOPool $pool): self
    {
        return new self($pool);
    }


    /**
     * Cast a vote for one or more options.
     * - Validates options belong to the poll
     * - Prevents duplicate votes for the same option_id(s)
     * - Inserts vote_tracks and increments poll_options.vote_count
     * - Returns poll update payload for broadcasting
     *
     * Throws \Exception on failure; caller should handle and map to error.
     */
    public function castVote(int $pollId, array $optionIds, int $userId): array
    {
        // Normalize and de-dup input
        $optionIds = array_values(array_unique(array_map('intval', $optionIds)));
        if (empty($optionIds)) {
            return ['success' => false, 'error' => 'No options selected'];
        }

        $pdo = null;
        try {
            /** @var PDO $pdo */
            $pdo = $this->pool->get();
            $pdo->beginTransaction();

            // 1) Validate all selected options belong to the poll
            $validOptionIds = $this->pollRepository->getOptionIdsForPoll($pdo, $pollId);
            foreach ($optionIds as $oid) {
                if (!in_array($oid, $validOptionIds, true)) {
                    $pdo->rollBack();
                    return ['success' => false, 'error' => 'Invalid option selected'];
                }
            }

            // 2) Prevent duplicates per selected options (works for single/multi-choice)
            $alreadyVoted = $this->voteRepository->findAlreadyVotedOptionIds($pdo, $userId, $pollId, $optionIds);
            if (!empty($alreadyVoted)) {
                $pdo->rollBack();
                return [
                    'success' => false,
                    'error' => 'You have already voted for option(s): ' . implode(', ', $alreadyVoted)
                ];
            }

            // 3) Persist votes
            $this->voteRepository->insertVotes($pdo, $pollId, $optionIds, $userId);
            $this->voteRepository->incrementOptionCounts($pdo, $optionIds);

            // 4) Build poll update payload
            $pollUpdate = $this->pollRepository->getPollOptionsWithTotals($pdo, $pollId);

            $pdo->commit();

            return [
                'success' => true,
                'poll_data' => $pollUpdate
            ];
        } catch (\Throwable $e) {
            if ($pdo && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new \Exception('Failed to cast vote: ' . $e->getMessage(), 0, $e);
        } finally {
            if ($pdo) {
                $this->pool->put($pdo);
            }
        }
    }
}
