<div class="page-header">
  <div>
    <h1 class="page-title">Katalog Layanan</h1>
    <p class="page-desc">Daftar tarif layanan kiloan, satuan, dan opsi tambahan operasional.</p>
  </div>
  <?php if ($currentUser->hasPermission('layanan.create')): ?>
    <a href="/layanan/tambah" class="btn btn-primary">Tambah Layanan</a>
  <?php endif; ?>
</div>

<div class="panel" style="margin-bottom:20px;">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Layanan</th>
          <th>Tipe</th>
          <th>Estimasi</th>
          <th class="text-right">Tarif</th>
          <th>Status</th>
          <?php if ($currentUser->hasPermission('layanan.edit')): ?>
            <th class="text-right">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($layanan as $l): ?>
          <tr>
            <td class="mono"><?= htmlspecialchars($l['kode']) ?></td>
            <td>
              <strong><?= htmlspecialchars($l['nama']) ?></strong>
              <?php if (!empty($l['deskripsi'])): ?>
                <div style="font-size:12px;color:#64748b;"><?= htmlspecialchars($l['deskripsi']) ?></div>
              <?php endif; ?>
            </td>
            <td><span class="badge badge-neutral"><?= $l['tipe'] === 'kiloan' ? 'Kiloan' : 'Satuan' ?></span></td>
            <td><?= (int) $l['estimasi_jam'] ?> jam</td>
            <td class="text-right mono">Rp <?= number_format((float) $l['harga_satuan'], 0, ',', '.') ?> / <?= htmlspecialchars($l['satuan_label']) ?></td>
            <td><span class="badge <?= (int) $l['aktif'] === 1 ? 'badge-selesai' : 'badge-diterima' ?>"><?= (int) $l['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?></span></td>
            <?php if ($currentUser->hasPermission('layanan.edit')): ?>
              <td class="text-right" style="white-space:nowrap;">
                <a href="/layanan/<?= (int) $l['id'] ?>/edit" class="btn btn-secondary btn-sm">Ubah</a>
                <form method="post" action="/layanan/<?= (int) $l['id'] ?>/hapus" style="display:inline;" data-confirm="Hapus layanan ini?">
                  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-header"><h2 class="panel-title">Opsi Tambahan Aktif</h2></div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nama Opsi</th>
          <th>Skema Biaya</th>
          <th class="text-right">Nilai</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($opsi as $o): ?>
          <tr>
            <td><?= htmlspecialchars($o['nama']) ?></td>
            <td><?= $o['tipe_biaya'] === 'persentase' ? 'Persentase dari harga dasar' : 'Biaya tetap' ?></td>
            <td class="text-right mono">
              <?= $o['tipe_biaya'] === 'persentase'
                  ? number_format((float) $o['nilai'], 0) . '%'
                  : 'Rp ' . number_format((float) $o['nilai'], 0, ',', '.') ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>