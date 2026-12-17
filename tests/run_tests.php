<?php

declare(strict_types=1);

// Autoloader PSR-4 untuk namespace App\ -> src/
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = dirname(__DIR__) . '/src/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

use App\Config\Database;
use App\Models\Admin;
use App\Models\Layanan;
use App\Models\Pelanggan;
use App\Models\Pesanan;
use App\Models\Petugas;
use App\Repositories\PelangganRepository;
use App\Repositories\PesananRepository;
use App\Repositories\UserRepository;
use App\Services\Pricing\KiloanPricing;
use App\Services\Pricing\PricingFactory;
use App\Services\Pricing\SatuanPricing;
use App\Services\WhatsAppService;

$passed = 0;
$failed = 0;
$skipped = 0;

function testCase(string $id, string $title, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "[PASS] {$id} - {$title}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] {$id} - {$title}: {$e->getMessage()}\n";
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $label = ''): void
{
    if ($expected !== $actual) {
        $exp = var_export($expected, true);
        $act = var_export($actual, true);
        throw new RuntimeException(($label !== '' ? "{$label}: " : '') . "expected {$exp}, got {$act}");
    }
}

function assertThrows(string $expectedClass, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $expectedClass) {
            return;
        }
        throw new RuntimeException("Expected {$expectedClass}, got " . get_class($e));
    }
    throw new RuntimeException("Expected {$expectedClass} to be thrown, nothing thrown");
}

echo "=== Bilas Automated Test Suite ===\n\n";

// --- 1. Uji Komponen Pricing & Model ---
$layananKiloan = new Layanan(1, 'KLN-CKS', 'Cuci Kering Setrika', 'kiloan', 'kg', 7000.0, 48);
$layananSatuan = new Layanan(4, 'STN-BED', 'Bed Cover Besar', 'satuan', 'pcs', 25000.0, 72);

testCase('U-01', 'KiloanPricing: 4.5 kg + Express (+25%)', function () use ($layananKiloan): void {
    $res = (new KiloanPricing())->calculate($layananKiloan, 4.5, [
        ['id' => 1, 'tipe_biaya' => 'persentase', 'nilai' => 25.0],
    ]);
    assertSameValue(31500.0, $res['harga_dasar'], 'harga_dasar');
    assertSameValue(7875.0, $res['biaya_tambahan'], 'biaya_tambahan');
    assertSameValue(39375.0, $res['total_biaya'], 'total_biaya');
});

testCase('U-02', 'KiloanPricing: pembulatan minimum 1 kg untuk 0.6 kg', function () use ($layananKiloan): void {
    $res = (new KiloanPricing())->calculate($layananKiloan, 0.6, []);
    assertSameValue(7000.0, $res['total_biaya'], 'total_biaya');
});

testCase('U-03', 'SatuanPricing: 2 pcs + Pewangi Premium (+Rp 5.000)', function () use ($layananSatuan): void {
    $res = (new SatuanPricing())->calculate($layananSatuan, 2.0, [
        ['id' => 2, 'tipe_biaya' => 'tetap', 'nilai' => 5000.0],
    ]);
    assertSameValue(50000.0, $res['harga_dasar'], 'harga_dasar');
    assertSameValue(5000.0, $res['biaya_tambahan'], 'biaya_tambahan');
    assertSameValue(55000.0, $res['total_biaya'], 'total_biaya');
});

testCase('U-04', 'SatuanPricing: pembulatan ke atas (1.3 pcs -> 2 pcs)', function () use ($layananSatuan): void {
    $res = (new SatuanPricing())->calculate($layananSatuan, 1.3, []);
    assertSameValue(50000.0, $res['total_biaya'], 'total_biaya');
});

testCase('U-05', 'PricingFactory: memilih strategy & menolak tipe invalid', function (): void {
    assertSameValue(true, PricingFactory::make('kiloan') instanceof KiloanPricing);
    assertSameValue(true, PricingFactory::make('satuan') instanceof SatuanPricing);
    assertThrows(InvalidArgumentException::class, static fn() => PricingFactory::make('paket'));
});

testCase('U-06', 'Validasi kuantitas & entitas Layanan', function (): void {
    Pesanan::assertValidKuantitas(1.5);
    assertThrows(InvalidArgumentException::class, static fn() => Pesanan::assertValidKuantitas(0));
    assertThrows(InvalidArgumentException::class, static fn() => Pesanan::assertValidKuantitas(-2));
    assertThrows(InvalidArgumentException::class, static fn() => new Layanan(99, 'X', 'Invalid', 'harian', 'kg', 5000));
    assertThrows(InvalidArgumentException::class, static fn() => new Layanan(99, 'X', 'Invalid', 'kiloan', 'kg', 0));
});

testCase('U-07', 'Transisi status linear & penolakan lompat status ilegal', function (): void {
    assertSameValue('dicuci', Pesanan::getNextStatus('diterima'));
    assertSameValue(null, Pesanan::getNextStatus('selesai'));
    assertSameValue(true, Pesanan::isValidTransition('diterima', 'dicuci'));
    assertSameValue(false, Pesanan::isValidTransition('diterima', 'selesai'));
    assertSameValue(false, Pesanan::isValidTransition('siap_diambil', 'dicuci'));
});

