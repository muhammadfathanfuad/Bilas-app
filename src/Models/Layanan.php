<?php

declare(strict_types=1);

namespace App\Models;

use InvalidArgumentException;

final class Layanan
{
    private int $id;
    private string $kode;
    private string $nama;
    private string $tipe; // 'kiloan' | 'satuan'
    private string $satuanLabel;
    private float $hargaSatuan;
    private int $estimasiJam;
    private ?string $deskripsi;
    private bool $aktif;

    public function __construct(
        int $id,
        string $kode,
        string $nama,
        string $tipe,
        string $satuanLabel,
        float $hargaSatuan,
        int $estimasiJam = 48,
        ?string $deskripsi = null,
        bool $aktif = true
    ) {
        if (!in_array($tipe, ['kiloan', 'satuan'], true)) {
            throw new InvalidArgumentException('Tipe layanan harus kiloan atau satuan.');
        }
        if ($hargaSatuan <= 0) {
            throw new InvalidArgumentException('Harga satuan harus lebih besar dari 0.');
        }
        if ($estimasiJam <= 0) {
            throw new InvalidArgumentException('Estimasi jam harus lebih besar dari 0.');
        }

        $this->id = $id;
        $this->kode = strtoupper(trim($kode));
        $this->nama = trim($nama);
        $this->tipe = $tipe;
        $this->satuanLabel = trim($satuanLabel);
        $this->hargaSatuan = $hargaSatuan;
        $this->estimasiJam = $estimasiJam;
        $this->deskripsi = $deskripsi;
        $this->aktif = $aktif;
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['kode'],
            (string) $row['nama'],
            (string) $row['tipe'],
            (string) $row['satuan_label'],
            (float) $row['harga_satuan'],
            (int) $row['estimasi_jam'],
            $row['deskripsi'] ?? null,
            (bool) ($row['aktif'] ?? true)
        );
    }

    public function getId(): int { return $this->id; }
    public function getKode(): string { return $this->kode; }
    public function getNama(): string { return $this->nama; }
    public function getTipe(): string { return $this->tipe; }
    public function getSatuanLabel(): string { return $this->satuanLabel; }
    public function getHargaSatuan(): float { return $this->hargaSatuan; }
    public function getEstimasiJam(): int { return $this->estimasiJam; }
    public function getDeskripsi(): ?string { return $this->deskripsi; }
    public function isAktif(): bool { return $this->aktif; }
}