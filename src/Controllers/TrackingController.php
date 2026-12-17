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
                if (($_GET['from'] ?? '') === 'scan') {
                    $scanFile = sys_get_temp_dir() . '/bilas_last_qr_scan.json';
                    @file_put_contents($scanFile, json_encode([
                        'id'         => (int) $pesanan['id'],
                        'kode_nota'  => (string) $pesanan['kode_nota'],
                        'scanned_at' => microtime(true),
                    ]));
                }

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