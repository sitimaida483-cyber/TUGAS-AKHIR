<?php
/**
 * PelangganController — Seluruh fitur aktor Pelanggan/Member
 */
class PelangganController
{
    public static function handle(string $action, string $route): void
    {
        $user = require_role(['pelanggan']);
        $pelanggan = current_pelanggan($user);
        if (!$pelanggan) {
            $id = DB::insert('pelanggan', [
                'id_user'    => $user['id_user'],
                'nama'       => $user['nama'],
                'no_telepon' => $user['no_telepon'],
                'alamat'     => $user['alamat'] ?? '',
            ]);
            $pelanggan = DB::find('pelanggan', $id);
        }

        match ($action) {
            'dashboard'   => self::dashboard($user, $pelanggan, $route),
            'layanan'     => self::layanan($user, $pelanggan, $route),
            'jadwal'      => self::jadwal($user, $pelanggan, $route),
            'reservasi'   => self::reservasi($user, $pelanggan, $route),
            'riwayat'     => self::riwayat($user, $pelanggan, $route),
            'detail'      => self::detail($user, $pelanggan, $route),
            'batal'       => self::batal($user, $pelanggan),
            'upload_bukti'=> self::uploadBukti($user, $pelanggan),
            'membership'  => self::membership($user, $pelanggan, $route),
            'profil'      => self::profil($user, $pelanggan, $route),
            default       => self::dashboard($user, $pelanggan, 'pelanggan/dashboard'),
        };
    }

    private static function dashboard(array $user, array $pelanggan, string $route): void
    {
        $myRes = enrich_reservations(DB::where('reservasi', ['id_pelanggan' => $pelanggan['id_pelanggan']], 'tanggal_acara', 'DESC'));
        $member = calculate_member_discount((int)$pelanggan['id_pelanggan']);
        $upcoming = array_values(array_filter($myRes, fn($r) => in_array($r['status_reservasi'], ['menunggu','terkonfirmasi','diproses'], true)));
        $notifs = DB::where('notifikasi', ['id_user' => $user['id_user']], 'waktu_kirim', 'DESC');

        render_view('pelanggan/dashboard', [
            'pageTitle'    => 'Dashboard Pelanggan',
            'currentRoute' => $route,
            'user'         => $user,
            'pelanggan'    => $pelanggan,
            'member'       => $member,
            'upcoming'     => $upcoming,
            'allCount'     => count($myRes),
            'recentRes'    => array_slice($myRes, 0, 5),
            'notifs'       => array_slice($notifs, 0, 4),
        ], 'dashboard');
    }

    private static function layanan(array $user, array $pelanggan, string $route): void
    {
        $layanan = DB::where('layanan', ['status' => 'aktif']);
        $member = calculate_member_discount((int)$pelanggan['id_pelanggan']);
        render_view('pelanggan/layanan', [
            'pageTitle'    => 'Daftar Layanan & Paket',
            'currentRoute' => $route,
            'user'         => $user,
            'layanan'      => $layanan,
            'member'       => $member,
        ], 'dashboard');
    }

    private static function jadwal(array $user, array $pelanggan, string $route): void
    {
        $tanggal = trim($_GET['tanggal'] ?? '');
        $jadwal = DB::all('jadwal_kapster', 'tanggal', 'ASC');
        $jadwal = array_values(array_filter($jadwal, function ($j) use ($tanggal) {
            if ($j['status'] !== 'tersedia') return false;
            if ($tanggal !== '') return $j['tanggal'] === $tanggal;
            return $j['tanggal'] >= date('Y-m-d');
        }));
        $kapsterMap = [];
        foreach (DB::all('kapster') as $k) $kapsterMap[$k['id_kapster']] = $k;

        render_view('pelanggan/jadwal', [
            'pageTitle'    => 'Jadwal Tersedia',
            'currentRoute' => $route,
            'user'         => $user,
            'jadwal'       => $jadwal,
            'kapsterMap'   => $kapsterMap,
            'tanggal'      => $tanggal,
        ], 'dashboard');
    }

