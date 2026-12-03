<?php

declare(strict_types=1);

namespace CraftShop\Controller;

use CraftShop\App\HttpException;
use CraftShop\App\Response;
use CraftShop\Shop\CheckoutForm;

final class CheckoutController extends Controller
{
    public function form(): Response
    {
        $lines = $this->app->cart->lines();
        if (!$lines) {
            $this->flash('info', 'Your cart is empty. Add something before checking out.');
            return Response::redirect('/cart');
        }
        return $this->page($lines, ['shipping_method' => 'parcel_locker', 'payment_method' => 'online'], []);
    }

    public function submit(): Response
    {
        $lines = $this->app->cart->lines();
        if (!$lines) {
            return Response::redirect('/cart');
        }

        [$data, $errors] = CheckoutForm::validate($this->request->allInput());
        if ($errors) {
            // The form comes back with the typed values and errors next to the fields.
            return $this->page($lines, $data + ['terms' => $this->request->input('terms')], $errors, 422);
        }

        try {
            $order = $this->app->orders->place($data, $lines);
        } catch (\DomainException $e) {
            $this->flash('error', $e->getMessage());
            return Response::redirect('/cart');
        }

        $this->app->cart->clear();
        $_SESSION['last_order'] = $order['number'];
        return Response::redirect('/order/' . $order['number']);
    }

    public function thanks(string $number): Response
    {
        // Only the person who placed the order in this session can see the thank-you page.
        if (($_SESSION['last_order'] ?? null) !== $number) {
            throw HttpException::notFound();
        }
        $order = $this->app->orders->findByNumber($number) ?? throw HttpException::notFound();
        return $this->render('shop/thanks', ['title' => 'Thank you for your order', 'order' => $order]);
    }

    private function page(array $lines, array $old, array $errors, int $status = 200): Response
    {
        return $this->render('shop/checkout', [
            'title' => 'Checkout',
            'lines' => $lines,
            'itemsTotal' => $this->app->cart->itemsTotal($lines),
            'old' => $old,
            'errors' => $errors,
        ], 'shop', $status);
    }
}
