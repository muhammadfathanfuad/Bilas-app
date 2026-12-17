<div class="page-header">
  <div>
    <h1 class="page-title">Data Pelanggan</h1>
    <p class="page-desc">Kelola kontak dan catatan preferensi pelanggan.</p>
  </div>
  <a href="/pelanggan/tambah" class="btn btn-primary">Tambah Pelanggan</a>
</div>

<div class="panel">
  <div class="panel-header">
    <form method="get" action="/pelanggan" class="toolbar">
      <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nama atau nomor telepon...">
      <button type="submit" class="btn btn-secondary btn-sm">Cari</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama</th>
          <th>No. Telepon</th>
          <th>Alamat</th>
          <th>Catatan</th>
          <?php if ($currentUser->hasPermission('pelanggan.edit')): ?>
            <th class="text-right">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pelanggan)): ?>
          <tr><td colspan="5" style="text-align:center;color:#64748b;padding:24px;">Belum ada data pelanggan yang cocok.</td></tr>
        <?php else: ?>
          <?php foreach ($pelanggan as $p): ?>
            <tr>
              <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
              <td class="mono"><?= htmlspecialchars($p['no_telepon']) ?></td>
              <td><?= htmlspecialchars($p['alamat'] ?: '—') ?></td>
              <td style="color:#64748b;"><?= htmlspecialchars($p['catatan'] ?: '—') ?></td>
              <?php if ($currentUser->hasPermission('pelanggan.edit')): ?>
                <td class="text-right" style="white-space:nowrap;">
                  <a href="/pelanggan/<?= (int) $p['id'] ?>/edit" class="btn btn-secondary btn-sm">Ubah</a>
                  <form method="post" action="/pelanggan/<?= (int) $p['id'] ?>/hapus" style="display:inline;" data-confirm="Hapus data pelanggan ini?">
                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                  </form>
                </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>