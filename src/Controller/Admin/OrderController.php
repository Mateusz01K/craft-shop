<?php

declare(strict_types=1);

namespace CraftShop\Controller\Admin;

use CraftShop\App\HttpException;
use CraftShop\App\Response;
use CraftShop\Controller\Controller;
use CraftShop\Shop\OrderRepository;

final class OrderController extends Controller
{
    public function index(): Response
    {
        $this->requireAdmin();
        $status = $this->request->query('status');
        $q = $this->request->query('q');
        return $this->render('admin/orders', [
            'title' => 'Orders',
            'status' => isset(OrderRepository::STATUSES[$status]) ? $status : '',
            'q' => $q,
            'orders' => $this->app->orders->list($status ?: null, $q),
        ], 'admin');
    }

    public function show(string $id): Response
    {
        $this->requireAdmin();
        $order = $this->app->orders->find($this->intParam($id)) ?? throw HttpException::notFound('Order not found.');
        return $this->render('admin/order', ['title' => 'Order ' . $order['number'], 'order' => $order], 'admin');
    }

    /** Status change from the list (select + jQuery) or from the order page (plain form). */
    public function status(string $id): Response
    {
        $this->requireAdmin();
        $orderId = $this->intParam($id);
        $status = (string) $this->request->input('status');
        try {
            $this->app->orders->updateStatus($orderId, $status);
        } catch (\DomainException $e) {
            if ($this->request->isAjax()) {
                return Response::json(['ok' => false, 'error' => $e->getMessage()], 422);
            }
            $this->flash('error', $e->getMessage());
            return Response::redirect('/admin/orders/' . $orderId);
        }

        $label = OrderRepository::STATUSES[$status];
        if ($this->request->isAjax()) {
            return Response::json(['ok' => true, 'status' => $status, 'label' => $label]);
        }
        $this->flash('success', 'Status changed to: ' . $label . '.');
        return Response::redirect('/admin/orders/' . $orderId);
    }
}
