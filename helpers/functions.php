<?php
/**
 * Helper Umum Aplikasi Ratna Wedding
 */

function app_config(?string $key = null, $default = null)
{
    global $APP_CONFIG;
    if ($key === null) {
        return $APP_CONFIG;
    }
    return $APP_CONFIG[$key] ?? $default;
}

function base_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = trim(str_replace('\\', '/', dirname($script)), '/.');
    return $dir === '' ? '' : '/' . $dir;
}

function url(string $route = '', array $params = []): string
{
    $base = base_path() . '/index.php';
    if ($route !== '') {
        $params = array_merge(['r' => $route], $params);
    }
    return $base . ($params ? '?' . http_build_query($params) : '');
}

function asset(string $path): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function action_icon(string $name): string
{
    static $icons = [
        'edit' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 20h9"/><path d="m16.5 3.5 4 4L8 20l-5 1 1-5z"/></svg>',
        'delete' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="m19 6-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>',
    ];

    if (!isset($icons[$name])) {
        throw new InvalidArgumentException('Ikon aksi tidak dikenal.');
    }

    return $icons[$name];
}

function rupiah($amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function tgl_indo(?string $date, bool $withDay = false): string
{
    if (!$date) return '-';
    $ts = strtotime($date);
    if (!$ts) return $date;
    $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $str = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    return $withDay ? $hari[(int)date('w', $ts)] . ', ' . $str : $str;
}

function jam_fmt(?string $time): string
{
    if (!$time) return '-';
    return substr($time, 0, 5) . ' WITA';
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function redirect(string $route, array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = DB::find('user', $_SESSION['user_id']);
    if (!$user || ($user['status'] ?? 'aktif') !== 'aktif') {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function require_role(array $roles): array
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.');
        redirect('auth/login');
    }
    if (!in_array($user['role'], $roles, true)) {
        flash('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect(dashboard_route_for($user['role']));
    }
    return $user;
}

function dashboard_route_for(string $role): string
{
    return match ($role) {
        'admin'     => 'admin/dashboard',
        'owner'     => 'owner/dashboard',
        'kapster'   => 'kapster/dashboard',
        default     => 'pelanggan/dashboard',
    };
}

function current_pelanggan(array $user): ?array
{
    return DB::findBy('pelanggan', 'id_user', $user['id_user']);
}

function current_kapster(array $user): ?array
{
    return DB::findBy('kapster', 'id_user', $user['id_user']);
}

function status_badge_class(string $status): string
{
    $s = strtolower(trim($status));
    return match ($s) {
        'selesai', 'lunas', 'hadir', 'terkirim', 'aktif', 'tersedia' => 'badge-success',
        'terkonfirmasi', 'dp terverifikasi' => 'badge-info',
        'diproses' => 'badge-purple',
        'menunggu', 'belum hadir', 'belum dibayar', 'terpesan' => 'badge-warning',
        'dibatalkan', 'ditolak', 'gagal', 'nonaktif' => 'badge-danger',
        default => 'badge-neutral',
    };
}

function render_view(string $view, array $data = [], ?string $layout = null): void
{
    extract($data, EXTR_SKIP);
    $viewFile = dirname(__DIR__) . '/views/' . $view . '.php';
    if (!file_exists($viewFile)) {
        http_response_code(404);
        echo "View tidak ditemukan: " . e($view);
        return;
    }

    if ($layout) {
        ob_start();
        require $viewFile;
        $content = ob_get_clean();
        require dirname(__DIR__) . '/views/layouts/' . $layout . '.php';
    } else {
        require $viewFile;
    }
}

function is_nav_active(string $target, string $currentRoute): bool
{
    return $currentRoute === $target || str_starts_with($currentRoute, $target . '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
        redirect($_GET['r'] ?? 'home');
    }
}

/**
 * Hitung diskon membership otomatis berdasarkan jumlah reservasi selesai/berhasil
 */
function calculate_member_discount(int $idPelanggan): array
{
    $reservasi = DB::where('reservasi', ['id_pelanggan' => $idPelanggan]);
    $completedCount = count(array_filter($reservasi, fn($r) => $r['status_reservasi'] === 'selesai'));

    $skemas = DB::where('skema_diskon', ['status' => 'aktif'], 'minimal_reservasi', 'ASC');
    $eligible = null;
    $nextTier = null;

    foreach ($skemas as $sk) {
        if ($completedCount >= (int)$sk['minimal_reservasi']) {
            $eligible = $sk;
        } elseif ($nextTier === null) {
            $nextTier = $sk;
        }
    }

    // Sinkronisasi tabel membership otomatis
    $existing = DB::findBy('membership', 'id_pelanggan', $idPelanggan);
    if ($eligible) {
        if ($existing) {
            if ((int)$existing['id_skema_diskon'] !== (int)$eligible['id_skema_diskon'] && $existing['status'] === 'aktif') {
                DB::update('membership', $existing['id_membership'], ['id_skema_diskon' => (int)$eligible['id_skema_diskon']]);
            }
        } else {
            DB::insert('membership', [
                'id_pelanggan'    => $idPelanggan,
                'id_skema_diskon' => (int)$eligible['id_skema_diskon'],
                'tanggal_daftar'  => date('Y-m-d'),
                'status'          => 'aktif',
            ]);
            $existing = DB::findBy('membership', 'id_pelanggan', $idPelanggan);
        }
    }

    $percent = 0.0;
    if ($existing && ($existing['status'] ?? 'aktif') === 'aktif') {
        $skemaObj = DB::find('skema_diskon', $existing['id_skema_diskon']);
        if ($skemaObj && $skemaObj['status'] === 'aktif') {
            $eligible = $skemaObj;
            $percent = (float)$skemaObj['presentase_diskon'];
        }
    }

    return [
        'completed_count' => $completedCount,
        'membership'      => $existing,
        'active_tier'     => $eligible,
        'next_tier'       => $nextTier,
        'discount_percent'=> $percent,
    ];
}

/**
 * Ambil data reservasi yang sudah di-join dengan pelanggan, kapster, layanan, transaksi
 */
function enrich_reservations(array $rows): array
{
    $pelangganMap = [];
    foreach (DB::all('pelanggan') as $p) $pelangganMap[$p['id_pelanggan']] = $p;
    $kapsterMap = [];
    foreach (DB::all('kapster') as $k) $kapsterMap[$k['id_kapster']] = $k;
    $layananMap = [];
    foreach (DB::all('layanan') as $l) $layananMap[$l['id_layanan']] = $l;
    $trxMap = [];
    foreach (DB::all('transaksi') as $t) $trxMap[$t['id_reservasi']] = $t;

    foreach ($rows as &$r) {
        $r['pelanggan'] = $pelangganMap[$r['id_pelanggan']] ?? null;
        $r['kapster']   = $kapsterMap[$r['id_kapster']] ?? null;
        $r['layanan']   = $layananMap[$r['id_layanan']] ?? null;
        $r['transaksi'] = $trxMap[$r['id_reservasi']] ?? null;
    }
    return $rows;
}

/**
 * Cek bentrok jadwal kapster pada tanggal & jam tertentu
 */
function service_duration_minutes(array $service): int
{
    if (preg_match('/(\d+)/', (string)($service['durasi'] ?? ''), $matches)) {
        return max(1, (int)$matches[1]);
    }
    return 120;
}

function has_schedule_conflict(
    int $idKapster,
    string $tanggal,
    string $jamMulai,
    ?int $excludeReservasiId = null,
    int $durationMinutes = 120
): bool {
    $existing = DB::where('reservasi', [
        'id_kapster'    => $idKapster,
        'tanggal_acara' => $tanggal,
    ]);
    $targetStart = strtotime($tanggal . ' ' . $jamMulai);
    if ($targetStart === false) {
        return true;
    }
    $targetEnd = $targetStart + max(1, $durationMinutes) * 60;

    foreach ($existing as $r) {
        if ($excludeReservasiId && (int)$r['id_reservasi'] === $excludeReservasiId) continue;
        if ($r['status_reservasi'] === 'dibatalkan') continue;
        $existingStart = strtotime($tanggal . ' ' . $r['jam_acara']);
        if ($existingStart === false) {
            continue;
        }
        $service = DB::find('layanan', (int)$r['id_layanan']);
        $existingEnd = $existingStart + service_duration_minutes($service ?? []) * 60;
        if ($targetStart < $existingEnd && $targetEnd > $existingStart) {
            return true;
        }
    }
    return false;
}

function create_reservation_from_slot(
    int $idPelanggan,
    int $idLayanan,
    int $idJadwal,
    string $catatan = '',
    string $metodePembayaran = 'Transfer Bank BRI',
    ?string $buktiPembayaran = null
): array {
    $pelanggan = DB::find('pelanggan', $idPelanggan);
    $layanan = DB::find('layanan', $idLayanan);
    $jadwal = DB::find('jadwal_kapster', $idJadwal);
    if (!$pelanggan || !$layanan || $layanan['status'] !== 'aktif' || !$jadwal) {
        throw new RuntimeException('Pelanggan, layanan, atau jadwal tidak valid.');
    }
    if ($jadwal['status'] !== 'tersedia' || $jadwal['tanggal'] < date('Y-m-d')) {
        throw new RuntimeException('Jadwal tersebut sudah tidak tersedia. Silakan pilih slot lain.');
    }

    $kapster = DB::find('kapster', (int)$jadwal['id_kapster']);
    if (!$kapster || $kapster['status'] !== 'aktif') {
        throw new RuntimeException('Kapster pada jadwal ini tidak aktif.');
    }

    $duration = service_duration_minutes($layanan);
    $slotStart = strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_mulai']);
    $slotEnd = strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_selesai']);
    if ($slotStart === false || $slotEnd === false || $slotEnd - $slotStart < $duration * 60) {
        throw new RuntimeException('Durasi layanan melebihi waktu yang tersedia pada slot ini.');
    }
    if (!in_array($metodePembayaran, ['Transfer Bank BRI', 'Tunai'], true)) {
        throw new RuntimeException('Metode pembayaran tidak valid.');
    }
    if (strlen($catatan) > 2000) {
        throw new RuntimeException('Catatan maksimal 2.000 karakter.');
    }

    $member = calculate_member_discount($idPelanggan);
    $totalHarga = (float)$layanan['harga'];
    $diskonPct = (float)$member['discount_percent'];
    $diskonRp = round($totalHarga * ($diskonPct / 100));
    $totalBayar = max(0, $totalHarga - $diskonRp);
    $nominalDp = round($totalBayar * ((float)app_config('dp_percentage', 30) / 100));

    $idReservasi = DB::transaction(function () use (
        $jadwal,
        $kapster,
        $duration,
        $pelanggan,
        $layanan,
        $catatan,
        $metodePembayaran,
        $buktiPembayaran,
        $totalHarga,
        $diskonRp,
        $totalBayar,
        $nominalDp
    ): int {
        if (!DB::claimScheduleSlot((int)$jadwal['id_jadwal'])) {
            throw new RuntimeException('Jadwal baru saja dipesan pelanggan lain. Silakan pilih slot lain.');
        }
        if (has_schedule_conflict(
            (int)$kapster['id_kapster'],
            $jadwal['tanggal'],
            $jadwal['jam_mulai'],
            null,
            $duration
        )) {
            throw new RuntimeException('Jadwal kapster bentrok dengan reservasi lain.');
        }

        $id = DB::insert('reservasi', [
            'id_pelanggan'     => (int)$pelanggan['id_pelanggan'],
            'id_kapster'       => (int)$kapster['id_kapster'],
            'id_layanan'       => (int)$layanan['id_layanan'],
            'id_jadwal'        => (int)$jadwal['id_jadwal'],
            'tanggal_acara'    => $jadwal['tanggal'],
            'jam_acara'        => $jadwal['jam_mulai'],
            'status_reservasi' => 'menunggu',
            'status_kehadiran' => 'belum hadir',
            'catatan'          => $catatan,
            'google_event_id'  => null,
            'google_synced_at' => null,
        ]);
        $idTransaksi = DB::insert('transaksi', [
            'id_reservasi'      => $id,
            'tanggal_transaksi' => date('Y-m-d'),
            'total_harga'       => $totalHarga,
            'diskon'            => $diskonRp,
            'total_bayar'       => $totalBayar,
            'nominal_dp'        => $nominalDp,
            'metode_pembayaran' => $metodePembayaran,
            'bukti_pembayaran'  => $buktiPembayaran,
            'status_pembayaran' => 'belum dibayar',
        ]);
        DB::insert('detail_transaksi', [
            'id_transaksi' => $idTransaksi,
            'id_layanan'   => (int)$layanan['id_layanan'],
            'jumlah'       => 1,
            'harga_satuan' => $totalHarga,
            'subtotal'     => $totalHarga,
        ]);
        return $id;
    });

    return [
        'id_reservasi' => $idReservasi,
        'pelanggan' => $pelanggan,
        'layanan' => $layanan,
        'kapster' => $kapster,
        'jadwal' => $jadwal,
        'total_bayar' => $totalBayar,
        'nominal_dp' => $nominalDp,
        'discount_percent' => $diskonPct,
    ];
}

function reschedule_reservation_from_slot(int $idReservasi, int $idJadwal): void
{
    $reservasi = DB::find('reservasi', $idReservasi);
    $jadwal = DB::find('jadwal_kapster', $idJadwal);
    if (!$reservasi || !$jadwal) {
        throw new RuntimeException('Reservasi atau jadwal baru tidak ditemukan.');
    }
    if (!in_array($reservasi['status_reservasi'], ['menunggu', 'terkonfirmasi'], true)) {
        throw new RuntimeException('Reservasi yang sedang diproses, selesai, atau dibatalkan tidak dapat dijadwalkan ulang.');
    }
    if ((int)($reservasi['id_jadwal'] ?? 0) === $idJadwal) {
        return;
    }
    if ($jadwal['status'] !== 'tersedia' || $jadwal['tanggal'] < date('Y-m-d')) {
        throw new RuntimeException('Jadwal baru sudah tidak tersedia.');
    }

    $layanan = DB::find('layanan', (int)$reservasi['id_layanan']);
    $kapster = DB::find('kapster', (int)$jadwal['id_kapster']);
    if (!$layanan || !$kapster || $kapster['status'] !== 'aktif') {
        throw new RuntimeException('Layanan atau kapster pada jadwal baru tidak valid.');
    }
    $duration = service_duration_minutes($layanan);
    $start = strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_mulai']);
    $end = strtotime($jadwal['tanggal'] . ' ' . $jadwal['jam_selesai']);
    if ($start === false || $end === false || $end - $start < $duration * 60) {
        throw new RuntimeException('Durasi layanan melebihi waktu yang tersedia pada slot baru.');
    }

    DB::transaction(function () use ($reservasi, $jadwal, $kapster, $duration, $idReservasi): void {
        $current = DB::findForUpdate('reservasi', $idReservasi);
        if (!$current || !in_array($current['status_reservasi'], ['menunggu', 'terkonfirmasi'], true)) {
            throw new RuntimeException('Reservasi sudah berubah dan tidak dapat dijadwalkan ulang.');
        }
        if (!DB::claimScheduleSlot((int)$jadwal['id_jadwal'])) {
            throw new RuntimeException('Jadwal baru saja dipesan pengguna lain. Silakan pilih slot lain.');
        }
        if (has_schedule_conflict(
            (int)$kapster['id_kapster'],
            $jadwal['tanggal'],
            $jadwal['jam_mulai'],
            $idReservasi,
            $duration
        )) {
            throw new RuntimeException('Jadwal baru bentrok dengan reservasi lain.');
        }

        DB::update('reservasi', $idReservasi, [
            'id_jadwal' => (int)$jadwal['id_jadwal'],
            'id_kapster' => (int)$kapster['id_kapster'],
            'tanggal_acara' => $jadwal['tanggal'],
            'jam_acara' => $jadwal['jam_mulai'],
        ]);
        if (!empty($current['id_jadwal'])) {
            DB::update('jadwal_kapster', $current['id_jadwal'], ['status' => 'tersedia']);
        }
    });
}

function cancel_reservation(int $idReservasi, bool $allowProcessed = false): array
{
    return DB::transaction(function () use ($idReservasi, $allowProcessed): array {
        $reservasi = DB::findForUpdate('reservasi', $idReservasi);
        if (!$reservasi) {
            throw new RuntimeException('Reservasi tidak ditemukan.');
        }
        $allowedStatuses = $allowProcessed
            ? ['menunggu', 'terkonfirmasi', 'diproses']
            : ['menunggu', 'terkonfirmasi'];
        if (!in_array($reservasi['status_reservasi'], $allowedStatuses, true)) {
            throw new RuntimeException('Status reservasi ini tidak mengizinkan pembatalan.');
        }

        DB::update('reservasi', $idReservasi, ['status_reservasi' => 'dibatalkan']);
        if (!empty($reservasi['id_jadwal'])) {
            DB::update('jadwal_kapster', $reservasi['id_jadwal'], ['status' => 'tersedia']);
        }
        return $reservasi;
    });
}

/**
 * Upload bukti pembayaran DP dengan validasi tipe & ukuran
 */
function handle_bukti_upload(string $fieldName = 'bukti_pembayaran'): ?string
{
    if (empty($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah file bukti pembayaran.');
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        throw new RuntimeException('Ukuran file maksimal 4 MB.');
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Format file harus JPG, PNG, WEBP, atau PDF.');
    }
    $uploadDir = dirname(__DIR__) . '/uploads/bukti';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }
    $filename = 'bukti_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $dest = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Tidak dapat menyimpan file bukti pembayaran.');
    }
    return $filename;
}

/**
 * Peringkat layanan terpopuler (berdasarkan jumlah reservasi) & best seller (berdasarkan transaksi)
 */
function compute_service_rankings(?string $startDate = null, ?string $endDate = null): array
{
    $layanan = DB::all('layanan');
    $reservasi = DB::all('reservasi');
    $transaksi = DB::all('transaksi');
    $trxByRes = [];
    foreach ($transaksi as $t) {
        $trxByRes[$t['id_reservasi']] = $t;
    }

    $stats = [];
    foreach ($layanan as $l) {
        $stats[$l['id_layanan']] = [
            'layanan'       => $l,
            'jml_reservasi' => 0,
            'jml_transaksi' => 0,
            'pendapatan'    => 0.0,
        ];
    }

    foreach ($reservasi as $r) {
        if ($r['status_reservasi'] === 'dibatalkan') continue;
        $tgl = $r['tanggal_acara'];
        if ($startDate && $tgl < $startDate) continue;
        if ($endDate && $tgl > $endDate) continue;
        $lid = $r['id_layanan'];
        if (!isset($stats[$lid])) continue;
        $stats[$lid]['jml_reservasi']++;

        $trx = $trxByRes[$r['id_reservasi']] ?? null;
        if ($trx && in_array($trx['status_pembayaran'], ['DP terverifikasi', 'lunas'], true)) {
            $stats[$lid]['jml_transaksi']++;
            $stats[$lid]['pendapatan'] += (float)$trx['total_bayar'];
        }
    }

    $popular = array_values($stats);
    usort($popular, fn($a, $b) => $b['jml_reservasi'] <=> $a['jml_reservasi']);

    $bestSeller = array_values($stats);
    usort($bestSeller, fn($a, $b) => ($b['jml_transaksi'] <=> $a['jml_transaksi']) ?: ($b['pendapatan'] <=> $a['pendapatan']));

    return [
        'popular'     => $popular,
        'best_seller' => $bestSeller,
    ];
}
