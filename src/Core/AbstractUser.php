<?php

declare(strict_types=1);

namespace App\Core;

use App\Contracts\AuthenticatableInterface;
use InvalidArgumentException;

abstract class AbstractUser implements AuthenticatableInterface
{
    protected int $id;
    protected string $nama;
    protected string $email;
    protected bool $aktif;

    public function __construct(int $id, string $nama, string $email, bool $aktif = true)
    {
        if (trim($nama) === '') {
            throw new InvalidArgumentException('Nama pengguna tidak boleh kosong.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Format email tidak valid.');
        }

        $this->id = $id;
        $this->nama = trim($nama);
        $this->email = strtolower(trim($email));
        $this->aktif = $aktif;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function isAktif(): bool
    {
        return $this->aktif;
    }

    /**
     * Setiap subclass wajib menentukan peran dan izin aksesnya sendiri.
     */
    abstract public function getRole(): string;
    abstract public function getLabelPeran(): string;
    abstract public function hasPermission(string $permission): bool;
}