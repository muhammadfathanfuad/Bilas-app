<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

final class Pesanan
{
    public const STATUS_FLOW = [
        'diterima'     => 'Diterima',
        'dicuci'       => 'Dicuci',
        'disetrika'    => 'Disetrika',
        'siap_diambil' => 'Siap Diambil',
        'selesai'      => 'Selesai',
    ];

    public static function getLabelStatus(string $status): string
    {
        return self::STATUS_FLOW[$status] ?? ucfirst($status);
    }

    public static function getNextStatus(string $currentStatus): ?string
    {
        $keys = array_keys(self::STATUS_FLOW);
        $index = array_search($currentStatus, $keys, true);

        if ($index === false || $index >= count($keys) - 1) {
            return null;
        }

        return $keys[$index + 1];
    }

    public static function isValidTransition(string $from, string $to): bool
    {
        $keys = array_keys(self::STATUS_FLOW);
        $fromIndex = array_search($from, $keys, true);
        $toIndex = array_search($to, $keys, true);

        if ($fromIndex === false || $toIndex === false) {
            return false;
        }

        // Hanya boleh maju ke tahap berikutnya (urutan linear operasional)
        return $toIndex === $fromIndex + 1;
    }

    public static function assertValidKuantitas(float $kuantitas): void
    {
        if ($kuantitas <= 0) {
            throw new InvalidArgumentException('Berat atau jumlah pakaian harus lebih dari 0.');
        }
    }
}