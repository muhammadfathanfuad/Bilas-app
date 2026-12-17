<div style="margin-bottom:20px;">
  <h1 class="page-title">Masuk ke <?= htmlspecialchars(getenv('APP_NAME') ?: 'Bilas') ?></h1>
  <p class="page-desc">Gunakan akun Admin atau Petugas untuk mengelola operasional laundry.</p>
</div>

<form method="post" action="/login">
  <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">

  <div class="form-group">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" placeholder="admin@bilas.local" required autofocus>
  </div>

  <div class="form-group">
    <label for="password">Kata Sandi</label>
    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required>
  </div>

  <button type="submit" class="btn btn-primary btn-block">Masuk</button>
</form>

<div style="margin-top:20px;padding-top:16px;border-top:1px solid #e2e8f0;font-size:12px;color:#64748b;">
  Pelanggan dapat langsung mengecek status cucian tanpa login di <a href="/lacak">Halaman Lacak Pesanan</a>.
</div>