    private static function reservasi(array $user, array $pelanggan, string $route): void
    {
        $member = calculate_member_discount((int)$pelanggan['id_pelanggan']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $idLayanan = (int)($_POST['id_layanan'] ?? 0);
            $idJadwal  = (int)($_POST['id_jadwal'] ?? 0);
            $catatan   = trim($_POST['catatan'] ?? '');
            $metode    = trim($_POST['metode_pembayaran'] ?? 'Transfer Bank BRI');

            $buktiFile = null;
            try {
                $buktiFile = handle_bukti_upload('bukti_pembayaran');
                $created = create_reservation_from_slot(
                    (int)$pelanggan['id_pelanggan'],
                    $idLayanan,
                    $idJadwal,
                    $catatan,
                    $metode,
                    $buktiFile
                );
            } catch (RuntimeException $ex) {
                if ($buktiFile && is_file(dirname(__DIR__) . '/uploads/bukti/' . $buktiFile)) {
                    unlink(dirname(__DIR__) . '/uploads/bukti/' . $buktiFile);
                }
                flash('error', $ex->getMessage());
                redirect('pelanggan/reservasi');
            }

            $idReservasi = $created['id_reservasi'];
            $layanan = $created['layanan'];
            $jadwal = $created['jadwal'];
            $kapster = $created['kapster'];

            $gcal = sync_google_calendar_event($idReservasi);
            $notificationResults = [];
            $msgCust = sprintf(
                'Halo %s, reservasi #%d (%s) tanggal %s pukul %s bersama %s berhasil dibuat. Total: %s (Diskon %.0f%%). DP minimal: %s. - Ratna Wedding',
                $pelanggan['nama'],
                $idReservasi,
                $layanan['nama_layanan'],
                tgl_indo($jadwal['tanggal']),
                jam_fmt($jadwal['jam_mulai']),
                $kapster['nama'],
                rupiah($created['total_bayar']),
                $created['discount_percent'],
                rupiah($created['nominal_dp'])
            );
            $notificationResults[] = send_whatsapp_notification((int)$user['id_user'], 'konfirmasi reservasi', $msgCust, $idReservasi);

            foreach (DB::where('user', ['role' => 'admin', 'status' => 'aktif']) as $adm) {
                $notificationResults[] = send_whatsapp_notification(
                    (int)$adm['id_user'],
                    'reservasi baru',
                    "[Admin] Reservasi baru #{$idReservasi} dari {$pelanggan['nama']} untuk {$layanan['nama_layanan']} ({$jadwal['tanggal']} " . substr($jadwal['jam_mulai'], 0, 5) . ").",
                    $idReservasi
                );
            }
            $notificationResults[] = send_whatsapp_notification(
                (int)$kapster['id_user'],
                'reservasi baru',
                "[Kapster] Anda mendapat jadwal baru #{$idReservasi}: {$layanan['nama_layanan']} pada " . tgl_indo($jadwal['tanggal']) . " " . jam_fmt($jadwal['jam_mulai']) . ".",
                $idReservasi
            );

            $failedNotifications = count(array_filter($notificationResults, fn($result) => $result['status'] !== 'terkirim'));
            $message = "Reservasi #{$idReservasi} berhasil dibuat.";
            $message .= $gcal['ok'] ? ' ' . $gcal['message'] : ' Kalender belum tersinkron: ' . $gcal['message'];
            $message .= $failedNotifications
                ? " {$failedNotifications} notifikasi WhatsApp gagal; reservasi tetap tersimpan."
                : ' Notifikasi WhatsApp berhasil dikirim.';
            flash($failedNotifications || !$gcal['ok'] ? 'warning' : 'success', $message);
            redirect('pelanggan/detail', ['id' => $idReservasi]);
        }

        $layananList = DB::where('layanan', ['status' => 'aktif']);
        $jadwalList  = array_values(array_filter(
            DB::where('jadwal_kapster', ['status' => 'tersedia'], 'tanggal', 'ASC'),
            fn($j) => $j['tanggal'] >= date('Y-m-d')
        ));
        $kapsterMap = [];
        foreach (DB::all('kapster') as $k) $kapsterMap[$k['id_kapster']] = $k;

        render_view('pelanggan/reservasi', [
            'pageTitle'    => 'Buat Reservasi Baru',
            'currentRoute' => $route,
            'user'         => $user,
            'pelanggan'    => $pelanggan,
            'member'       => $member,
            'layananList'  => $layananList,
            'jadwalList'   => $jadwalList,
            'kapsterMap'   => $kapsterMap,
            'preLayanan'   => (int)($_GET['id_layanan'] ?? 0),
            'preJadwal'    => (int)($_GET['id_jadwal'] ?? 0),
        ], 'dashboard');
    }

    private static function riwayat(array $user, array $pelanggan, string $route): void
    {
        $rows = enrich_reservations(DB::where('reservasi', ['id_pelanggan' => $pelanggan['id_pelanggan']], 'id_reservasi', 'DESC'));
        render_view('pelanggan/riwayat', [
            'pageTitle'    => 'Riwayat Reservasi',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
        ], 'dashboard');
    }

    private static function detail(array $user, array $pelanggan, string $route): void
    {
        $id = (int)($_GET['id'] ?? 0);
        $r = DB::find('reservasi', $id);
        if (!$r || (int)$r['id_pelanggan'] !== (int)$pelanggan['id_pelanggan']) {
            flash('error', 'Data reservasi tidak ditemukan.');
            redirect('pelanggan/riwayat');
        }
        $row = enrich_reservations([$r])[0];
        render_view('pelanggan/detail', [
            'pageTitle'    => 'Detail Reservasi #' . $id,
            'currentRoute' => 'pelanggan/riwayat',
            'user'         => $user,
            'row'          => $row,
        ], 'dashboard');
    }

