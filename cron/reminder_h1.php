<?php
/**
 * Cronjob Pengingat Jadwal H-1 otomatis via WhatsApp Gateway Fonnte
 *
 * Cara menjalankan di Linux/cPanel Cron:
 * 0 8 * * * php /path/to/ratna-wedding/cron/reminder_h1.php
 *
 * Cara menjalankan manual di Windows (XAMPP):
 * C:\xampp\php\php.exe "D:\TUGAS AKHIR\cron\reminder_h1.php"
 */

$APP_CONFIG = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($APP_CONFIG['timezone'] ?? 'Asia/Makassar');

require dirname(__DIR__) . '/config/db.php';
require dirname(__DIR__) . '/helpers/functions.php';
require dirname(__DIR__) . '/helpers/integrations.php';

DB::init($APP_CONFIG);

$result = run_h1_reminder_cron();
echo sprintf(
    "[%s] Cron Pengingat H-1 (%s) -> Terkirim: %d | Dilewati: %d\n",
    date('Y-m-d H:i:s'),
    $result['target_date'],
    $result['sent'],
    $result['skipped']
);
