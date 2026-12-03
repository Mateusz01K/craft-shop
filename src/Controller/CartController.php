<?php

declare(strict_types=1);

namespace CraftShop\Controller;

use CraftShop\App\Response;
use CraftShop\Shop\Shipping;

/**
 * Cart. Every action works in two ways: as a plain form (redirect)
 * and as AJAX from jQuery (JSON with HTML already rendered in PHP).
 */
final class CartController extends Controller
{
    public function show(): Response
    {
        return $this->render('shop/cart', ['title' => 'Cart'] + $this->summary());
    }

    /** Content of the cart drawer, loaded when it is first opened. */
    public function drawer(): Response
    {
        return Response::json(['ok' => true] + $this->fragments());
    }

    public function add(): Response
    {
        $variant = $this->request->input('variant');
        try {
            $added = $this->app->cart->add(
                (int) $this->request->input('product_id'),
                max(1, (int) $this->request->input('qty', '1')),
                $variant === '' ? null : (string) $variant,
            );
        } catch (\DomainException $e) {
            return $this->failure($e->getMessage());
        }

        $requested = max(1, (int) $this->request->input('qty', '1'));
        $message = $added < $requested
            ? "Added $added pcs. That is all we have in stock."
            : 'Added to cart.';
        return $this->success($message);
    }

    public function update(): Response
    {
        try {
            $this->app->cart->update((string) $this->request->input('key'), (int) $this->request->input('qty'));
        } catch (\DomainException $e) {
            return $this->failure($e->getMessage());
        }
        return $this->success('Quantity updated.');
    }

    public function remove(): Response
    {
        $this->app->cart->remove((string) $this->request->input('key'));
        return $this->success('Removed from cart.');
    }

    private function success(string $message): Response
    {
        if (!$this->request->isAjax()) {
            $this->flash('success', $message);
            return Response::redirect('/cart');
        }
        return Response::json(['ok' => true, 'message' => $message] + $this->fragments());
    }

    private function failure(string $message): Response
    {
        if (!$this->request->isAjax()) {
            $this->flash('error', $message);
            // Go back to the previous page, but only inside the shop (the path from Referer only).
            $back = parse_url($this->request->header('Referer') ?? '', PHP_URL_PATH);
            return Response::redirect(is_string($back) && str_starts_with($back, '/') ? $back : '/cart');
        }
        return Response::json(['ok' => false, 'error' => $message], 422);
    }

    /** Drawer and cart page HTML after a change. jQuery swaps whichever fragment is on the page. */
    private function fragments(): array
    {
        $summary = $this->summary();
        return [
            'count' => $this->app->cart->count(),
            'drawer' => $this->partial('shop/_cart-drawer', $summary),
            'page' => $this->partial('shop/_cart-content', $summary),
        ];
    }

    /** @return array{lines: list<array<string, mixed>>, itemsTotal: int, missingForFree: int} */
    private function summary(): array
    {
        $lines = $this->app->cart->lines();
        $itemsTotal = $this->app->cart->itemsTotal($lines);
        return [
            'lines' => $lines,
            'itemsTotal' => $itemsTotal,
            'missingForFree' => Shipping::missingForFree($itemsTotal),
        ];
    }
}
