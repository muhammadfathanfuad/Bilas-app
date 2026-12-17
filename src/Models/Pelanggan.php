<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\AbstractUser;
use InvalidArgumentException;

final class Pelanggan extends AbstractUser
{
    private string $noTelepon;
    private ?string $alamat;

    public function __construct(
        int $id,
        string $nama,
        string $email,
        string $noTelepon = '',
        ?string $alamat = null,
        bool $aktif = true
    ) {
        parent::__construct($id, $nama, $email, $aktif);
        $this->noTelepon = trim($noTelepon);
        $this->alamat = $alamat !== null ? trim($alamat) : null;
    }

    public function getRole(): string
    {
        return 'pelanggan';
    }

    public function getLabelPeran(): string
    {
        return 'Pelanggan';
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, ['tracking.view'], true);
    }

    public function getNoTelepon(): string
    {
        return $this->noTelepon;
    }

    public function setNoTelepon(string $noTelepon): void
    {
        $clean = trim($noTelepon);
        if ($clean === '') {
            throw new InvalidArgumentException('Nomor telepon wajib diisi.');
        }
        $this->noTelepon = $clean;
    }

    public function getAlamat(): ?string
    {
        return $this->alamat;
    }
}