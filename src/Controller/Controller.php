<?php

declare(strict_types=1);

namespace CraftShop\Controller;

use CraftShop\App\App;
use CraftShop\App\HttpException;
use CraftShop\App\Request;
use CraftShop\App\Response;

abstract class Controller
{
    public function __construct(protected readonly App $app, protected readonly Request $request)
    {
    }

    /** @param array<string, mixed> $vars */
    protected function render(string $view, array $vars = [], string $layout = 'shop', int $status = 200): Response
    {
        return Response::html($this->app->view->render($view, $vars, $layout), $status);
    }

    /** @param array<string, mixed> $vars */
    protected function partial(string $view, array $vars = []): string
    {
        return $this->app->view->partial($view, $vars);
    }

    /** Message shown once, after a redirect (the POST → redirect → GET pattern). */
    protected function flash(string $type, string $text): void
    {
        $_SESSION['flash'] = ['type' => $type, 'text' => $text];
    }

    protected function requireAdmin(): void
    {
        if (empty($_SESSION['admin'])) {
            throw HttpException::redirect('/admin/login');
        }
    }

    protected function intParam(string $value): int
    {
        if (!ctype_digit($value)) {
            throw HttpException::notFound();
        }
        return (int) $value;
    }
}
