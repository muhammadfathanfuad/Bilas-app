<?php use App\Models\Pesanan; ?>

<div class="page-header">
  <div>
    <h1 class="page-title">Daftar Pesanan</h1>
    <p class="page-desc">Kelola penerimaan pakaian, pembayaran, dan pembaruan status pengerjaan.</p>
  </div>
  <a href="/pesanan/tambah" class="btn btn-primary">Catat Pesanan Baru</a>
</div>

<div class="panel">
  <div class="panel-header">
    <form method="get" action="/pesanan" class="toolbar">
      <input type="text" name="q" value="<?= htmlspecialchars($keyword) ?>" placeholder="Cari nota, nama, atau telepon...">
      <select name="status">
        <option value="">Semua Status</option>
        <?php foreach (Pesanan::STATUS_FLOW as $key => $label): ?>
          <option value="<?= $key ?>" <?= $status === $key ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn btn-secondary btn-sm">Terapkan</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No. Nota</th>
          <th>Pelanggan</th>
          <th>Layanan</th>
          <th>Kuantitas</th>
          <th>Status</th>
          <th>Bayar</th>
          <th class="text-right">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($pesanan)): ?>
          <tr><td colspan="7" style="text-align:center;color:#64748b;padding:24px;">Tidak ada pesanan yang sesuai filter.</td></tr>
        <?php else: ?>
          <?php foreach ($pesanan as $row): ?>
            <tr>
              <td class="mono"><a href="/pesanan/<?= (int) $row['id'] ?>"><?= htmlspecialchars($row['kode_nota']) ?></a></td>
              <td>
                <strong><?= htmlspecialchars($row['pelanggan_nama']) ?></strong>
                <div class="mono" style="font-size:12px;color:#64748b;"><?= htmlspecialchars($row['no_telepon']) ?></div>
              </td>
              <td><?= htmlspecialchars($row['layanan_nama']) ?></td>
              <td class="mono"><?= number_format((float) $row['kuantitas'], 2, ',', '.') ?> <?= htmlspecialchars($row['satuan_label']) ?></td>
              <td><span class="badge badge-<?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars(Pesanan::getLabelStatus($row['status'])) ?></span></td>
              <td><span class="badge badge-<?= htmlspecialchars($row['status_bayar']) ?>"><?= $row['status_bayar'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?></span></td>
              <td class="text-right mono"><strong>Rp <?= number_format((float) $row['total_biaya'], 0, ',', '.') ?></strong></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>