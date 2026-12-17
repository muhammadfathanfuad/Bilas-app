<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\LayananRepository;
use PDOException;

final class LayananController extends Controller
{
    private LayananRepository $repo;

    public function __construct()
    {
        parent::__construct();
        $this->repo = new LayananRepository();
    }

    public function index(): void
    {
        $this->requirePermission('layanan.view');

        $this->render('layanan/index', [
            'title'   => 'Katalog Layanan',
            'layanan' => $this->repo->all(),
            'opsi'    => $this->repo->getOpsiAktif(),
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('layanan.create');

        $this->render('layanan/form', [
            'title'  => 'Tambah Layanan',
            'action' => '/layanan',
            'item'   => null,
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('layanan.create');
        $this->verifyCsrf();

        $kode = trim((string) ($_POST['kode'] ?? ''));
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $tipe = (string) ($_POST['tipe'] ?? '');
        $harga = (float) ($_POST['harga_satuan'] ?? 0);
        $estimasi = (int) ($_POST['estimasi_jam'] ?? 0);

        if ($kode === '' || $nama === '' || !in_array($tipe, ['kiloan', 'satuan'], true) || $harga <= 0 || $estimasi <= 0) {
            $this->setFlash('error', 'Pastikan seluruh kolom layanan valid (harga dan estimasi harus lebih dari 0).');
            $this->redirect('/layanan/tambah');
        }

        try {
            $this->repo->create([
                'kode'         => $kode,
                'nama'         => $nama,
                'tipe'         => $tipe,
                'harga_satuan' => $harga,
                'estimasi_jam' => $estimasi,
                'deskripsi'    => (string) ($_POST['deskripsi'] ?? ''),
                'aktif'        => isset($_POST['aktif']) ? 1 : 0,
            ]);
            $this->setFlash('success', 'Layanan baru berhasil ditambahkan.');
        } catch (PDOException) {
            $this->setFlash('error', 'Kode layanan sudah digunakan. Gunakan kode lain.');
            $this->redirect('/layanan/tambah');
        }

        $this->redirect('/layanan');
    }

    public function edit(string $id): void
    {
        $this->requirePermission('layanan.edit');
        $item = $this->repo->find((int) $id);

        if (!$item) {
            $this->setFlash('error', 'Layanan tidak ditemukan.');
            $this->redirect('/layanan');
        }

        $this->render('layanan/form', [
            'title'  => 'Ubah Layanan',
            'action' => '/layanan/' . (int) $id . '/update',
            'item'   => $item,
        ]);
    }

    public function update(string $id): void
    {
        $this->requirePermission('layanan.edit');
        $this->verifyCsrf();

        $harga = (float) ($_POST['harga_satuan'] ?? 0);
        $estimasi = (int) ($_POST['estimasi_jam'] ?? 0);
        $tipe = (string) ($_POST['tipe'] ?? '');

        if (!in_array($tipe, ['kiloan', 'satuan'], true) || $harga <= 0 || $estimasi <= 0) {
            $this->setFlash('error', 'Data layanan tidak valid.');
            $this->redirect('/layanan/' . (int) $id . '/edit');
        }

        try {
            $this->repo->update((int) $id, [
                'kode'         => (string) ($_POST['kode'] ?? ''),
                'nama'         => (string) ($_POST['nama'] ?? ''),
                'tipe'         => $tipe,
                'harga_satuan' => $harga,
                'estimasi_jam' => $estimasi,
                'deskripsi'    => (string) ($_POST['deskripsi'] ?? ''),
                'aktif'        => isset($_POST['aktif']) ? 1 : 0,
            ]);
            $this->setFlash('success', 'Layanan berhasil diperbarui.');
        } catch (PDOException) {
            $this->setFlash('error', 'Gagal memperbarui layanan. Periksa keunikan kode layanan.');
        }

        $this->redirect('/layanan');
    }

    public function destroy(string $id): void
    {
        $this->requirePermission('layanan.delete');
        $this->verifyCsrf();

        try {
            $this->repo->delete((int) $id);
            $this->setFlash('success', 'Layanan berhasil dihapus.');
        } catch (PDOException) {
            $this->setFlash('error', 'Layanan tidak dapat dihapus karena sudah dipakai pada pesanan.');
        }

        $this->redirect('/layanan');
    }
}