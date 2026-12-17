<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\Layanan;

interface PricingStrategyInterface
{
    /**
     * Menghitung rincian biaya berdasarkan layanan, kuantitas, dan opsi tambahan.
     *
     * @param array<int, array{id:int, nama:string, tipe_biaya:string, nilai:float}> $opsiTambahan
     * @return array{harga_dasar:float, biaya_tambahan:float, total_biaya:float, rincian_opsi:array<int, array{opsi_id:int, nominal:float}>}
     */
    public function calculate(Layanan $layanan, float $kuantitas, array $opsiTambahan = []): array;
}