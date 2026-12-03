<?php

declare(strict_types=1);

namespace CraftShop\App;

use CraftShop\Shop\Cart;
use CraftShop\Shop\OrderRepository;
use CraftShop\Shop\ProductRepository;
use CraftShop\Shop\ThemeSettings;

/**
 * Wires the app together (config, database, views, shop services) and handles one request.
 */
final class App
{
    public readonly View $view;
    public readonly ProductRepository $products;
    public readonly OrderRepository $orders;
    public readonly ThemeSettings $theme;
    public readonly Cart $cart;

    /** Matched route for the developer bar, e.g. "GET /product/{slug} → ShopController::product". */
    public string $routeInfo = '';

    /** @param array<string, mixed> $config */
    public function __construct(
        public readonly array $config,
        public readonly Database $db,
        private readonly Router $router,
        array &$session,
    ) {
        $this->products = new ProductRepository($db);
        $this->orders = new OrderRepository($db);
        $this->theme = new ThemeSettings($db);
        $this->cart = new Cart($session, $this->products);
        $this->view = new View(ROOT . '/views', [
            'theme' => $this->theme->all(),
            'cartCount' => $this->cart->count(),
            'dev' => $config['debug'] ? $this : null,
        ]);
    }

    public function handle(Request $request): Response
    {
        $match = $this->router->match($request->method, $request->path);
        if ($match === null) {
            $status = $this->router->hasPath($request->path) ? 405 : 404;
            return $this->error($request, $status, $status === 405 ? 'This method is not allowed here.' : 'Page not found.');
        }

        [$class, $method] = $match['handler'];
        $this->routeInfo = $request->method . ' ' . $match['pattern'] . ' → '
            . substr((string) strrchr('\\' . $class, '\\'), 1) . '::' . $method;

        if ($request->method === 'POST' && !Csrf::check($request->csrfToken())) {
            return $this->error($request, 419, 'The form has expired. Refresh the page and try again.');
        }

        try {
            $controller = new $class($this, $request);
            return $controller->$method(...$match['params']);
        } catch (HttpException $e) {
            if ($e->location !== null) {
                return $request->isAjax()
                    ? Response::json(['ok' => false, 'error' => 'Your session has expired. Please sign in again.', 'redirect' => $e->location], 401)
                    : Response::redirect($e->location);
            }
            return $this->error($request, $e->status, $e->getMessage());
        }
    }

    private function error(Request $request, int $status, string $message): Response
    {
        if ($request->isAjax()) {
            return Response::json(['ok' => false, 'error' => $message], $status);
        }
        $layout = str_starts_with($request->path, '/admin') && !empty($_SESSION['admin']) ? 'admin' : 'shop';
        return Response::html(
            $this->view->render('shop/error', ['status' => $status, 'message' => $message, 'title' => 'Error ' . $status], $layout),
            $status
        );
    }
}
