<?php $backUrl = !empty($redirect) ? $redirect : '/pelanggan'; ?>
<div class="page-header">
  <div>
    <h1 class="page-title"><?= htmlspecialchars($title) ?></h1>
    <p class="page-desc">Lengkapi informasi kontak pelanggan untuk keperluan nota dan penjemputan.</p>
  </div>
  <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Kembali</a>
</div>

<div class="panel" style="max-width:680px;">
  <div class="panel-body">
    <form method="post" action="<?= htmlspecialchars($action) ?>">
      <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
      <?php if (!empty($redirect)): ?>
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
      <?php endif; ?>

      <div class="form-grid">
        <div class="form-group">
          <label for="nama">Nama Lengkap</label>
          <input type="text" id="nama" name="nama" value="<?= htmlspecialchars($item['nama'] ?? '') ?>" required>
        </div>
        <div class="form-group">
          <label for="no_telepon">Nomor Telepon</label>
          <input type="text" id="no_telepon" name="no_telepon" value="<?= htmlspecialchars($item['no_telepon'] ?? '') ?>" required>
        </div>
        <div class="form-group full">
          <label for="alamat">Alamat</label>
          <textarea id="alamat" name="alamat" rows="2"><?= htmlspecialchars($item['alamat'] ?? '') ?></textarea>
        </div>
        <div class="form-group full">
          <label for="catatan">Catatan Khusus (Opsional)</label>
          <input type="text" id="catatan" name="catatan" value="<?= htmlspecialchars($item['catatan'] ?? '') ?>" placeholder="Mis. alergi pewangi kuat, pisahkan baju putih">
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Simpan Data</button>
        <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-secondary">Batal</a>
      </div>
    </form>
  </div>
</div>