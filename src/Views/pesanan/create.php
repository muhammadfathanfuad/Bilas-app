<div class="page-header">
  <div>
    <h1 class="page-title">Catat Pesanan Baru</h1>
    <p class="page-desc">Biaya dihitung otomatis oleh sistem berdasarkan tipe layanan, kuantitas, dan opsi tambahan.</p>
  </div>
  <a href="/pesanan" class="btn btn-secondary">Kembali</a>
</div>

<form method="post" action="/pesanan" id="orderCreateForm" novalidate>
  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">

  <div class="split-grid">
    <div class="panel">
      <div class="panel-header"><h2 class="panel-title">Detail Penerimaan</h2></div>
      <div class="panel-body">
        <div class="form-group">
          <div class="label-row">
            <label for="pelanggan_id">Pelanggan</label>
            <a href="/pelanggan/tambah?redirect=/pesanan/tambah" class="inline-action-link" id="addCustomerFromOrder">+ Pelanggan Baru</a>
          </div>
          <select id="pelanggan_id" name="pelanggan_id" data-error="pelanggan_error" aria-invalid="false" required>
            <option value="">-- Pilih pelanggan --</option>
            <?php foreach ($pelanggan as $p): ?>
              <option value="<?= (int) $p['id'] ?>" <?= ((int) ($selectedPelangganId ?? 0) === (int) $p['id']) ? 'selected' : '' ?>><?= htmlspecialchars($p['nama']) ?> (<?= htmlspecialchars($p['no_telepon']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <p id="pelanggan_error" class="field-error" hidden>Silakan pilih pelanggan terlebih dahulu.</p>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="layanan_id">Layanan</label>
            <select id="layanan_id" name="layanan_id" required>
              <?php foreach ($layanan as $l): ?>
                <option
                  value="<?= (int) $l['id'] ?>"
                  data-harga="<?= (float) $l['harga_satuan'] ?>"
                  data-tipe="<?= htmlspecialchars($l['tipe']) ?>"
                  data-satuan="<?= htmlspecialchars($l['satuan_label']) ?>">
                  <?= htmlspecialchars($l['nama']) ?> — Rp <?= number_format((float) $l['harga_satuan'], 0, ',', '.') ?>/<?= htmlspecialchars($l['satuan_label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="kuantitas">Berat / Jumlah (<span id="satuan_label">kg</span>)</label>
            <input type="number" id="kuantitas" name="kuantitas" step="0.1" min="0.1" value="" placeholder="Contoh: 2.5" aria-describedby="aturan_label" aria-invalid="false" data-error="kuantitas_error" required>
            <p id="kuantitas_error" class="field-error" hidden></p>
            <span class="form-hint" id="aturan_label"></span>
          </div>
        </div>

        <div class="form-group">
          <label>Opsi Tambahan</label>
          <?php foreach ($opsi as $o): ?>
            <label class="checkbox-row">
              <span class="checkbox-left">
                <input
                  type="checkbox"
                  class="opsi-checkbox"
                  name="opsi_ids[]"
                  value="<?= (int) $o['id'] ?>"
                  data-tipe="<?= htmlspecialchars($o['tipe_biaya']) ?>"
                  data-nilai="<?= (float) $o['nilai'] ?>">
                <?= htmlspecialchars($o['nama']) ?>
              </span>
              <span class="mono" style="font-size:12px;color:#475569;">
                <?= $o['tipe_biaya'] === 'persentase'
                    ? '+' . number_format((float) $o['nilai'], 0) . '%'
                    : '+Rp ' . number_format((float) $o['nilai'], 0, ',', '.') ?>
              </span>
            </label>
          <?php endforeach; ?>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label for="status_bayar">Status Pembayaran Awal</label>
            <select id="status_bayar" name="status_bayar">
              <option value="belum_lunas">Belum Lunas (Bayar saat ambil)</option>
              <option value="lunas">Lunas</option>
            </select>
          </div>
          <div class="form-group">
            <label for="catatan">Catatan Pakaian</label>
            <input type="text" id="catatan" name="catatan" placeholder="Mis. noda di lengan kiri">
          </div>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-header"><h2 class="panel-title">Ringkasan Biaya</h2></div>
      <div class="panel-body">
        <div class="summary-row">
          <span>Harga Dasar</span>
          <span class="mono" id="est_dasar">Rp 0</span>
        </div>
        <div class="summary-row">
          <span>Biaya Tambahan</span>
          <span class="mono" id="est_tambahan">Rp 0</span>
        </div>
        <div class="summary-row summary-total">
          <span>Estimasi Total</span>
          <span class="mono" id="est_total">Rp 0</span>
        </div>
        <p class="form-hint" style="margin:12px 0 16px;">Total resmi dihitung ulang di sisi server saat pesanan disimpan.</p>
        <button type="submit" class="btn btn-primary btn-block">Simpan Pesanan</button>
      </div>
    </div>
  </div>
</form>