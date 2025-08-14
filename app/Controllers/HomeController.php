<?php

namespace App\Controllers;

class HomeController extends BaseController
{

    public function index()
    {
        //Render a Twig template instead of returning raw HTML
        return $this->render('home/index.html.twig', [
            'appName' => 'Real-Time Polling App'
        ]);
    }

    public function showPoll(array $vars): string
    {
        $pollId = $vars['id'];

        // Render the poll view, passing the poll ID to the template
        return $this->render('poll/show.html.twig', [
            'pollId' => $pollId
        ]);
    }
}
