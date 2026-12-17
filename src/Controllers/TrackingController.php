<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\PesananRepository;

final class TrackingController extends Controller
{
    public function index(): void
    {
        $kodeNota = trim((string) ($_GET['kode'] ?? ''));
        $pesanan = null;
        $riwayat = [];
        $opsi = [];
        $tidakDitemukan = false;

        if ($kodeNota !== '') {
            $repo = new PesananRepository();
            $pesanan = $repo->findByKodeNota($kodeNota);

            if ($pesanan) {
                $riwayat = $repo->getRiwayatStatus((int) $pesanan['id']);
                $opsi = $repo->getOpsiPesanan((int) $pesanan['id']);
            } else {
                $tidakDitemukan = true;
            }
        }

        $this->render('tracking/index', [
            'title'          => 'Lacak Status Pesanan',
            'kodeNota'       => $kodeNota,
            'pesanan'        => $pesanan,
            'riwayat'        => $riwayat,
            'opsi'           => $opsi,
            'tidakDitemukan' => $tidakDitemukan,
        ], 'public');
    }
}