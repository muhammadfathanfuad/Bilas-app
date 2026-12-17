<?php use App\Models\Pesanan; ?>

<div style="margin-bottom:24px;">
  <h1 class="page-title">Lacak Status Pesanan</h1>
  <p class="page-desc">Masukkan kode nota laundry Anda (contoh: <span class="mono">BLS-20261217-001</span>).</p>
</div>

<div class="panel" style="margin-bottom:20px;">
  <div class="panel-body">
    <form method="get" action="/lacak" class="toolbar" id="trackingForm">
      <input type="text" id="trackingKodeInput" name="kode" class="mono" style="flex:1;" value="<?= htmlspecialchars($kodeNota) ?>" placeholder="BLS-20261217-001" required>
      <button type="submit" class="btn btn-primary">Cek Status</button>
      <button type="button" id="openQrScannerBtn" class="btn btn-secondary" aria-expanded="false" aria-controls="qrScannerArea">Scan QR</button>
    </form>

    <div id="qrScannerArea" class="qr-scanner-area" hidden>
      <div class="qr-scanner-header">
        <span style="font-size:13px;font-weight:600;">Arahkan kamera ke QR Code nota</span>
        <button type="button" id="closeQrScannerBtn" class="btn btn-secondary btn-sm">Tutup Kamera</button>
      </div>
      <div class="qr-video-wrap">
        <video id="qrVideo" playsinline muted></video>
      </div>
      <p id="qrScannerStatus" class="form-hint" aria-live="polite" style="margin:8px 0 0;"></p>
    </div>
  </div>
</div>

<?php if ($tidakDitemukan): ?>
  <div class="alert alert-error">Kode nota <strong><?= htmlspecialchars($kodeNota) ?></strong> tidak ditemukan. Periksa kembali penulisan kode nota Anda.</div>
<?php elseif ($pesanan): ?>
  <div class="panel">
    <div class="panel-header">
      <div>
        <div class="mono" style="font-weight:700;font-size:15px;"><?= htmlspecialchars($pesanan['kode_nota']) ?></div>
        <div style="font-size:12px;color:#64748b;"><?= htmlspecialchars($pesanan['pelanggan_nama']) ?> · <?= htmlspecialchars($pesanan['layanan_nama']) ?></div>
      </div>
      <span class="badge badge-<?= htmlspecialchars($pesanan['status']) ?>"><?= htmlspecialchars(Pesanan::getLabelStatus($pesanan['status'])) ?></span>
    </div>
    <div class="panel-body">
      <div class="summary-row"><span>Kuantitas</span><span class="mono"><?= number_format((float) $pesanan['kuantitas'], 2, ',', '.') ?> <?= htmlspecialchars($pesanan['satuan_label']) ?></span></div>
      <div class="summary-row"><span>Estimasi Selesai</span><span class="mono"><?= htmlspecialchars($pesanan['estimasi_selesai'] ?? '—') ?></span></div>
      <div class="summary-row"><span>Pembayaran</span><span class="badge badge-<?= htmlspecialchars($pesanan['status_bayar']) ?>"><?= $pesanan['status_bayar'] === 'lunas' ? 'Lunas' : 'Belum Lunas' ?></span></div>
      <div class="summary-row summary-total"><span>Total Biaya</span><span class="mono">Rp <?= number_format((float) $pesanan['total_biaya'], 0, ',', '.') ?></span></div>

      <h3 style="font-size:13px;margin:20px 0 12px;">Progres Pengerjaan</h3>
      <ul class="timeline">
        <?php foreach ($riwayat as $r): ?>
          <li class="timeline-item">
            <span class="timeline-dot"></span>
            <strong><?= htmlspecialchars(Pesanan::getLabelStatus($r['status'])) ?></strong>
            <div class="timeline-meta mono"><?= htmlspecialchars($r['created_at']) ?></div>
            <?php if (!empty($r['keterangan'])): ?>
              <div style="font-size:13px;color:#334155;margin-top:2px;"><?= htmlspecialchars($r['keterangan']) ?></div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>