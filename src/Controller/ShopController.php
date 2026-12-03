<?php

declare(strict_types=1);

namespace CraftShop\Controller;

use CraftShop\App\HttpException;
use CraftShop\App\Response;
use CraftShop\Shop\ProductFeed;
use CraftShop\Shop\ProductImage;
use CraftShop\Shop\ProductRepository;

final class ShopController extends Controller
{
    public function index(): Response
    {
        return $this->listing(null);
    }

    public function category(string $slug): Response
    {
        return $this->listing($slug);
    }

    /**
     * Product list. Filters live in the URL (?q=&sort=&in_stock=1&on_sale=1), so they work without JavaScript,
     * and jQuery only fetches the product grid without reloading the page.
     */
    private function listing(?string $categorySlug): Response
    {
        $category = null;
        if ($categorySlug !== null) {
            $category = $this->app->products->category($categorySlug) ?? throw HttpException::notFound('Category not found.');
        }

        $sort = $this->request->query('sort', 'featured');
        $filters = [
            'q' => mb_substr($this->request->query('q'), 0, 60),
            'sort' => isset(ProductRepository::SORTS[$sort]) ? $sort : 'featured',
            'in_stock' => $this->request->query('in_stock') === '1',
            'on_sale' => $this->request->query('on_sale') === '1',
        ];
        $products = $this->app->products->search([
            'category' => $categorySlug,
            'q' => $filters['q'],
            'sort' => $filters['sort'],
            'available' => $filters['in_stock'],
            'promo' => $filters['on_sale'],
        ]);

        $grid = ['products' => $products, 'filters' => $filters];
        if ($this->request->isAjax()) {
            return Response::json([
                'ok' => true,
                'count' => count($products),
                'html' => $this->partial('shop/_product-grid', $grid),
            ]);
        }

        return $this->render('shop/index', $grid + [
            'title' => $category['name'] ?? null,
            'category' => $category,
            'categories' => $this->app->products->categories(),
            'basePath' => $category ? '/category/' . $category['slug'] : '/',
        ]);
    }

    public function product(string $slug): Response
    {
        $product = $this->app->products->findBySlug($slug) ?? throw HttpException::notFound('This product is not in the shop.');

        $related = array_filter(
            $this->app->products->search(['category' => $product['category_slug'], 'available' => true]),
            static fn (array $p) => $p['id'] !== $product['id']
        );

        return $this->render('shop/product', [
            'title' => $product['name'],
            'product' => $product,
            'related' => array_slice(array_values($related), 0, 3),
        ]);
    }

    public function image(string $id): Response
    {
        $product = $this->app->products->find($this->intParam($id)) ?? throw HttpException::notFound();
        return Response::file(ProductImage::svg($product), 'image/svg+xml', 3600);
    }

    public function feed(): Response
    {
        $xml = ProductFeed::xml($this->app->products->search(['sort' => 'newest']), $this->app->config['base_url']);
        return Response::file($xml, 'application/xml; charset=utf-8');
    }
}
