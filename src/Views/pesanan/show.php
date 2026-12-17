<?php
use App\Models\Pesanan;

$trackingUrl = rtrim((string) (getenv('APP_URL') ?: 'http://localhost:8090'), '/')
    . '/lacak?kode=' . urlencode($pesanan['kode_nota']);
?>

<div class="page-header">
  <div>
    <h1 class="page-title mono"><?= htmlspecialchars($pesanan['kode_nota']) ?></h1>
    <p class="page-desc">
      <span class="badge badge-<?= htmlspecialchars($pesanan['status']) ?>"><?= htmlspecialchars(Pesanan::getLabelStatus($pesanan['status'])) ?></span>
      <span class="badge badge-<?= htmlspecialchars($pesanan['status_bayar']) ?>" style="margin-left:6px;"><?= $pesanan['status_bayar'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?></span>
    </p>
  </div>
  <div class="toolbar">
    <a href="/lacak?kode=<?= urlencode($pesanan['kode_nota']) ?>" target="_blank" class="btn btn-secondary">Tampilan Pelanggan</a>
    <a href="/pesanan" class="btn btn-secondary">Kembali</a>
  </div>
</div>

<div class="split-grid">
  <div>
    <div class="panel" style="margin-bottom:20px;">
      <div class="panel-header"><h2 class="panel-title">Rincian Pesanan & Biaya</h2></div>
      <div class="panel-body">
        <div class="summary-row"><span>Pelanggan</span><strong><?= htmlspecialchars($pesanan['pelanggan_nama']) ?> (<?= htmlspecialchars($pesanan['no_telepon']) ?>)</strong></div>
        <div class="summary-row"><span>Layanan</span><span><?= htmlspecialchars($pesanan['layanan_nama']) ?> (<?= $pesanan['layanan_tipe'] === 'kiloan' ? 'Kiloan' : 'Satuan' ?>)</span></div>
        <div class="summary-row"><span>Kuantitas</span><span class="mono"><?= number_format((float) $pesanan['kuantitas'], 2, ',', '.') ?> <?= htmlspecialchars($pesanan['satuan_label']) ?></span></div>
        <div class="summary-row"><span>Estimasi Selesai</span><span class="mono"><?= htmlspecialchars($pesanan['estimasi_selesai'] ?? '—') ?></span></div>
        <div class="summary-row"><span>Catatan</span><span><?= htmlspecialchars($pesanan['catatan'] ?: '—') ?></span></div>
        <div class="summary-row"><span>Harga Dasar</span><span class="mono">Rp <?= number_format((float) $pesanan['harga_dasar'], 0, ',', '.') ?></span></div>
        <?php foreach ($opsi as $o): ?>
          <div class="summary-row">
            <span>Opsi: <?= htmlspecialchars($o['nama']) ?></span>
            <span class="mono">Rp <?= number_format((float) $o['nominal_terhitung'], 0, ',', '.') ?></span>
          </div>
        <?php endforeach; ?>
        <div class="summary-row summary-total">
          <span>Total Biaya</span>
          <span class="mono">Rp <?= number_format((float) $pesanan['total_biaya'], 0, ',', '.') ?></span>
        </div>

        <?php if ($pesanan['status_bayar'] !== 'lunas'): ?>
          <form method="post" action="/pesanan/<?= (int) $pesanan['id'] ?>/lunas" style="margin-top:16px;">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <button type="submit" class="btn btn-secondary btn-sm">Tandai Sudah Lunas</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="panel">
      <div class="panel-header"><h2 class="panel-title">Riwayat Status</h2></div>
      <div class="panel-body">
        <ul class="timeline">
          <?php foreach ($riwayat as $r): ?>
            <li class="timeline-item">
              <span class="timeline-dot"></span>
              <strong><?= htmlspecialchars(Pesanan::getLabelStatus($r['status'])) ?></strong>
              <div class="timeline-meta mono"><?= htmlspecialchars($r['created_at']) ?><?= !empty($r['diubah_oleh_nama']) ? ' · ' . htmlspecialchars($r['diubah_oleh_nama']) : '' ?></div>
              <?php if (!empty($r['keterangan'])): ?>
                <div style="font-size:13px;color:#334155;margin-top:2px;"><?= htmlspecialchars($r['keterangan']) ?></div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>
  </div>

  <div>
    <div class="panel qr-panel" style="margin-bottom:20px;">
      <div class="panel-header"><h2 class="panel-title">QR Code Status Pesanan</h2></div>
      <div class="panel-body qr-panel-body">
        <div
          id="orderQrBox"
          class="qr-box"
          data-qr-url="<?= htmlspecialchars($trackingUrl) ?>"
          data-qr-code="<?= htmlspecialchars($pesanan['kode_nota']) ?>"
        ></div>
        <div class="qr-meta">
          <div class="mono" style="font-weight:700;font-size:14px;"><?= htmlspecialchars($pesanan['kode_nota']) ?></div>
          <div style="font-size:12px;color:#475569;"><?= htmlspecialchars($pesanan['pelanggan_nama']) ?> · <?= htmlspecialchars($pesanan['layanan_nama']) ?></div>
          <p class="form-hint" style="margin:6px 0 0;">Scan QR ini untuk mengecek status cucian atau saat pengambilan pesanan di tempat.</p>
        </div>
        <div class="qr-actions no-print">
          <button type="button" id="printQrBtn" class="btn btn-secondary btn-sm">Cetak QR</button>
          <a id="downloadQrBtn" href="#" download="QR-<?= htmlspecialchars($pesanan['kode_nota']) ?>.png" class="btn btn-primary btn-sm">Unduh PNG</a>
        </div>
      </div>
    </div>

    <div class="panel no-print">
      <div class="panel-header"><h2 class="panel-title">Pembaruan Status</h2></div>
      <div class="panel-body">
        <?php if ($nextStatus !== null): ?>
          <p style="font-size:13px;color:#475569;margin-top:0;">
            Tahap berikutnya: <strong><?= htmlspecialchars(Pesanan::getLabelStatus($nextStatus)) ?></strong>
          </p>
          <form method="post" action="/pesanan/<?= (int) $pesanan['id'] ?>/status">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="status_baru" value="<?= htmlspecialchars($nextStatus) ?>">

            <div class="form-group">
              <label for="keterangan">Keterangan Operasional (Opsional)</label>
              <textarea id="keterangan" name="keterangan" rows="2" placeholder="Mis. selesai dicuci mesin 1, dipindah ke rak B2"></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">
              Pindahkan ke <?= htmlspecialchars(Pesanan::getLabelStatus($nextStatus)) ?>
            </button>
          </form>
        <?php else: ?>
          <p style="font-size:13px;color:#15803d;margin:0;font-weight:500;">
            Pesanan telah mencapai tahap akhir (Selesai).
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>