testCase('U-08', 'RBAC hak akses Admin, Petugas, dan Pelanggan', function (): void {
    $admin = new Admin(1, 'Rama', 'admin@bilas.local');
    $petugas = new Petugas(2, 'Siti', 'petugas@bilas.local');
    $pelanggan = new Pelanggan(3, 'Budi', 'budi@pelanggan.local');

    assertSameValue(true, $admin->hasPermission('layanan.delete'));
    assertSameValue(false, $petugas->hasPermission('layanan.delete'));
    assertSameValue(true, $petugas->hasPermission('pesanan.update_status'));
    assertSameValue(false, $pelanggan->hasPermission('dashboard.view'));
});

testCase('U-09', 'WhatsAppService::normalizeJid format nomor Indonesia', function (): void {
    $wa = new WhatsAppService();
    assertSameValue('6281245678901@s.whatsapp.net', $wa->normalizeJid('0812-4567-8901'));
    assertSameValue('6281245678901@s.whatsapp.net', $wa->normalizeJid('+62 812 4567 8901'));
    assertSameValue('', $wa->normalizeJid(''));
});

testCase('U-10', 'Pricing gabungan: persentase + biaya tetap sekaligus', function () use ($layananKiloan): void {
    $res = (new KiloanPricing())->calculate($layananKiloan, 2.0, [
        ['id' => 1, 'tipe_biaya' => 'persentase', 'nilai' => 25.0], // 25% dari 14.000 = 3.500
        ['id' => 2, 'tipe_biaya' => 'tetap', 'nilai' => 5000.0],     // + 5.000
    ]);
    assertSameValue(14000.0, $res['harga_dasar'], 'harga_dasar');
    assertSameValue(8500.0, $res['biaya_tambahan'], 'biaya_tambahan');
    assertSameValue(22500.0, $res['total_biaya'], 'total_biaya');
});

testCase('U-11', 'Validasi kuantitas <= 0 di Strategy & validasi AbstractUser', function () use ($layananKiloan, $layananSatuan): void {
    assertThrows(InvalidArgumentException::class, static fn() => (new KiloanPricing())->calculate($layananKiloan, 0, []));
    assertThrows(InvalidArgumentException::class, static fn() => (new SatuanPricing())->calculate($layananSatuan, -1, []));
    assertThrows(InvalidArgumentException::class, static fn() => new Admin(1, '', 'admin@bilas.local'));
    assertThrows(InvalidArgumentException::class, static fn() => new Petugas(2, 'Siti', 'bukan-email'));
});

// --- 2. Uji Integrasi Database (Opsional jika DB aktif) ---
echo "\n--- Database Integration Tests ---\n";
try {
    $pdo = Database::getConnection();

    testCase('DB-01', 'Koneksi PDO & UserRepository::findByEmail admin', function (): void {
        $admin = (new UserRepository())->findByEmail('admin@bilas.local');
        assertSameValue(true, is_array($admin) && $admin['role'] === 'admin');
    });

    testCase('DB-02', 'PesananRepository::generateKodeNota menghasilkan kode unik', function (): void {
        $repo = new PesananRepository();
        $kode = $repo->generateKodeNota();
        assertSameValue(1, preg_match('/^BLS-\d{8}-\d{3}$/', $kode));
        assertSameValue(null, $repo->findByKodeNota($kode));
    });

    testCase('DB-03', 'PelangganRepository create, find, dan delete round-trip', function (): void {
        $repo = new PelangganRepository();
        $id = $repo->create([
            'nama'       => 'Test Automated User',
            'no_telepon' => '089999999999',
            'alamat'     => 'Jl. Uji Coba',
            'catatan'    => '',
        ]);
        $row = $repo->find($id);
        assertSameValue('Test Automated User', $row['nama'] ?? null);
        assertSameValue(true, $repo->delete($id));
    });

    testCase('DB-04', 'Keamanan SQL Injection pada pencarian pelanggan', function (): void {
        $repo = new PelangganRepository();
        $hasil = $repo->all("' OR '1'='1");
        assertSameValue([], $hasil, 'hasil pencarian SQLi harus kosong');
    });

    testCase('DB-05', 'Alur transaksi pesanan: buat -> ubah status -> tolak lompat status -> hapus', function () use ($pdo): void {
        $repo = new PesananRepository();
        $pesananId = $repo->createWithDetails(
            [
                'pelanggan_id'   => 1,
                'layanan_id'     => 1,
                'kuantitas'      => 2.0,
                'harga_dasar'    => 14000.0,
                'biaya_tambahan' => 0.0,
                'total_biaya'    => 14000.0,
                'status_bayar'   => 'belum_lunas',
                'catatan'        => 'Uji otomatis',
            ],
            [],
            48,
            2
        );

        try {
            $repo->updateStatus($pesananId, 'dicuci', 2, 'Test masuk cuci');
            $data = $repo->findById($pesananId);
            assertSameValue('dicuci', $data['status'] ?? null, 'status_baru');
            assertSameValue(2, count($repo->getRiwayatStatus($pesananId)), 'jumlah_riwayat');
            assertThrows(RuntimeException::class, static fn() => $repo->updateStatus($pesananId, 'selesai', 2));
        } finally {
            $stmt = $pdo->prepare('DELETE FROM pesanan WHERE id = :id');
            $stmt->execute(['id' => $pesananId]);
        }
    });
} catch (Throwable $e) {
    $skipped += 5;
    echo "[SKIP] DB-01..DB-05 - Database tidak terjangkau di lingkungan ini ({$e->getMessage()})\n";
}

echo "\nRingkasan: {$passed} Lulus, {$failed} Gagal, {$skipped} Dilewati\n";
exit($failed > 0 ? 1 : 0);
