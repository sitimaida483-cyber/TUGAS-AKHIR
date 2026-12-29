<?php $activeUser = current_user(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Beranda') ?> — <?= e(app_config('app_name')) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body>
  <?php if (!DB::isMysql()): ?>
    <div class="demo-banner">
      <strong>Mode Preview Demo</strong> — Data berjalan di <code>database/demo_store.json</code>. Nyalakan MySQL &amp; impor <code>database/ratna_wedding.sql</code> untuk mode database penuh.
    </div>
  <?php endif; ?>

  <header class="site-header">
    <div class="container site-nav">
      <a href="<?= url('home') ?>" class="brand">
        <span class="brand-mark">RW</span>
        <span class="brand-text">
          <strong>Ratna Wedding</strong>
          <span>Bridal &amp; Salon Rias</span>
        </span>
      </a>

      <nav class="nav-links">
        <a href="<?= url('home') ?>" class="<?= ($currentRoute ?? '') === 'home' ? 'active' : '' ?>">Beranda</a>
        <a href="<?= url('layanan') ?>" class="<?= ($currentRoute ?? '') === 'layanan' ? 'active' : '' ?>">Layanan</a>
        <a href="<?= url('jadwal') ?>" class="<?= ($currentRoute ?? '') === 'jadwal' ? 'active' : '' ?>">Jadwal Tersedia</a>
      </nav>

      <div class="nav-actions">
        <?php if ($activeUser): ?>
          <a href="<?= url(dashboard_route_for($activeUser['role'])) ?>" class="btn btn-primary btn-sm">Dashboard <?= e(ucfirst($activeUser['role'])) ?></a>
        <?php else: ?>
          <a href="<?= url('auth/login') ?>" class="btn btn-outline btn-sm">Masuk</a>
          <a href="<?= url('auth/register') ?>" class="btn btn-primary btn-sm">Daftar</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <?php if (!empty($_SESSION['flash'])): ?>
    <div class="container mt-3">
      <?php require __DIR__ . '/../shared/flash.php'; ?>
    </div>
  <?php endif; ?>

  <main>
    <?= $content ?>
  </main>

  <footer class="site-footer">
    <div class="container">
      <div class="footer-grid">
        <div>
          <h4>Ratna Wedding</h4>
          <p style="margin:0;max-width:340px;font-size:13.5px;">Salon rias pengantin terpercaya di Tanah Laut dengan sistem reservasi daring, sinkronisasi Google Calendar API, dan notifikasi otomatis WhatsApp Gateway Fonnte.</p>
        </div>
        <div>
          <h4>Navigasi</h4>
          <div style="display:flex;flex-direction:column;gap:8px;font-size:13.5px;">
            <a href="<?= url('home') ?>">Beranda</a>
            <a href="<?= url('layanan') ?>">Layanan &amp; Paket Rias</a>
            <a href="<?= url('jadwal') ?>">Cek Jadwal Tersedia</a>
            <a href="<?= url('auth/login') ?>">Masuk Akun</a>
          </div>
        </div>
        <div>
          <h4>Kontak Studio</h4>
          <p style="margin:0 0 6px;font-size:13.5px;"><?= e(app_config('address')) ?></p>
          <p style="margin:0 0 6px;font-size:13.5px;">WhatsApp: <?= e(app_config('phone')) ?></p>
          <p style="margin:0;font-size:13.5px;">Instagram: <?= e(app_config('instagram')) ?></p>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; <?= date('Y') ?> Ratna Wedding. Sistem Informasi Tugas Akhir — Siti Maida (2401301074).</span>
        <span>Politeknik Negeri Tanah Laut</span>
      </div>
    </div>
  </footer>

  <script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
