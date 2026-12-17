<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Contracts\PricingStrategyInterface;
use App\Models\Layanan;
use InvalidArgumentException;

final class SatuanPricing implements PricingStrategyInterface
{
    public function calculate(Layanan $layanan, float $kuantitas, array $opsiTambahan = []): array
    {
        $jumlahItem = (int) ceil($kuantitas);
        if ($jumlahItem <= 0) {
            throw new InvalidArgumentException('Jumlah item (pcs) harus minimal 1.');
        }

        $hargaDasar = round($jumlahItem * $layanan->getHargaSatuan(), 2);

        $biayaTambahan = 0.0;
        $rincianOpsi = [];

        foreach ($opsiTambahan as $opsi) {
            $nilai = (float) $opsi['nilai'];
            $nominal = ($opsi['tipe_biaya'] === 'persentase')
                ? round($hargaDasar * ($nilai / 100), 2)
                : round($nilai, 2);

            $biayaTambahan += $nominal;
            $rincianOpsi[] = [
                'opsi_id' => (int) $opsi['id'],
                'nominal' => $nominal,
            ];
        }

        return [
            'harga_dasar'    => $hargaDasar,
            'biaya_tambahan' => round($biayaTambahan, 2),
            'total_biaya'    => round($hargaDasar + $biayaTambahan, 2),
            'rincian_opsi'   => $rincianOpsi,
        ];
    }
}