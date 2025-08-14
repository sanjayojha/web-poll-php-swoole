<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\PollRepository;
use App\Traits\AuthCheckTrait;

final class PollController extends BaseController
{

    use AuthCheckTrait;

    private PollRepository $pollRepository;

    public function initialize(): void
    {
        $this->initializeSession();

        if (!$this->requireAuthentication()) {
            return;
        }

        // Only allow 'admin' or 'creator' roles to access this controller
        // if (!$this->requireRole(['admin', 'creator'])) {
        //     return;
        // }

        $this->pollRepository = new PollRepository(getDbPool());
    }

    public function showCreateForm(): string
    {
        return $this->renderWithSession('userdashboard/poll/create.html.twig');
    }

    public function handleCreate(): void
    {
        $pollData = [
            'user_id' => $this->getUser()['id'],
            'title' => $this->getPost('title'),
            'description' => $this->getPost('description'),
            'poll_type' => $this->getPost('poll_type'),
            'results_visibility' => $this->getPost('results_visibility'),
        ];

        $options = $this->getPost('options') ?: [];

        // Basic Validation
        if (empty($pollData['title']) || count(array_filter($options)) < 2) {
            $this->flash('error', 'A poll must have a title and at least two options.');
            $this->redirect('/polls/create');
            return;
        }

        try {
            $newPollSlug = $this->pollRepository->create($pollData, $options);
            $this->flash('success', 'Your poll has been created successfully!');
            // Redirect to the new poll's page (we'll build this next)
            $this->redirect('/poll/' . $newPollSlug);
        } catch (\Exception $e) {
            getLogger()->error('Poll creation failed: ' . $e->getMessage());
            $this->flash('error', 'There was an error creating your poll. Please try again.');
            $this->redirect('/polls/create');
        }
    }

    public function show(array $vars): string
    {
        $slug = $vars['slug'];
        $poll = $this->pollRepository->findBySlug($slug);

        if ($poll === null) {
            $this->response->status(404);
            return $this->renderWithSession('error/404.html.twig');
        }

        // Calculate total votes for display
        $totalVotes = array_sum(array_column($poll['options'], 'votes'));
        $poll['total_votes'] = $totalVotes;

        // Check if user has already voted (if authenticated)
        $hasVoted = false;
        if ($this->getUser()) {
            $hasVoted = $this->pollRepository->hasUserVoted($this->getUser()['id'], $poll['id']);
        }

        // --- NEW LOGIC ---
        // Decide which template to use based on the number of options.
        $templateName = 'poll/show_multiple_options.html.twig';
        if (count($poll['options']) === 2) {
            $templateName = 'poll/show_two_options.html.twig';
        }

        return $this->renderWithSession($templateName, [
            'poll' => $poll,
            'has_voted' => $hasVoted
        ]);
    }

    public function handleVote(array $vars): void
    {
        // Validation logic here (is poll active? are options valid? etc.)
        $slug = $vars['slug'];
        $user = $this->getUser();

        // Get the poll
        $poll = $this->pollRepository->findBySlug($slug);
        if ($poll === null) {
            $this->response->status(404);
            $this->json(['success' => false, 'error' => 'Poll not found'], 404);
            return;
        }

        // Get vote data from request
        $optionIds = [];

        if ($poll['poll_type'] === 'single_choice') {
            $optionId = (int)$this->getPost('option_id');
            if (!$optionId) {
                $this->json(['success' => false, 'error' => 'Please select an option'], 400);
                return;
            }
            $optionIds = [$optionId];
        } else {
            // Multiple choice
            $optionIds = $this->getPost('option_ids') ?: [];
            if (empty($optionIds)) {
                $this->json(['success' => false, 'error' => 'Please select at least one option'], 400);
                return;
            }
            $optionIds = array_map('intval', $optionIds);
        }

        // Validate option belongs to this poll
        $validOptionIds = array_column($poll['options'], 'id');
        foreach ($optionIds as $oid) {
            if (!in_array($oid, $validOptionIds)) {
                $this->json(['success' => false, 'error' => 'Invalid option selected'], 400);
                return;
            }
        }

        // Check if user already voted
        if ($this->pollRepository->hasUserVoted($user['id'], $poll['id'])) {
            $this->json(['success' => false, 'error' => 'You have already voted in this poll'], 400);
            return;
        }

        // Dispatch to Task Worker for processing
        $taskData = [
            'type' => 'process_vote',
            'user_id' => $user['id'],
            'poll_id' => $poll['id'],
            'option_ids' => $optionIds, // Handle single option for now
            'poll_slug' => $slug
        ];

        // Dispatch the database work to a background task worker
        $taskId = $this->server->task($taskData);
        getLogger()->info("Vote task dispatched", ['task_id' => $taskId, 'user_id' => $user['id'], 'poll_slug' => $slug]);

        $this->json(['success' => true, 'message' => 'Vote received for processing.']);
    }
}
