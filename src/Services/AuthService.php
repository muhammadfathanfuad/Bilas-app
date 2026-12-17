<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AbstractUser;
use App\Models\Admin;
use App\Models\Pelanggan;
use App\Models\Petugas;
use App\Repositories\UserRepository;

final class AuthService
{
    private UserRepository $userRepo;

    public function __construct(?UserRepository $userRepo = null)
    {
        $this->userRepo = $userRepo ?? new UserRepository();
    }

    public function attempt(string $email, string $password): ?AbstractUser
    {
        $row = $this->userRepo->findByEmail(strtolower(trim($email)));
        if (!$row || !(bool) $row['aktif']) {
            return null;
        }

        if (!password_verify($password, (string) $row['password_hash'])) {
            return null;
        }

        $user = $this->hydrateUser($row);
        $this->storeSession($user);

        return $user;
    }

    public function currentUser(): ?AbstractUser
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $row = $this->userRepo->findById((int) $_SESSION['user_id']);
        if (!$row || !(bool) $row['aktif']) {
            $this->logout();
            return null;
        }

        return $this->hydrateUser($row);
    }

    public function logout(): void
    {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_nama']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    private function hydrateUser(array $row): AbstractUser
    {
        return match ($row['role']) {
            'admin'   => new Admin((int) $row['id'], (string) $row['nama'], (string) $row['email'], (bool) $row['aktif']),
            'petugas' => new Petugas((int) $row['id'], (string) $row['nama'], (string) $row['email'], (bool) $row['aktif']),
            default   => new Pelanggan((int) $row['id'], (string) $row['nama'], (string) $row['email'], '', null, (bool) $row['aktif']),
        };
    }

    private function storeSession(AbstractUser $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_role'] = $user->getRole();
        $_SESSION['user_nama'] = $user->getNama();
    }
}