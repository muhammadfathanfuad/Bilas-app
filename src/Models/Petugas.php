<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractUser;

final class Petugas extends AbstractUser
{
    private const PERMISSIONS = [
        'dashboard.view',
        'pelanggan.view',
        'pelanggan.create',
        'layanan.view',
        'pesanan.view',
        'pesanan.create',
        'pesanan.update_status',
    ];

    public function getRole(): string
    {
        return 'petugas';
    }

    public function getLabelPeran(): string
    {
        return 'Petugas Operasional';
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, self::PERMISSIONS, true);
    }
}