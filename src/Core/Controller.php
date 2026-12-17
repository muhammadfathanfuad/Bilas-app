<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\AuthService;

abstract class Controller
{
    protected AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    protected function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $data['currentUser'] = $this->auth->currentUser();
        $data['flash'] = $this->pullFlash();
        $data['csrfToken'] = $this->csrfToken();

        extract($data, EXTR_SKIP);

        $viewFile = dirname(__DIR__) . "/Views/{$view}.php";
        if (!is_file($viewFile)) {
            http_response_code(500);
            echo "View tidak ditemukan: {$view}";
            return;
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout === '') {
            echo $content;
            return;
        }

        $layoutFile = dirname(__DIR__) . "/Views/layouts/{$layout}.php";
        require $layoutFile;
    }

    protected function redirect(string $path): void
    {
        header("Location: {$path}");
        exit;
    }

    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['csrf_token'];
    }

    protected function verifyCsrf(): void
    {
        $token = (string) ($_POST['_csrf'] ?? '');
        if (!hash_equals($this->csrfToken(), $token)) {
            http_response_code(419);
            exit('Sesi formulir tidak valid. Silakan muat ulang halaman.');
        }
    }

    protected function requireAuth(): AbstractUser
    {
        $user = $this->auth->currentUser();
        if (!$user) {
            $this->setFlash('error', 'Silakan masuk terlebih dahulu.');
            $this->redirect('/login');
        }
        return $user;
    }

    protected function requirePermission(string $permission): AbstractUser
    {
        $user = $this->requireAuth();
        if (!$user->hasPermission($permission)) {
            http_response_code(403);
            exit('Akses ditolak: Anda tidak memiliki izin untuk aksi ini.');
        }
        return $user;
    }
}