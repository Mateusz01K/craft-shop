<?php

declare(strict_types=1);

namespace CraftShop\Controller\Admin;

use CraftShop\App\Response;
use CraftShop\Controller\Controller;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        $this->requireAdmin();

        $lowStock = array_filter(
            $this->app->products->search(['sort' => 'featured']),
            static fn (array $p) => $p['stock'] < 5
        );
        usort($lowStock, static fn (array $a, array $b) => $a['stock'] <=> $b['stock']);

        return $this->render('admin/dashboard', [
            'title' => 'Dashboard',
            'stats' => $this->app->orders->stats(),
            'latest' => array_slice($this->app->orders->list(), 0, 5),
            'lowStock' => array_slice($lowStock, 0, 5),
        ], 'admin');
    }
}
