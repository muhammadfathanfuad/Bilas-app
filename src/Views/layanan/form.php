<div class="page-header">
  <div>
    <h1 class="page-title"><?= htmlspecialchars($title) ?></h1>
    <p class="page-desc">Tipe layanan menentukan strategi kalkulasi harga secara otomatis (kiloan vs satuan).</p>
  </div>
  <a href="/layanan" class="btn btn-secondary">Kembali</a>
</div>

<div class="panel" style="max-width:680px;">
  <div class="panel-body">
    <form method="post" action="<?= htmlspecialchars($action) ?>">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">

      <div class="form-grid">
        <div class="form-group">
          <label for="kode">Kode Layanan</label>
          <input type="text" id="kode" name="kode" class="mono" value="<?= htmlspecialchars($item['kode'] ?? '') ?>" placeholder="KLN-CKS" required>
        </div>
        <div class="form-group">
          <label for="tipe">Tipe Perhitungan</label>
          <select id="tipe" name="tipe" required>
            <option value="kiloan" <?= ($item['tipe'] ?? '') === 'kiloan' ? 'selected' : '' ?>>Kiloan (per kg)</option>
            <option value="satuan" <?= ($item['tipe'] ?? '') === 'satuan' ? 'selected' : '' ?>>Satuan (per pcs)</option>
          </select>
        </div>
        <div class="form-group full">
          <label for="nama">Nama Layanan</label>
          <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($item['nama'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="harga_satuan">Harga Satuan (Rp)</label>
          <input type="number" id="harga_satuan" name="harga_satuan" step="100" min="100" value="<?= htmlspecialchars((string) ($item['harga_satuan'] ?? '')) ?>" required>
        </div>
        <div class="form-group">
          <label for="estimasi_jam">Estimasi Selesai (Jam)</label>
          <input type="number" id="estimasi_jam" name="estimasi_jam" min="1" value="<?= htmlspecialchars((string) ($item['estimasi_jam'] ?? '48')) ?>" required>
        </div>
        <div class="form-group full">
          <label for="deskripsi">Deskripsi Ringkas</label>
          <textarea id="deskripsi" name="deskripsi" rows="2"><?= htmlspecialchars($item['deskripsi'] ?? '') ?></textarea>
        </div>
        <div class="form-group full">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
            <input type="checkbox" name="aktif" value="1" <?= !isset($item) || (int) $item['aktif'] === 1 ? 'checked' : '' ?>>
            Layanan aktif dan tersedia untuk transaksi baru
          </label>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Layanan</button>
        <a href="/layanan" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>