<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$appName = getenv('APP_NAME') ?: 'Bilas';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($title ?? $appName) ?> — <?= htmlspecialchars($appName) ?></title>
  <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
  <div class="app-shell" id="appShell">
    <script>
      if (localStorage.getItem('bilas_sidebar_collapsed') === '1') {
        document.getElementById('appShell').classList.add('sidebar-collapsed');
      }
    </script>
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-top">
        <div class="brand">
          <span class="brand-logo" aria-hidden="true">B</span>
          <div class="brand-text">
            <span class="brand-name"><?= htmlspecialchars($appName) ?></span>
            <span class="brand-sub">Operasional Laundry</span>
          </div>
        </div>
        <button
          type="button"
          class="sidebar-toggle"
          id="sidebarToggle"
          aria-expanded="true"
          aria-controls="appSidebar"
          aria-label="Tutup sidebar"
          title="Buka/Tutup sidebar"
        >
          <svg class="icon-svg" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="2"/>
            <path d="M9 3v18"/>
            <path class="toggle-arrow" d="m15 9-3 3 3 3"/>
          </svg>
        </button>
      </div>

      <nav aria-label="Menu Utama">
        <ul class="nav-list">
          <li>
            <a class="nav-link <?= $path === '/dashboard' ? 'active' : '' ?>" href="/dashboard" title="Ringkasan">
              <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="9" rx="1"/>
                <rect x="14" y="3" width="7" height="5" rx="1"/>
                <rect x="14" y="12" width="7" height="9" rx="1"/>
                <rect x="3" y="16" width="7" height="5" rx="1"/>
              </svg>
              <span class="nav-text">Ringkasan</span>
            </a>
          </li>
          <li>
            <a class="nav-link <?= str_starts_with($path, '/pesanan') ? 'active' : '' ?>" href="/pesanan" title="Pesanan">
              <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                <path d="M14 2v6h6"/>
                <path d="M16 13H8"/>
                <path d="M16 17H8"/>
                <path d="M10 9H8"/>
              </svg>
              <span class="nav-text">Pesanan</span>
            </a>
          </li>
          <li>
            <a class="nav-link <?= str_starts_with($path, '/pelanggan') ? 'active' : '' ?>" href="/pelanggan" title="Pelanggan">
              <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
              </svg>
              <span class="nav-text">Pelanggan</span>
            </a>
          </li>
          <li>
            <a class="nav-link <?= str_starts_with($path, '/layanan') ? 'active' : '' ?>" href="/layanan" title="Layanan">
              <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                <line x1="7" y1="7" x2="7.01" y2="7"/>
              </svg>
              <span class="nav-text">Layanan</span>
            </a>
          </li>
          <li>
            <a class="nav-link" href="/lacak" target="_blank" rel="noopener" title="Halaman Lacak Publik">
              <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"/>
                <path d="m21 21-4.3-4.3"/>
              </svg>
              <span class="nav-text">Halaman Lacak Publik</span>
            </a>
          </li>
        </ul>
      </nav>

      <div class="sidebar-footer">
        <?php if (!empty($currentUser)): ?>
          <div class="user-meta">
            <div class="user-name"><?= htmlspecialchars($currentUser->getNama()) ?></div>
            <div class="user-role"><?= htmlspecialchars($currentUser->getLabelPeran()) ?></div>
          </div>
          <form method="post" action="/logout">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken) ?>">
            <button type="submit" class="btn btn-secondary btn-sm btn-block logout-btn" title="Keluar">
              <svg class="nav-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
              </svg>
              <span class="btn-text">Keluar</span>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </aside>

    <main class="main-area">
      <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
          <?= htmlspecialchars($flash['message']) ?>
        </div>
      <?php endif; ?>
      <?= $content ?>
    </main>
  </div>
  <script src="/assets/js/qrcode.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>