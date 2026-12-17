<?php $appName = getenv('APP_NAME') ?: 'Bilas'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? 'Lacak Pesanan') ?> — <?= htmlspecialchars($appName) ?></title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
  <header class="public-nav">
    <a href="/lacak" class="public-brand">
      <span class="brand-logo" aria-hidden="true"><?= htmlspecialchars(strtoupper(substr($appName, 0, 1))) ?></span>
      <span class="public-brand-name"><?= htmlspecialchars($appName) ?></span>
    </a>
    <div>
      <?php if (!empty($currentUser) && $currentUser->getRole() !== 'pelanggan'): ?>
        <a href="/dashboard" class="btn btn-secondary btn-sm">Buka Dashboard</a>
      <?php else: ?>
        <a href="/login" class="btn btn-secondary btn-sm">Masuk Petugas / Admin</a>
      <?php endif; ?>
    </div>
  </header>
  <main class="public-wrap">
    <?php if (!empty($flash)): ?>
      <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
        <?= htmlspecialchars($flash['message']) ?>
      </div>
    <?php endif; ?>
    <?= $content ?>
  </main>
  <script src="/assets/js/jsqr.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>