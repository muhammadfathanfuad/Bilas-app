<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Layanan;
use App\Models\Pesanan;
use App\Repositories\LayananRepository;
use App\Repositories\PelangganRepository;
use App\Repositories\PesananRepository;
use App\Services\Pricing\PricingFactory;
use App\Services\WhatsAppService;
use Throwable;

final class PesananController extends Controller
{
    private PesananRepository $pesananRepo;
    private LayananRepository $layananRepo;
    private PelangganRepository $pelangganRepo;

    public function __construct()
    {
        parent::__construct();
        $this->pesananRepo = new PesananRepository();
        $this->layananRepo = new LayananRepository();
        $this->pelangganRepo = new PelangganRepository();
    }

    public function index(): void
    {
        $this->requirePermission('pesanan.view');

        $status = trim((string) ($_GET['status'] ?? ''));
        $keyword = trim((string) ($_GET['q'] ?? ''));

        $this->render('pesanan/index', [
            'title'   => 'Daftar Pesanan',
            'pesanan' => $this->pesananRepo->all($status, $keyword),
            'status'  => $status,
            'keyword' => $keyword,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('pesanan.create');

        $this->render('pesanan/create', [
            'title'               => 'Catat Pesanan Baru',
            'pelanggan'           => $this->pelangganRepo->all(),
            'layanan'             => $this->layananRepo->all(true),
            'opsi'                => $this->layananRepo->getOpsiAktif(),
            'selectedPelangganId' => (int) ($_GET['pelanggan_id'] ?? 0),
        ]);
    }

    public function store(): void
    {
        $user = $this->requirePermission('pesanan.create');
        $this->verifyCsrf();

        $pelangganId = (int) ($_POST['pelanggan_id'] ?? 0);
        $layananId = (int) ($_POST['layanan_id'] ?? 0);
        $kuantitas = (float) ($_POST['kuantitas'] ?? 0);
        $opsiIds = isset($_POST['opsi_ids']) && is_array($_POST['opsi_ids']) ? $_POST['opsi_ids'] : [];

        $layananRow = $this->layananRepo->find($layananId);
        if ($pelangganId <= 0 || !$layananRow) {
            $this->setFlash('error', 'Pelanggan dan layanan wajib dipilih.');
            $this->redirect('/pesanan/tambah');
        }

        try {
            Pesanan::assertValidKuantitas($kuantitas);

            // Polymorphism: PricingFactory memilih KiloanPricing atau SatuanPricing otomatis
            $layananEntity = Layanan::fromArray($layananRow);
            $opsiDipilih = $this->layananRepo->getOpsiByIds($opsiIds);
            $strategy = PricingFactory::make($layananEntity->getTipe());
            $hasilHitung = $strategy->calculate($layananEntity, $kuantitas, $opsiDipilih);

            $pesananId = $this->pesananRepo->createWithDetails(
                [
                    'pelanggan_id'   => $pelangganId,
                    'layanan_id'     => $layananId,
                    'kuantitas'      => $kuantitas,
                    'harga_dasar'    => $hasilHitung['harga_dasar'],
                    'biaya_tambahan' => $hasilHitung['biaya_tambahan'],
                    'total_biaya'    => $hasilHitung['total_biaya'],
                    'status_bayar'   => (string) ($_POST['status_bayar'] ?? 'belum_lunas'),
                    'catatan'        => (string) ($_POST['catatan'] ?? ''),
                ],
                $hasilHitung['rincian_opsi'],
                $layananEntity->getEstimasiJam(),
                $user->getId()
            );

            $flashMsg = 'Pesanan berhasil dicatat dan biaya telah dihitung otomatis.';
            $pesananBaru = $this->pesananRepo->findById($pesananId);
            if ($pesananBaru) {
                $opsiPesanan = $this->pesananRepo->getOpsiPesanan($pesananId);
                $wa = new WhatsAppService();
                if ($wa->isEnabled()) {
                    $waResult = $wa->sendOrderCreatedNotification($pesananBaru, $opsiPesanan);
                    $flashMsg .= $waResult['ok']
                        ? ' Rincian pesanan telah dikirim ke WhatsApp pelanggan.'
                        : ' (WhatsApp belum terkirim: ' . ($waResult['error'] ?? 'gagal') . ')';
                }
            }

            $this->setFlash('success', $flashMsg);
            $this->redirect('/pesanan/' . $pesananId);
        } catch (Throwable $e) {
            $this->setFlash('error', $e->getMessage());
            $this->redirect('/pesanan/tambah');
        }
    }

    public function show(string $id): void
    {
        $this->requirePermission('pesanan.view');
        $pesanan = $this->pesananRepo->findById((int) $id);

        if (!$pesanan) {
            $this->setFlash('error', 'Pesanan tidak ditemukan.');
            $this->redirect('/pesanan');
        }

        $this->render('pesanan/show', [
            'title'      => 'Detail Pesanan ' . $pesanan['kode_nota'],
            'pesanan'    => $pesanan,
            'opsi'       => $this->pesananRepo->getOpsiPesanan((int) $id),
            'riwayat'    => $this->pesananRepo->getRiwayatStatus((int) $id),
            'nextStatus' => Pesanan::getNextStatus((string) $pesanan['status']),
        ]);
    }

    public function updateStatus(string $id): void
    {
        $user = $this->requirePermission('pesanan.update_status');
        $this->verifyCsrf();

        $statusBaru = (string) ($_POST['status_baru'] ?? '');
        $keterangan = (string) ($_POST['keterangan'] ?? '');

        try {
            $this->pesananRepo->updateStatus((int) $id, $statusBaru, $user->getId(), $keterangan);
            $flashMsg = 'Status pesanan diperbarui menjadi ' . Pesanan::getLabelStatus($statusBaru) . '.';

            if ($statusBaru === 'siap_diambil') {
                $pesanan = $this->pesananRepo->findById((int) $id);
                if ($pesanan) {
                    $wa = new WhatsAppService();
                    if ($wa->isEnabled()) {
                        $waResult = $wa->sendOrderReadyNotification($pesanan, $keterangan);
                        $flashMsg .= $waResult['ok']
                            ? ' Notifikasi Siap Diambil telah dikirim ke WhatsApp pelanggan.'
                            : ' (WhatsApp belum terkirim: ' . ($waResult['error'] ?? 'gagal') . ')';
                    }
                }
            }

            $this->setFlash('success', $flashMsg);
        } catch (Throwable $e) {
            $this->setFlash('error', $e->getMessage());
        }

        $this->redirect('/pesanan/' . (int) $id);
    }

    public function tandaiLunas(string $id): void
    {
        $this->requirePermission('pesanan.update_status');
        $this->verifyCsrf();

        $this->pesananRepo->tandaiLunas((int) $id);
        $this->setFlash('success', 'Status pembayaran diperbarui menjadi Lunas.');
        $this->redirect('/pesanan/' . (int) $id);
    }

    public function latestScan(): void
    {
        $this->requirePermission('pesanan.view');
        header('Content-Type: application/json; charset=utf-8');

        $scanFile = sys_get_temp_dir() . '/bilas_last_qr_scan.json';
        if (!is_file($scanFile)) {
            echo json_encode(['found' => false]);
            return;
        }

        $raw = @file_get_contents($scanFile);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data) || empty($data['id']) || empty($data['scanned_at'])) {
            echo json_encode(['found' => false]);
            return;
        }

        $scannedAt = (float) $data['scanned_at'];
        $lastConsumed = (float) ($_SESSION['last_consumed_scan_at'] ?? 0);

        // Hanya arahkan jika scan baru (<= 15 detik) dan belum pernah diproses sesi admin ini
        if ((microtime(true) - $scannedAt) > 15.0 || $scannedAt <= $lastConsumed) {
            echo json_encode(['found' => false]);
            return;
        }

        $_SESSION['last_consumed_scan_at'] = $scannedAt;
        echo json_encode([
            'found'    => true,
            'redirect' => '/pesanan/' . (int) $data['id'],
        ]);
    }
}