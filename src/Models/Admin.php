<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractUser;

final class Admin extends AbstractUser
{
    public function getRole(): string
    {
        return 'admin';
    }

    public function getLabelPeran(): string
    {
        return 'Admin Laundry';
    }

    public function hasPermission(string $permission): bool
    {
        return true; // Akses penuh manajemen pelanggan, layanan, pesanan, dan status
    }
}