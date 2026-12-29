<?php
/**
 * Front Controller — Ratna Wedding
 * Sistem Informasi Reservasi & Manajemen Jadwal Salon Rias Pengantin
 */
session_start();

$APP_CONFIG = require __DIR__ . '/config/app.php';
date_default_timezone_set($APP_CONFIG['timezone'] ?? 'Asia/Makassar');

require __DIR__ . '/config/db.php';
require __DIR__ . '/helpers/functions.php';
require __DIR__ . '/helpers/integrations.php';

DB::init($APP_CONFIG);

// Buat sample SVG bukti transfer agar preview admin transaksi langsung hidup
$demoBuktiDir = __DIR__ . '/uploads/bukti';
if (!is_dir($demoBuktiDir)) {
    @mkdir($demoBuktiDir, 0775, true);
}
$demoSamples = [
    'demo_bukti_1.svg' => ['RP 1.350.000', 'Dinda Permata', 'BRIVA 8801-2401', 'Resepsi VIP'],
    'demo_bukti_2.svg' => ['RP 285.000',   'Dinda Permata', 'BRIVA 8801-2402', 'Prewedding Outdoor'],
    'demo_bukti_3.svg' => ['RP 1.140.000', 'Putri Amelia',  'BRIVA 8801-2403', 'Adat Banjar'],
    'demo_bukti_5.svg' => ['RP 540.000',   'Rina Wulandari','BRIVA 8801-2405', 'Rias Pengantin Akad'],
    'demo_bukti_6.svg' => ['RP 100.000',   'Dinda Permata', 'BRIVA 8801-2406', 'Makeup Wisuda & Pesta'],
];
foreach ($demoSamples as $file => [$nom, $nama, $ref, $layanan]) {
    $path = $demoBuktiDir . '/' . $file;
    if (!file_exists($path)) {
        $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="420" height="520" viewBox="0 0 420 520">
  <rect width="420" height="520" fill="#FAF7F2"/>
  <rect x="24" y="24" width="372" height="472" rx="16" fill="#FFFFFF" stroke="#E5DDD3" stroke-width="2"/>
  <rect x="24" y="24" width="372" height="78" rx="16" fill="#6B2737"/>
  <text x="210" y="60" text-anchor="middle" fill="#FFFFFF" font-family="Arial,sans-serif" font-size="18" font-weight="bold">BUKTI TRANSFER BANK BRI</text>
  <text x="210" y="82" text-anchor="middle" fill="#F3E6E8" font-family="Arial,sans-serif" font-size="12">Simulasi Bukti DP • Ratna Wedding</text>
  <circle cx="210" cy="148" r="28" fill="#E6F4EC"/>
  <path d="M196 148 l10 10 l19 -20" stroke="#1F7A4C" stroke-width="4" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
  <text x="210" y="200" text-anchor="middle" fill="#1F7A4C" font-family="Arial,sans-serif" font-size="15" font-weight="bold">TRANSAKSI BERHASIL</text>
  <text x="210" y="244" text-anchor="middle" fill="#2A2120" font-family="Arial,sans-serif" font-size="28" font-weight="bold">{$nom}</text>
  <line x1="56" y1="274" x2="364" y2="274" stroke="#EAE2D8" stroke-width="1"/>
  <text x="56" y="310" fill="#7D6F6C" font-family="Arial,sans-serif" font-size="13">Pengirim</text>
  <text x="364" y="310" text-anchor="end" fill="#2A2120" font-family="Arial,sans-serif" font-size="13" font-weight="bold">{$nama}</text>
  <text x="56" y="348" fill="#7D6F6C" font-family="Arial,sans-serif" font-size="13">Tujuan</text>
  <text x="364" y="348" text-anchor="end" fill="#2A2120" font-family="Arial,sans-serif" font-size="13" font-weight="bold">Hj. Ratna Dewi (BRI)</text>
  <text x="56" y="386" fill="#7D6F6C" font-family="Arial,sans-serif" font-size="13">Layanan</text>
  <text x="364" y="386" text-anchor="end" fill="#2A2120" font-family="Arial,sans-serif" font-size="13" font-weight="bold">{$layanan}</text>
  <text x="56" y="424" fill="#7D6F6C" font-family="Arial,sans-serif" font-size="13">No. Referensi</text>
  <text x="364" y="424" text-anchor="end" fill="#2A2120" font-family="Arial,sans-serif" font-size="13" font-weight="bold">{$ref}</text>
  <text x="210" y="468" text-anchor="middle" fill="#A1938F" font-family="Arial,sans-serif" font-size="11">Dokumen contoh untuk pratinjau sistem Tugas Akhir</text>
</svg>
SVG;
        @file_put_contents($path, $svg);
    }
}

$route = trim($_GET['r'] ?? 'home', '/');
$route = $route === '' ? 'home' : $route;

// Dispatch controller
$segments = explode('/', $route);
$group = $segments[0] ?? 'home';
$action = $segments[1] ?? 'index';

require __DIR__ . '/controllers/PublicController.php';
require __DIR__ . '/controllers/AuthController.php';
require __DIR__ . '/controllers/PelangganController.php';
require __DIR__ . '/controllers/AdminController.php';
require __DIR__ . '/controllers/KapsterController.php';
require __DIR__ . '/controllers/OwnerController.php';

switch ($group) {
    case 'home':
        PublicController::home($route);
        break;
    case 'layanan':
        if (isset($_GET['id'])) {
            PublicController::layananDetail($route, (int)$_GET['id']);
        } else {
            PublicController::layanan($route);
        }
        break;
    case 'jadwal':
        PublicController::jadwal($route);
        break;
    case 'auth':
        AuthController::handle($action, $route);
        break;
    case 'pelanggan':
        PelangganController::handle($action, $route);
        break;
    case 'admin':
        AdminController::handle($action, $route);
        break;
    case 'kapster':
        KapsterController::handle($action, $route);
        break;
    case 'owner':
        OwnerController::handle($action, $route);
        break;
    default:
        http_response_code(404);
        PublicController::home('home');
        break;
}
