<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Config\Database;
use App\Models\Pesanan;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class PesananRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function all(string $status = '', string $keyword = ''): array
    {
        $sql = 'SELECT p.*, pel.nama AS pelanggan_nama, pel.no_telepon,
                       l.nama AS layanan_nama, l.tipe AS layanan_tipe, l.satuan_label,
                       u.nama AS petugas_nama
                FROM pesanan p
                JOIN pelanggan pel ON pel.id = p.pelanggan_id
                JOIN layanan l ON l.id = p.layanan_id
                LEFT JOIN users u ON u.id = p.petugas_id
                WHERE 1=1';
        $params = [];

        if ($status !== '' && array_key_exists($status, Pesanan::STATUS_FLOW)) {
            $sql .= ' AND p.status = :status';
            $params['status'] = $status;
        }

        if ($keyword !== '') {
            $sql .= ' AND (p.kode_nota LIKE :q_nota OR pel.nama LIKE :q_nama OR pel.no_telepon LIKE :q_telp)';
            $params['q_nota'] = "%{$keyword}%";
            $params['q_nama'] = "%{$keyword}%";
            $params['q_telp'] = "%{$keyword}%";
        }

        $sql .= ' ORDER BY p.created_at DESC, p.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, pel.nama AS pelanggan_nama, pel.no_telepon, pel.alamat,
                    l.nama AS layanan_nama, l.tipe AS layanan_tipe, l.satuan_label, l.harga_satuan,
                    u.nama AS petugas_nama
             FROM pesanan p
             JOIN pelanggan pel ON pel.id = p.pelanggan_id
             JOIN layanan l ON l.id = p.layanan_id
             LEFT JOIN users u ON u.id = p.petugas_id
             WHERE p.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByKodeNota(string $kodeNota): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, pel.nama AS pelanggan_nama, pel.no_telepon,
                    l.nama AS layanan_nama, l.tipe AS layanan_tipe, l.satuan_label
             FROM pesanan p
             JOIN pelanggan pel ON pel.id = p.pelanggan_id
             JOIN layanan l ON l.id = p.layanan_id
             WHERE p.kode_nota = :kode LIMIT 1'
        );
        $stmt->execute(['kode' => strtoupper(trim($kodeNota))]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getOpsiPesanan(int $pesananId): array
    {
        $stmt = $this->db->prepare(
            'SELECT po.nominal_terhitung, o.nama, o.tipe_biaya, o.nilai
             FROM pesanan_opsi po
             JOIN opsi_tambahan o ON o.id = po.opsi_id
             WHERE po.pesanan_id = :id'
        );
        $stmt->execute(['id' => $pesananId]);

        return $stmt->fetchAll();
    }

    public function getRiwayatStatus(int $pesananId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.nama AS diubah_oleh_nama
             FROM riwayat_status r
             LEFT JOIN users u ON u.id = r.diubah_oleh
             WHERE r.pesanan_id = :id
             ORDER BY r.created_at ASC, r.id ASC'
        );
        $stmt->execute(['id' => $pesananId]);

        return $stmt->fetchAll();
    }

    public function getRingkasanDashboard(): array
    {
        $totalAktif = (int) $this->db->query(
            "SELECT COUNT(*) FROM pesanan WHERE status <> 'selesai'"
        )->fetchColumn();

        $siapDiambil = (int) $this->db->query(
            "SELECT COUNT(*) FROM pesanan WHERE status = 'siap_diambil'"
        )->fetchColumn();

        $totalPelanggan = (int) $this->db->query(
            'SELECT COUNT(*) FROM pelanggan'
        )->fetchColumn();

        $omzetLunas = (float) $this->db->query(
            "SELECT COALESCE(SUM(total_biaya), 0) FROM pesanan WHERE status_bayar = 'lunas'"
        )->fetchColumn();

        return [
            'pesanan_aktif'   => $totalAktif,
            'siap_diambil'    => $siapDiambil,
            'total_pelanggan' => $totalPelanggan,
            'omzet_lunas'     => $omzetLunas,
        ];
    }

    public function generateKodeNota(): string
    {
        $prefix = 'BLS-' . date('Ymd') . '-';
        $stmt = $this->db->prepare(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(kode_nota, '-', -1) AS UNSIGNED)), 0)
             FROM pesanan
             WHERE kode_nota LIKE :prefix"
        );
        $stmt->execute(['prefix' => $prefix . '%']);
        $nextNumber = ((int) $stmt->fetchColumn()) + 1;

        return $prefix . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }

    public function createWithDetails(array $data, array $rincianOpsi, int $estimasiJam, int $petugasId): int
    {
        $this->db->beginTransaction();

        try {
            $kodeNota = $this->generateKodeNota();
            $estimasiSelesai = (new DateTimeImmutable())->modify("+{$estimasiJam} hours")->format('Y-m-d H:i:s');

            $stmt = $this->db->prepare(
                'INSERT INTO pesanan (
                    kode_nota, pelanggan_id, layanan_id, petugas_id,
                    kuantitas, harga_dasar, biaya_tambahan, total_biaya,
                    status, status_bayar, estimasi_selesai, catatan
                ) VALUES (
                    :kode_nota, :pelanggan_id, :layanan_id, :petugas_id,
                    :kuantitas, :harga_dasar, :biaya_tambahan, :total_biaya,
                    :status, :status_bayar, :estimasi_selesai, :catatan
                )'
            );

            $stmt->execute([
                'kode_nota'        => $kodeNota,
                'pelanggan_id'     => (int) $data['pelanggan_id'],
                'layanan_id'       => (int) $data['layanan_id'],
                'petugas_id'       => $petugasId,
                'kuantitas'        => (float) $data['kuantitas'],
                'harga_dasar'      => (float) $data['harga_dasar'],
                'biaya_tambahan'   => (float) $data['biaya_tambahan'],
                'total_biaya'      => (float) $data['total_biaya'],
                'status'           => 'diterima',
                'status_bayar'     => $data['status_bayar'] === 'lunas' ? 'lunas' : 'belum_lunas',
                'estimasi_selesai' => $estimasiSelesai,
                'catatan'          => $data['catatan'] !== '' ? trim($data['catatan']) : null,
            ]);

            $pesananId = (int) $this->db->lastInsertId();

            if (!empty($rincianOpsi)) {
                $opsiStmt = $this->db->prepare(
                    'INSERT INTO pesanan_opsi (pesanan_id, opsi_id, nominal_terhitung)
                     VALUES (:pesanan_id, :opsi_id, :nominal_terhitung)'
                );
                foreach ($rincianOpsi as $opsi) {
                    $opsiStmt->execute([
                        'pesanan_id'        => $pesananId,
                        'opsi_id'           => (int) $opsi['opsi_id'],
                        'nominal_terhitung' => (float) $opsi['nominal'],
                    ]);
                }
            }

            $riwayatStmt = $this->db->prepare(
                'INSERT INTO riwayat_status (pesanan_id, status, diubah_oleh, keterangan)
                 VALUES (:pesanan_id, :status, :diubah_oleh, :keterangan)'
            );
            $riwayatStmt->execute([
                'pesanan_id'  => $pesananId,
                'status'      => 'diterima',
                'diubah_oleh' => $petugasId,
                'keterangan'  => 'Pesanan diterima dan dicatat ke sistem.',
            ]);

            $this->db->commit();
            return $pesananId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw new RuntimeException('Gagal menyimpan pesanan: ' . $e->getMessage(), 0, $e);
        }
    }

    public function updateStatus(int $pesananId, string $statusBaru, int $userId, string $keterangan = ''): void
    {
        $pesanan = $this->findById($pesananId);
        if (!$pesanan) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }

        if (!Pesanan::isValidTransition((string) $pesanan['status'], $statusBaru)) {
            throw new RuntimeException('Perubahan status tidak sesuai urutan operasional.');
        }

        $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare('UPDATE pesanan SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $statusBaru, 'id' => $pesananId]);

            $riwayat = $this->db->prepare(
                'INSERT INTO riwayat_status (pesanan_id, status, diubah_oleh, keterangan)
                 VALUES (:pesanan_id, :status, :diubah_oleh, :keterangan)'
            );
            $riwayat->execute([
                'pesanan_id'  => $pesananId,
                'status'      => $statusBaru,
                'diubah_oleh' => $userId,
                'keterangan'  => $keterangan !== '' ? trim($keterangan) : 'Status diperbarui ke ' . Pesanan::getLabelStatus($statusBaru) . '.',
            ]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function tandaiLunas(int $pesananId): bool
    {
        $stmt = $this->db->prepare("UPDATE pesanan SET status_bayar = 'lunas' WHERE id = :id");
        return $stmt->execute(['id' => $pesananId]);
    }
}