<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Config\Database;
use PDO;

final class LayananRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function all(bool $hanyaAktif = false): array
    {
        $sql = 'SELECT * FROM layanan' . ($hanyaAktif ? ' WHERE aktif = 1' : '') . ' ORDER BY tipe ASC, nama ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM layanan WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getOpsiAktif(): array
    {
        return $this->db->query('SELECT * FROM opsi_tambahan WHERE aktif = 1 ORDER BY id ASC')->fetchAll();
    }

    public function getOpsiByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn(int $v) => $v > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->db->prepare("SELECT * FROM opsi_tambahan WHERE aktif = 1 AND id IN ({$placeholders})");
        $stmt->execute($cleanIds);

        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO layanan (kode, nama, tipe, satuan_label, harga_satuan, estimasi_jam, deskripsi, aktif)
             VALUES (:kode, :nama, :tipe, :satuan_label, :harga_satuan, :estimasi_jam, :deskripsi, :aktif)'
        );
        $stmt->execute([
            'kode'         => strtoupper(trim($data['kode'])),
            'nama'         => trim($data['nama']),
            'tipe'         => $data['tipe'],
            'satuan_label' => $data['tipe'] === 'kiloan' ? 'kg' : 'pcs',
            'harga_satuan' => (float) $data['harga_satuan'],
            'estimasi_jam' => (int) $data['estimasi_jam'],
            'deskripsi'    => $data['deskripsi'] !== '' ? trim($data['deskripsi']) : null,
            'aktif'        => isset($data['aktif']) ? (int) (bool) $data['aktif'] : 1,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE layanan
             SET kode = :kode, nama = :nama, tipe = :tipe, satuan_label = :satuan_label,
                 harga_satuan = :harga_satuan, estimasi_jam = :estimasi_jam,
                 deskripsi = :deskripsi, aktif = :aktif
             WHERE id = :id'
        );

        return $stmt->execute([
            'id'           => $id,
            'kode'         => strtoupper(trim($data['kode'])),
            'nama'         => trim($data['nama']),
            'tipe'         => $data['tipe'],
            'satuan_label' => $data['tipe'] === 'kiloan' ? 'kg' : 'pcs',
            'harga_satuan' => (float) $data['harga_satuan'],
            'estimasi_jam' => (int) $data['estimasi_jam'],
            'deskripsi'    => $data['deskripsi'] !== '' ? trim($data['deskripsi']) : null,
            'aktif'        => isset($data['aktif']) ? (int) (bool) $data['aktif'] : 1,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM layanan WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}