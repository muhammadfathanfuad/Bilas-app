<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if ($this->auth->currentUser() !== null) {
            $this->redirect('/dashboard');
        }

        $this->render('auth/login', ['title' => 'Masuk'], 'auth');
    }

    public function login(): void
    {
        $this->verifyCsrf();

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $this->setFlash('error', 'Email dan kata sandi wajib diisi.');
            $this->redirect('/login');
        }

        $user = $this->auth->attempt($email, $password);
        if (!$user) {
            $this->setFlash('error', 'Email atau kata sandi tidak sesuai.');
            $this->redirect('/login');
        }

        if ($user->getRole() === 'pelanggan') {
            $this->redirect('/lacak');
        }

        $this->setFlash('success', 'Selamat datang kembali, ' . $user->getNama() . '.');
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        $this->auth->logout();
        $this->setFlash('success', 'Anda telah keluar dari sistem.');
        $this->redirect('/login');
    }
}