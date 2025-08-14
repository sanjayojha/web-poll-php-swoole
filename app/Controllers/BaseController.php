<?php

declare(strict_types=1);

namespace App\Controllers;

use Swoole\WebSocket\Server;
use Swoole\Http\Request;
use Swoole\Http\Response;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

abstract class BaseController
{
    protected Environment $twig;
    protected ?Request $request = null;
    protected ?Response $response = null;
    protected ?Server $server = null;

    public function __construct(Request $request, Response $response, Server $server)
    {
        $this->request = $request;
        $this->response = $response;
        $this->server = $server;

        // Define the path to your view templates
        $loader = new FilesystemLoader(__DIR__ . '/../Views');

        // Create the Twig environment. 
        // For production, you'd set a cache directory: 'cache' => '/path/to/cache'
        $this->twig = new Environment($loader, [
            'cache' => false,
            'debug' => true,
        ]);
    }


    /**
     * Helper function to render a Twig template.
     */
    protected function render(string $template, array $data = []): string
    {
        return $this->twig->render($template, $data);
    }

    /**
     * Redirect to URL
     */
    protected function redirect(string $url, int $status = 302): void
    {
        $this->response->status($status);
        $this->response->header('Location', $url);
        $this->response->end();
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $status = 200): void
    {
        $this->response->status($status);
        $this->response->header('Content-Type', 'application/json');
        $this->response->end(json_encode($data));
    }

    /**
     * Set cookie
     */
    protected function setCookie(string $name, string $value, int $expires = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httpOnly = true): void
    {
        $this->response->cookie($name, $value, $expires, $path, $domain, $secure, $httpOnly);
    }

    /**
     * Get POST data
     */
    protected function getPost(?string $key = null)
    {
        if ($key === null) {
            return $this->request->post ?? [];
        }
        return $this->request->post[$key] ?? null;
    }

    /**
     * Get GET data
     */
    protected function getGet(?string $key = null)
    {
        if ($key === null) {
            return $this->request->get ?? [];
        }
        return $this->request->get[$key] ?? null;
    }
}
