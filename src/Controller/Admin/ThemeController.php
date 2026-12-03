<?php

declare(strict_types=1);

namespace CraftShop\Controller\Admin;

use CraftShop\App\Response;
use CraftShop\Controller\Controller;
use CraftShop\Shop\ThemeSettings;

/**
 * Theme editor: form on the left, shop preview in an iframe on the right.
 * Every form change goes to preview(), which returns CSS variables computed in PHP,
 * and jQuery passes them to the preview with postMessage. Nothing is saved until "Save".
 */
final class ThemeController extends Controller
{
    public function edit(): Response
    {
        $this->requireAdmin();
        return $this->render('admin/theme', [
            'title' => 'Shop theme',
            'old' => $this->app->theme->all(),
            'errors' => [],
        ], 'admin');
    }

    public function preview(): Response
    {
        $this->requireAdmin();
        [$theme, $errors] = ThemeSettings::validate($this->request->allInput());
        return Response::json([
            'ok' => !$errors,
            'errors' => $errors,
            'css' => ThemeSettings::cssVariables($theme),
            'texts' => [
                'shop_name' => $theme['shop_name'],
                'tagline' => $theme['tagline'],
                'hero_title' => $theme['hero_title'],
                'hero_text' => $theme['hero_text'],
            ],
        ]);
    }

    public function save(): Response
    {
        $this->requireAdmin();
        $input = $this->request->allInput();
        [$theme, $errors] = ThemeSettings::validate($input);

        if ($errors) {
            if ($this->request->isAjax()) {
                return Response::json(['ok' => false, 'errors' => $errors, 'error' => 'Fix the marked fields.'], 422);
            }
            return $this->render('admin/theme', ['title' => 'Shop theme', 'old' => $input, 'errors' => $errors], 'admin', 422);
        }

        $this->app->theme->save($theme);
        if ($this->request->isAjax()) {
            return Response::json(['ok' => true, 'message' => 'Shop theme saved.']);
        }
        $this->flash('success', 'Shop theme saved.');
        return Response::redirect('/admin/theme');
    }
}
