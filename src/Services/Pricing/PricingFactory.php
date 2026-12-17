<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Contracts\PricingStrategyInterface;
use InvalidArgumentException;

final class PricingFactory
{
    public static function make(string $tipeLayanan): PricingStrategyInterface
    {
        return match ($tipeLayanan) {
            'kiloan' => new KiloanPricing(),
            'satuan' => new SatuanPricing(),
            default  => throw new InvalidArgumentException("Strategi harga untuk tipe '{$tipeLayanan}' tidak ditemukan."),
        };
    }
}