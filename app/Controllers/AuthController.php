<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\{Auth, View};

final class AuthController
{
    public function loginForm(): void
    {
        if (Auth::check()) redirect('/');
        View::render('auth/login', ['title' => 'Sign in'], '');
    }

    public function login(): void
    {
        $ip = client_ip();
        if (Auth::throttled($ip)) { flash('Too many attempts. Try again in 15 minutes.', 'error'); redirect('/login'); }
        if (Auth::attempt((string)input('email', ''), (string)($_POST['password'] ?? ''), $ip)) {
            $to = $_SESSION['intended'] ?? '/';
            unset($_SESSION['intended']);
            redirect(str_starts_with($to, '/') && !str_starts_with($to, '//') ? $to : '/');
        }
        flash('Email or password is incorrect.', 'error');
        redirect('/login');
    }

    public function logout(): void { Auth::logout(); redirect('/login'); }
}
