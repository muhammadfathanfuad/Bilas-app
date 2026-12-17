<?php

declare(strict_types=1);

namespace App\Contracts;

interface AuthenticatableInterface
{
    public function getId(): int;
    public function getEmail(): string;
    public function getRole(): string;
    public function getLabelPeran(): string;
    public function hasPermission(string $permission): bool;
}