    private static function batal(array $user, array $pelanggan): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('pelanggan/riwayat');
        }
        verify_csrf();
        $id = (int)($_POST['id_reservasi'] ?? 0);
        $r = DB::find('reservasi', $id);
        if (!$r || (int)$r['id_pelanggan'] !== (int)$pelanggan['id_pelanggan']) {
            flash('error', 'Reservasi tidak ditemukan.');
            redirect('pelanggan/riwayat');
        }
        try {
            cancel_reservation($id);
        } catch (RuntimeException $ex) {
            flash('warning', $ex->getMessage());
            redirect('pelanggan/detail', ['id' => $id]);
        }

        $calendar = remove_google_calendar_event($id);
        $notification = send_whatsapp_notification(
            (int)$user['id_user'],
            'perubahan jadwal',
            "Halo {$pelanggan['nama']}, reservasi #{$id} Anda telah dibatalkan dan jadwal kembali dibuka untuk umum. - Ratna Wedding",
            $id
        );
        $message = "Reservasi #{$id} telah dibatalkan dan slot jadwal dibuka kembali.";
        if (!$calendar['ok']) $message .= ' Penghapusan event kalender gagal: ' . $calendar['message'];
        if ($notification['status'] !== 'terkirim') $message .= ' Notifikasi WhatsApp gagal: ' . $notification['detail'];
        flash(!$calendar['ok'] || $notification['status'] !== 'terkirim' ? 'warning' : 'info', $message);
        redirect('pelanggan/riwayat');
    }

    private static function uploadBukti(array $user, array $pelanggan): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('pelanggan/riwayat');
        }
        verify_csrf();
        $id = (int)($_POST['id_reservasi'] ?? 0);
        $r = DB::find('reservasi', $id);
        if (!$r || (int)$r['id_pelanggan'] !== (int)$pelanggan['id_pelanggan']) {
            flash('error', 'Reservasi tidak ditemukan.');
            redirect('pelanggan/riwayat');
        }
        if (!in_array($r['status_reservasi'], ['menunggu', 'terkonfirmasi'], true)) {
            flash('warning', 'Bukti pembayaran tidak dapat diubah untuk reservasi yang sudah diproses, selesai, atau dibatalkan.');
            redirect('pelanggan/detail', ['id' => $id]);
        }
        $trx = DB::findBy('transaksi', 'id_reservasi', $id);
        if (!$trx) {
            flash('error', 'Transaksi tidak ditemukan.');
            redirect('pelanggan/detail', ['id' => $id]);
        }
        try {
            $filename = handle_bukti_upload('bukti_pembayaran');
            if (!$filename) {
                flash('warning', 'Pilih file bukti transfer terlebih dahulu.');
                redirect('pelanggan/detail', ['id' => $id]);
            }
            DB::update('transaksi', $trx['id_transaksi'], [
                'bukti_pembayaran'  => $filename,
                'status_pembayaran' => 'belum dibayar',
            ]);
            flash('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi Admin.');
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
        }
        redirect('pelanggan/detail', ['id' => $id]);
    }

    private static function membership(array $user, array $pelanggan, string $route): void
    {
        $member = calculate_member_discount((int)$pelanggan['id_pelanggan']);
        $skemas = DB::where('skema_diskon', ['status' => 'aktif'], 'minimal_reservasi', 'ASC');
        render_view('pelanggan/membership', [
            'pageTitle'    => 'Membership & Skema Diskon',
            'currentRoute' => $route,
            'user'         => $user,
            'member'       => $member,
            'skemas'       => $skemas,
        ], 'dashboard');
    }

    private static function profil(array $user, array $pelanggan, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $nama    = trim($_POST['nama'] ?? '');
            $telepon = trim($_POST['no_telepon'] ?? '');
            $alamat  = trim($_POST['alamat'] ?? '');
            $newPass = $_POST['new_password'] ?? '';

            if ($nama === '' || $telepon === '') {
                flash('error', 'Nama dan nomor telepon wajib diisi.');
                redirect('pelanggan/profil');
            }
            if (strlen($nama) > 100 || strlen($telepon) > 15 || !preg_match('/^[0-9+() -]{8,15}$/', $telepon)) {
                flash('error', 'Nama atau nomor telepon tidak valid. Periksa kembali data profil Anda.');
                redirect('pelanggan/profil');
            }

            $updateUser = ['nama' => $nama, 'no_telepon' => $telepon, 'alamat' => $alamat];
            if ($newPass !== '') {
                if (strlen($newPass) < 6) {
                    flash('error', 'Password baru minimal 6 karakter.');
                    redirect('pelanggan/profil');
                }
                $updateUser['password'] = password_hash($newPass, PASSWORD_DEFAULT);
            }
            DB::update('user', $user['id_user'], $updateUser);
            DB::update('pelanggan', $pelanggan['id_pelanggan'], [
                'nama'       => $nama,
                'no_telepon' => $telepon,
                'alamat'     => $alamat,
            ]);
            flash('success', 'Profil berhasil diperbarui.');
            redirect('pelanggan/profil');
        }

        render_view('pelanggan/profil', [
            'pageTitle'    => 'Ubah Profil',
            'currentRoute' => $route,
            'user'         => $user,
            'pelanggan'    => $pelanggan,
        ], 'dashboard');
    }
}
