<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Config\Database;
use PDO;

final class PelangganRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    public function all(string $keyword = ''): array
    {
        if ($keyword !== '') {
            $stmt = $this->db->prepare(
                'SELECT * FROM pelanggan WHERE nama LIKE :q_nama OR no_telepon LIKE :q_telp ORDER BY id DESC'
            );
            $stmt->execute([
                'q_nama' => "%{$keyword}%",
                'q_telp' => "%{$keyword}%",
            ]);
            return $stmt->fetchAll();
        }

        return $this->db->query('SELECT * FROM pelanggan ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pelanggan WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO pelanggan (nama, no_telepon, alamat, catatan)
             VALUES (:nama, :no_telepon, :alamat, :catatan)'
        );
        $stmt->execute([
            'nama'       => trim($data['nama']),
            'no_telepon' => trim($data['no_telepon']),
            'alamat'     => $data['alamat'] !== '' ? trim($data['alamat']) : null,
            'catatan'    => $data['catatan'] !== '' ? trim($data['catatan']) : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE pelanggan
             SET nama = :nama, no_telepon = :no_telepon, alamat = :alamat, catatan = :catatan
             WHERE id = :id'
        );

        return $stmt->execute([
            'id'         => $id,
            'nama'       => trim($data['nama']),
            'no_telepon' => trim($data['no_telepon']),
            'alamat'     => $data['alamat'] !== '' ? trim($data['alamat']) : null,
            'catatan'    => $data['catatan'] !== '' ? trim($data['catatan']) : null,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM pelanggan WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}