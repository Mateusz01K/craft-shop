<?php

declare(strict_types=1);

namespace CraftShop\Controller\Admin;

use CraftShop\App\Response;
use CraftShop\Controller\Controller;

final class AuthController extends Controller
{
    public function form(): Response
    {
        if (!empty($_SESSION['admin'])) {
            return Response::redirect('/admin');
        }
        return $this->render('admin/login', ['title' => 'Sign in', 'error' => null], 'bare');
    }

    public function login(): Response
    {
        $password = (string) $this->request->input('password');
        if (!hash_equals((string) $this->app->config['admin_password'], $password)) {
            usleep(400_000); // slows down password guessing
            return $this->render('admin/login', ['title' => 'Sign in', 'error' => 'Wrong password.'], 'bare', 422);
        }
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        return Response::redirect('/admin');
    }

    public function logout(): Response
    {
        unset($_SESSION['admin']);
        session_regenerate_id(true);
        return Response::redirect('/admin/login');
    }
}
