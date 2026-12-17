<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Repositories\PelangganRepository;
use PDOException;

final class PelangganController extends Controller
{
    private PelangganRepository $repo;

    public function __construct()
    {
        parent::__construct();
        $this->repo = new PelangganRepository();
    }

    public function index(): void
    {
        $this->requirePermission('pelanggan.view');
        $keyword = trim((string) ($_GET['q'] ?? ''));

        $this->render('pelanggan/index', [
            'title'     => 'Data Pelanggan',
            'pelanggan' => $this->repo->all($keyword),
            'keyword'   => $keyword,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('pelanggan.create');

        $this->render('pelanggan/form', [
            'title'    => 'Tambah Pelanggan',
            'action'   => '/pelanggan',
            'item'     => null,
            'redirect' => $this->sanitizeRedirect($_GET['redirect'] ?? null),
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('pelanggan.create');
        $this->verifyCsrf();

        $nama = trim((string) ($_POST['nama'] ?? ''));
        $telepon = trim((string) ($_POST['no_telepon'] ?? ''));
        $redirect = $this->sanitizeRedirect($_POST['redirect'] ?? null);

        if ($nama === '' || $telepon === '') {
            $this->setFlash('error', 'Nama dan nomor telepon wajib diisi.');
            $back = $redirect !== '' ? '/pelanggan/tambah?redirect=' . urlencode($redirect) : '/pelanggan/tambah';
            $this->redirect($back);
        }

        $newId = $this->repo->create([
            'nama'       => $nama,
            'no_telepon' => $telepon,
            'alamat'     => (string) ($_POST['alamat'] ?? ''),
            'catatan'    => (string) ($_POST['catatan'] ?? ''),
        ]);

        $this->setFlash('success', 'Data pelanggan berhasil ditambahkan.');

        if ($redirect !== '') {
            $separator = str_contains($redirect, '?') ? '&' : '?';
            $this->redirect($redirect . $separator . 'pelanggan_id=' . $newId);
        }

        $this->redirect('/pelanggan');
    }

    private function sanitizeRedirect(?string $target): string
    {
        $target = trim((string) $target);
        if ($target === '' || !str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return '';
        }

        return $target;
    }

    public function edit(string $id): void
    {
        $this->requirePermission('pelanggan.edit');
        $item = $this->repo->find((int) $id);

        if (!$item) {
            $this->setFlash('error', 'Data pelanggan tidak ditemukan.');
            $this->redirect('/pelanggan');
        }

        $this->render('pelanggan/form', [
            'title'  => 'Ubah Pelanggan',
            'action' => '/pelanggan/' . (int) $id . '/update',
            'item'   => $item,
        ]);
    }

    public function update(string $id): void
    {
        $this->requirePermission('pelanggan.edit');
        $this->verifyCsrf();

        $nama = trim((string) ($_POST['nama'] ?? ''));
        $telepon = trim((string) ($_POST['no_telepon'] ?? ''));

        if ($nama === '' || $telepon === '') {
            $this->setFlash('error', 'Nama dan nomor telepon wajib diisi.');
            $this->redirect('/pelanggan/' . (int) $id . '/edit');
        }

        $this->repo->update((int) $id, [
            'nama'       => $nama,
            'no_telepon' => $telepon,
            'alamat'     => (string) ($_POST['alamat'] ?? ''),
            'catatan'    => (string) ($_POST['catatan'] ?? ''),
        ]);

        $this->setFlash('success', 'Data pelanggan berhasil diperbarui.');
        $this->redirect('/pelanggan');
    }

    public function destroy(string $id): void
    {
        $this->requirePermission('pelanggan.delete');
        $this->verifyCsrf();

        try {
            $this->repo->delete((int) $id);
            $this->setFlash('success', 'Data pelanggan berhasil dihapus.');
        } catch (PDOException) {
            $this->setFlash('error', 'Pelanggan tidak dapat dihapus karena masih memiliki riwayat pesanan.');
        }

        $this->redirect('/pelanggan');
    }
}