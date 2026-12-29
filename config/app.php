<?php
/**
 * Konfigurasi Aplikasi Ratna Wedding
 */
$envValues = [];
$envPath = dirname(__DIR__) . '/.env';
if (is_file($envPath)) {
    $parsedEnv = parse_ini_file($envPath, false, INI_SCANNER_RAW);
    if ($parsedEnv === false) {
        throw new RuntimeException('File .env tidak valid. Periksa format key=value.');
    }
    $envValues = $parsedEnv;
}
$env = static function (string $key, string $default = '') use ($envValues): string {
    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }
    return isset($envValues[$key]) ? (string)$envValues[$key] : $default;
};

return [
    'app_name'        => 'Ratna Wedding',
    'app_tagline'     => 'Sistem Informasi Reservasi & Manajemen Jadwal Salon Rias Pengantin',
    'address'         => 'Desa Kandangan Baru, Kec. Panyipatan, Kab. Tanah Laut, Kalimantan Selatan',
    'phone'           => '0812-5000-1001',
    'instagram'       => '@ratnawedding.tala',
    'email'           => 'halo@ratnawedding.id',
    'bank_info'       => 'BRI 4512-01-009812-53-4 a.n. Ratna Dewi',
    'dp_percentage'   => 30, // Persentase DP minimal 30%

    // Konfigurasi MySQL (Laragon / XAMPP)
    'db' => [
        'host'     => $env('DB_HOST', '127.0.0.1'),
        'port'     => $env('DB_PORT', '3306'),
        'database' => $env('DB_DATABASE', 'ratna_wedding'),
        'username' => $env('DB_USERNAME', 'root'),
        'password' => $env('DB_PASSWORD'),
        'charset'  => $env('DB_CHARSET', 'utf8mb4'),
    ],
    'db_mode' => $env('DB_MODE', 'auto'), // 'auto' | 'mysql' | 'demo'

    // Konfigurasi WhatsApp Gateway Fonnte
    // Isi 'fonnte_token' dengan API token dari https://fonnte.com lalu ubah 'fonnte_mode' => 'live'
    'fonnte_mode'     => $env('FONNTE_MODE', 'simulation'), // 'simulation' | 'live'
    'fonnte_token'    => $env('FONNTE_TOKEN'),
    'fonnte_url'      => $env('FONNTE_URL', 'https://api.fonnte.com/send'),

    // Konfigurasi Google Calendar API
    // Isi kredensial OAuth / Service Account lalu ubah 'gcal_mode' => 'live'
    'gcal_mode'       => $env('GCAL_MODE', 'simulation'), // 'simulation' | 'live'
    'gcal_calendar_id'=> $env('GCAL_CALENDAR_ID', 'primary'),
    'gcal_access_token' => $env('GCAL_ACCESS_TOKEN'),

    'timezone'        => 'Asia/Makassar', // WITA (Kalimantan Selatan)
];
