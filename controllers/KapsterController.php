<?php
/**
 * KapsterController — Fitur aktor Kapster / Staf
 */
class KapsterController
{
    public static function handle(string $action, string $route): void
    {
        $user = require_role(['kapster']);
        $kapster = current_kapster($user);
        if (!$kapster) {
            $id = DB::insert('kapster', [
                'id_user' => $user['id_user'], 'nama' => $user['nama'],
                'no_telepon' => $user['no_telepon'], 'alamat' => $user['alamat'] ?? '',
                'spesialisasi' => 'Rias Pengantin', 'status' => 'aktif',
            ]);
            $kapster = DB::find('kapster', $id);
        }

        match ($action) {
            'dashboard' => self::dashboard($user, $kapster, $route),
            'jadwal'    => self::jadwal($user, $kapster, $route),
            'harian'    => self::harian($user, $kapster, $route),
            'update'    => self::update($user, $kapster),
            'populer'   => self::populer($user, $kapster, $route),
            default     => self::dashboard($user, $kapster, 'kapster/dashboard'),
        };
    }

    private static function dashboard(array $user, array $kapster, string $route): void
    {
        $myRes = enrich_reservations(DB::where('reservasi', ['id_kapster' => $kapster['id_kapster']], 'tanggal_acara', 'ASC'));
        $today = date('Y-m-d');
        $todayRes = array_values(array_filter($myRes, fn($r) => $r['tanggal_acara'] === $today));
        $doneCount = count(array_filter($myRes, fn($r) => $r['status_reservasi'] === 'selesai'));
        $jadwal = DB::where('jadwal_kapster', ['id_kapster' => $kapster['id_kapster']], 'tanggal', 'ASC');
        $upcomingJadwal = array_values(array_filter($jadwal, fn($j) => $j['tanggal'] >= $today));

        render_view('kapster/dashboard', [
            'pageTitle'      => 'Dashboard Kapster',
            'currentRoute'   => $route,
            'user'           => $user,
            'kapster'        => $kapster,
            'todayRes'       => $todayRes,
            'totalAssigned'  => count($myRes),
            'doneCount'      => $doneCount,
            'upcomingSlots'  => count($upcomingJadwal),
            'recentRes'      => array_slice(array_reverse($myRes), 0, 5),
        ], 'dashboard');
    }

    private static function jadwal(array $user, array $kapster, string $route): void
    {
        $rows = DB::where('jadwal_kapster', ['id_kapster' => $kapster['id_kapster']], 'tanggal', 'ASC');
        render_view('kapster/jadwal', [
            'pageTitle'    => 'Jadwal Kerja Saya',
            'currentRoute' => $route,
            'user'         => $user,
            'kapster'      => $kapster,
            'rows'         => $rows,
        ], 'dashboard');
    }

    private static function harian(array $user, array $kapster, string $route): void
    {
        $filter = $_GET['filter'] ?? 'all';
        $today = date('Y-m-d');
        $rows = enrich_reservations(DB::where('reservasi', ['id_kapster' => $kapster['id_kapster']], 'tanggal_acara', 'DESC'));
        if ($filter === 'today') {
            $rows = array_values(array_filter($rows, fn($r) => $r['tanggal_acara'] === $today));
        }

        render_view('kapster/reservasi_harian', [
            'pageTitle'    => 'Reservasi Harian & Check-in',
            'currentRoute' => $route,
            'user'         => $user,
            'kapster'      => $kapster,
            'rows'         => $rows,
            'filter'       => $filter,
        ], 'dashboard');
    }

    private static function update(array $user, array $kapster): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('kapster/harian');
        }
        verify_csrf();
        $id = (int)($_POST['id_reservasi'] ?? 0);
        $r = DB::find('reservasi', $id);
        if (!$r || (int)$r['id_kapster'] !== (int)$kapster['id_kapster']) {
            flash('error', 'Data reservasi tidak ditemukan untuk akun Anda.');
            redirect('kapster/harian');
        }

        $op = $_POST['op'] ?? '';
        if ($op === 'checkin') {
            if (in_array($r['status_reservasi'], ['dibatalkan', 'selesai'], true)) {
                flash('warning', 'Reservasi yang dibatalkan atau selesai tidak dapat diubah kehadirannya.');
            } else {
                DB::update('reservasi', $id, ['status_kehadiran' => 'hadir']);
                flash('success', "Kehadiran pelanggan pada reservasi #{$id} telah diverifikasi (Hadir).");
            }
        } elseif ($op === 'status') {
            $st = $_POST['status_reservasi'] ?? $r['status_reservasi'];
            if (!in_array($st, ['diproses', 'selesai'], true)) {
                flash('error', 'Status layanan tidak valid.');
            } elseif ($r['status_kehadiran'] !== 'hadir') {
                flash('warning', 'Verifikasi kehadiran pelanggan sebelum memperbarui status layanan.');
            } elseif ($st === 'selesai' && $r['status_reservasi'] !== 'diproses') {
                flash('warning', 'Layanan harus berstatus diproses sebelum dapat diselesaikan.');
            } else {
                DB::update('reservasi', $id, ['status_reservasi' => $st]);
                if ($st === 'selesai') {
                    calculate_member_discount((int)$r['id_pelanggan']);
                }
                $pel = DB::find('pelanggan', $r['id_pelanggan']);
                if ($pel) {
                    send_whatsapp_notification(
                        (int)$pel['id_user'],
                        'perubahan jadwal',
                        "Halo {$pel['nama']}, status pengerjaan layanan reservasi #{$id} Anda kini: " . strtoupper($st) . ". - Ratna Wedding",
                        $id
                    );
                }
                flash('success', "Status layanan reservasi #{$id} diperbarui menjadi '{$st}'.");
            }
        }
        redirect('kapster/harian');
    }

    private static function populer(array $user, array $kapster, string $route): void
    {
        $start = trim($_GET['start'] ?? '');
        $end = trim($_GET['end'] ?? '');
        $rankings = compute_service_rankings($start ?: null, $end ?: null);

        render_view('kapster/layanan_populer', [
            'pageTitle'    => 'Layanan Terpopuler & Best Seller',
            'currentRoute' => $route,
            'user'         => $user,
            'rankings'     => $rankings,
            'start'        => $start,
            'end'          => $end,
        ], 'dashboard');
    }
}
