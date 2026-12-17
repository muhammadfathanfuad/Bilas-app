<?php use App\Models\Pesanan; ?>

<div class="page-header">
  <div>
    <h1 class="page-title">Ringkasan Operasional</h1>
    <p class="page-desc">Pantau pesanan aktif, antrean siap diambil, dan total pelanggan.</p>
  </div>
  <a href="/pesanan/tambah" class="btn btn-primary">Catat Pesanan Baru</a>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Pesanan Aktif</div>
    <div class="stat-value"><?= (int) $ringkasan['pesanan_aktif'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Siap Diambil</div>
    <div class="stat-value"><?= (int) $ringkasan['siap_diambil'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Total Pelanggan</div>
    <div class="stat-value"><?= (int) $ringkasan['total_pelanggan'] ?></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Pendapatan Lunas</div>
    <div class="stat-value mono" style="font-size:19px;">Rp <?= number_format((float) $ringkasan['omzet_lunas'], 0, ',', '.') ?></div>
  </div>
</div>

<div class="panel">
  <div class="panel-header">
    <h2 class="panel-title">Pesanan Terbaru</h2>
    <a href="/pesanan" style="font-size:12px;font-weight:600;">Lihat Semua</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No. Nota</th>
          <th>Pelanggan</th>
          <th>Layanan</th>
          <th>Status</th>
          <th>Pembayaran</th>
          <th class="text-right">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($pesananTerbaru as $row): ?>
          <tr>
            <td class="mono"><a href="/pesanan/<?= (int) $row['id'] ?>"><?= htmlspecialchars($row['kode_nota']) ?></a></td>
            <td><?= htmlspecialchars($row['pelanggan_nama']) ?></td>
            <td><?= htmlspecialchars($row['layanan_nama']) ?></td>
            <td><span class="badge badge-<?= htmlspecialchars($row['status']) ?>"><?= htmlspecialchars(Pesanan::getLabelStatus($row['status'])) ?></span></td>
            <td><span class="badge badge-<?= htmlspecialchars($row['status_bayar']) ?>"><?= $row['status_bayar'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?></span></td>
            <td class="text-right mono">Rp <?= number_format((float) $row['total_biaya'], 0, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>