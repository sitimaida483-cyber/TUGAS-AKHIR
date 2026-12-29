<?php
$activeUser = current_user();
$role = $activeUser['role'] ?? 'pelanggan';
$route = $currentRoute ?? '';

$icons = [
    'home'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>',
    'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
    'spark'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3l2.2 6.2L20.5 11l-6.3 2.2L12 19.5l-2.2-6.3L3.5 11l6.3-1.8z"/></svg>',
    'book'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5a2 2 0 0 1 2-2h14v18H6a2 2 0 0 1-2-2z"/><path d="M8 7h8M8 11h8"/></svg>',
    'users'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'tag'      => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/></svg>',
    'wallet'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>',
    'chart'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 3 5-6"/></svg>',
    'bell'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
    'award'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="5"/><path d="M8.5 13.5 7 22l5-3 5 3-1.5-8.5"/></svg>',
    'user'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
    'logout'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>',
    'check'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
];

$menus = [
    'admin' => [
        ['label' => 'Menu Utama', 'items' => [
            ['r' => 'admin/dashboard', 'text' => 'Dashboard', 'icon' => 'home'],
            ['r' => 'admin/reservasi', 'text' => 'Kelola Reservasi', 'icon' => 'book'],
            ['r' => 'admin/transaksi', 'text' => 'Transaksi & DP', 'icon' => 'wallet'],
        ]],
        ['label' => 'Master Data', 'items' => [
            ['r' => 'admin/users',     'text' => 'Akun Pengguna', 'icon' => 'user'],
            ['r' => 'admin/pelanggan', 'text' => 'Data Pelanggan', 'icon' => 'users'],
            ['r' => 'admin/kapster',   'text' => 'Data Kapster', 'icon' => 'spark'],
            ['r' => 'admin/layanan',   'text' => 'Layanan & Paket', 'icon' => 'tag'],
            ['r' => 'admin/jadwal',    'text' => 'Jadwal Kapster', 'icon' => 'calendar'],
        ]],
        ['label' => 'Loyalitas & Integrasi', 'items' => [
            ['r' => 'admin/membership',      'text' => 'Membership', 'icon' => 'award'],
            ['r' => 'admin/diskon',          'text' => 'Skema Diskon', 'icon' => 'tag'],
            ['r' => 'admin/google_calendar', 'text' => 'Google Calendar', 'icon' => 'calendar'],
            ['r' => 'admin/notifikasi',      'text' => 'WhatsApp Gateway', 'icon' => 'bell'],
            ['r' => 'admin/laporan',         'text' => 'Laporan', 'icon' => 'chart'],
        ]],
    ],
    'owner' => [
        ['label' => 'Ringkasan Usaha', 'items' => [
            ['r' => 'owner/dashboard',          'text' => 'Dashboard Usaha', 'icon' => 'home'],
            ['r' => 'owner/laporan_reservasi',  'text' => 'Laporan Reservasi', 'icon' => 'book'],
            ['r' => 'owner/laporan_pendapatan', 'text' => 'Laporan Pendapatan', 'icon' => 'chart'],
            ['r' => 'owner/rekap_transaksi',    'text' => 'Rekap Transaksi', 'icon' => 'wallet'],
            ['r' => 'owner/layanan_populer',    'text' => 'Terpopuler & Best Seller', 'icon' => 'award'],
        ]],
    ],
    'kapster' => [
        ['label' => 'Operasional Harian', 'items' => [
            ['r' => 'kapster/dashboard', 'text' => 'Dashboard', 'icon' => 'home'],
            ['r' => 'kapster/jadwal',    'text' => 'Jadwal Kerja', 'icon' => 'calendar'],
            ['r' => 'kapster/harian',    'text' => 'Reservasi & Check-in', 'icon' => 'check'],
            ['r' => 'kapster/populer',   'text' => 'Layanan Terpopuler', 'icon' => 'award'],
        ]],
    ],
    'pelanggan' => [
        ['label' => 'Reservasi Saya', 'items' => [
            ['r' => 'pelanggan/dashboard',  'text' => 'Dashboard', 'icon' => 'home'],
            ['r' => 'pelanggan/layanan',    'text' => 'Lihat Layanan', 'icon' => 'spark'],
            ['r' => 'pelanggan/jadwal',     'text' => 'Jadwal Tersedia', 'icon' => 'calendar'],
            ['r' => 'pelanggan/reservasi',  'text' => 'Buat Reservasi', 'icon' => 'book'],
            ['r' => 'pelanggan/riwayat',    'text' => 'Riwayat Reservasi', 'icon' => 'wallet'],
        ]],
        ['label' => 'Akun & Benefit', 'items' => [
            ['r' => 'pelanggan/membership', 'text' => 'Status Membership', 'icon' => 'award'],
            ['r' => 'pelanggan/profil',     'text' => 'Ubah Profil', 'icon' => 'user'],
        ]],
    ],
];
$roleMenu = $menus[$role] ?? $menus['pelanggan'];
$initials = strtoupper(substr($activeUser['nama'] ?? 'U', 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Dashboard') ?> — Ratna Wedding</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body>
  <div class="app-shell">
    <aside class="sidebar" id="appSidebar">
      <div class="sidebar-brand">
        <span class="brand-mark" style="width:38px;height:38px;font-size:17px;">RW</span>
        <div>
          <strong>Ratna Wedding</strong>
          <span>Panel <?= e(ucfirst($role)) ?></span>
        </div>
      </div>

      <nav class="sidebar-nav">
        <?php foreach ($roleMenu as $group): ?>
          <div class="sidebar-label"><?= e($group['label']) ?></div>
          <?php foreach ($group['items'] as $item): ?>
            <a href="<?= url($item['r']) ?>" class="sidebar-link <?= is_nav_active($item['r'], $route) ? 'active' : '' ?>">
              <?= $icons[$item['icon']] ?? '' ?>
              <span><?= e($item['text']) ?></span>
            </a>
          <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="sidebar-label">Lainnya</div>
        <a href="<?= url('home') ?>" class="sidebar-link">
          <?= $icons['spark'] ?>
          <span>Halaman Publik</span>
        </a>
      </nav>

      <div class="sidebar-footer">
        <div class="sidebar-user">
          <div class="avatar-circle"><?= e($initials) ?></div>
          <div style="min-width:0;">
            <div style="font-size:13px;font-weight:600;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($activeUser['nama'] ?? '') ?></div>
            <div style="font-size:11px;color:#e8c980;text-transform:capitalize;"><?= e($role) ?></div>
          </div>
        </div>
        <form method="post" action="<?= url('auth/logout') ?>" data-confirm="Yakin ingin keluar dari sesi akun?">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="sidebar-link">
            <?= $icons['logout'] ?>
            <span>Keluar</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="app-main">
      <header class="topbar">
        <div class="topbar-left">
          <button type="button" id="sidebarToggle" class="mobile-toggle" aria-label="Buka menu">Menu</button>
          <div class="topbar-title"><?= e($pageTitle ?? 'Dashboard') ?></div>
        </div>
        <div class="topbar-right">
          <span class="mode-pill <?= DB::isMysql() ? 'mysql' : '' ?>">
            <?= DB::isMysql() ? 'MySQL Aktif' : 'Demo Preview' ?>
          </span>
          <span class="text-muted" style="font-size:12.5px;"><?= tgl_indo(date('Y-m-d'), true) ?></span>
        </div>
      </header>

      <div class="content-wrap">
        <?php require __DIR__ . '/../shared/flash.php'; ?>
        <?= $content ?>
      </div>
    </div>
  </div>

  <!-- Modal preview gambar bukti pembayaran -->
  <div class="modal-backdrop" id="buktiPreviewModal">
    <div class="modal-box" style="max-width:460px;">
      <div class="modal-head">
        <h3>Bukti Pembayaran</h3>
        <button type="button" class="alert-close" data-modal-close>&times;</button>
      </div>
      <div class="modal-body text-center">
        <img id="buktiPreviewImg" src="" alt="Bukti pembayaran" style="margin:0 auto;border-radius:10px;max-height:70vh;">
      </div>
    </div>
  </div>

  <script src="<?= asset('assets/js/app.js') ?>"></script>
</body>
</html>
