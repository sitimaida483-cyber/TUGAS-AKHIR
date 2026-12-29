<?php
/**
 * AdminController — Hak akses penuh pengelolaan sistem Ratna Wedding
 */
class AdminController
{
    public static function handle(string $action, string $route): void
    {
        $user = require_role(['admin']);
        match ($action) {
            'dashboard'       => self::dashboard($user, $route),
            'users'           => self::users($user, $route),
            'pelanggan'       => self::pelanggan($user, $route),
            'kapster'         => self::kapster($user, $route),
            'layanan'         => self::layanan($user, $route),
            'jadwal'          => self::jadwal($user, $route),
            'reservasi'       => self::reservasi($user, $route),
            'membership'      => self::membership($user, $route),
            'diskon'          => self::diskon($user, $route),
            'transaksi'       => self::transaksi($user, $route),
            'laporan'         => self::laporan($user, $route),
            'notifikasi'      => self::notifikasi($user, $route),
            'google_calendar' => self::googleCalendar($user, $route),
            'run_cron'        => self::runCron(),
            default           => self::dashboard($user, 'admin/dashboard'),
        };
    }

    private static function dashboard(array $user, string $route): void
    {
        $resAll = enrich_reservations(DB::all('reservasi', 'id_reservasi', 'DESC'));
        $trxAll = DB::all('transaksi');
        $revenue = 0.0;
        $pendingDp = 0;
        foreach ($trxAll as $t) {
            if (in_array($t['status_pembayaran'], ['DP terverifikasi', 'lunas'], true)) {
                $revenue += (float)$t['total_bayar'];
            }
            if ($t['status_pembayaran'] === 'belum dibayar') {
                $pendingDp++;
            }
        }
        $synced = count(array_filter($resAll, fn($r) => !empty($r['google_event_id'])));
        $todayRes = array_values(array_filter($resAll, fn($r) => $r['tanggal_acara'] === date('Y-m-d')));

        render_view('admin/dashboard', [
            'pageTitle'    => 'Dashboard Admin',
            'currentRoute' => $route,
            'user'         => $user,
            'counts'       => [
                'reservasi'  => count($resAll),
                'pelanggan'  => count(DB::all('pelanggan')),
                'kapster'    => count(DB::where('kapster', ['status' => 'aktif'])),
                'layanan'    => count(DB::where('layanan', ['status' => 'aktif'])),
                'revenue'    => $revenue,
                'pending_dp' => $pendingDp,
                'synced'     => $synced,
                'notifikasi' => count(DB::all('notifikasi')),
            ],
            'todayRes'     => $todayRes,
            'recentRes'    => array_slice($resAll, 0, 6),
            'recentNotif'  => array_slice(DB::all('notifikasi', 'id_notifikasi', 'DESC'), 0, 5),
        ], 'dashboard');
    }

    private static function users(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'save') {
                $id = (int)($_POST['id_user'] ?? 0);
                $nama = trim($_POST['nama'] ?? '');
                $email = strtolower(trim($_POST['email'] ?? ''));
                $telp = trim($_POST['no_telepon'] ?? '');
                $alamat = trim($_POST['alamat'] ?? '');
                $role = $_POST['role'] ?? 'pelanggan';
                $status = $_POST['status'] ?? 'aktif';
                $password = $_POST['password'] ?? '';

                if ($nama === '' || $email === '') {
                    flash('error', 'Nama dan email wajib diisi.');
                    redirect('admin/users');
                }
                if ($id > 0) {
                    $data = compact('nama', 'email', 'status', 'role', 'alamat') + ['no_telepon' => $telp];
                    if ($password !== '') $data['password'] = password_hash($password, PASSWORD_DEFAULT);
                    DB::update('user', $id, $data);
                    flash('success', 'Akun pengguna berhasil diperbarui.');
                } else {
                    if (DB::findBy('user', 'email', $email)) {
                        flash('error', 'Email sudah digunakan.');
                        redirect('admin/users');
                    }
                    $newId = DB::insert('user', [
                        'nama' => $nama, 'email' => $email, 'no_telepon' => $telp,
                        'alamat' => $alamat, 'role' => $role, 'status' => $status,
                        'password' => password_hash($password ?: 'password123', PASSWORD_DEFAULT),
                    ]);
                    if ($role === 'pelanggan') {
                        DB::insert('pelanggan', ['id_user'=>$newId,'nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat]);
                    } elseif ($role === 'kapster') {
                        DB::insert('kapster', ['id_user'=>$newId,'nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat,'spesialisasi'=>'Rias Pengantin','status'=>$status]);
                    }
                    flash('success', 'Akun pengguna baru berhasil ditambahkan.');
                }
            } elseif ($op === 'delete') {
                $id = (int)($_POST['id_user'] ?? 0);
                if ($id === (int)$user['id_user']) {
                    flash('warning', 'Anda tidak dapat menghapus akun sendiri.');
                } else {
                    DB::delete('user', $id);
                    flash('info', 'Akun pengguna berhasil dihapus.');
                }
            }
            redirect('admin/users');
        }

        render_view('admin/users', [
            'pageTitle'    => 'Kelola Akun Pengguna',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => DB::all('user', 'id_user', 'ASC'),
        ], 'dashboard');
    }

    private static function pelanggan(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'save') {
                $id = (int)($_POST['id_pelanggan'] ?? 0);
                $nama = trim($_POST['nama'] ?? '');
                $telp = trim($_POST['no_telepon'] ?? '');
                $alamat = trim($_POST['alamat'] ?? '');
                if ($nama === '' || $telp === '') {
                    flash('error', 'Nama dan nomor telepon pelanggan wajib diisi.');
                    redirect('admin/pelanggan');
                }
                if ($id > 0) {
                    $p = DB::find('pelanggan', $id);
                    DB::update('pelanggan', $id, ['nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat]);
                    if ($p) DB::update('user', $p['id_user'], ['nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat]);
                    flash('success', 'Data pelanggan berhasil diperbarui.');
                } else {
                    $email = strtolower(trim($_POST['email'] ?? ''));
                    if ($email === '' || DB::findBy('user', 'email', $email)) {
                        flash('error', 'Email baru wajib diisi dan belum terdaftar.');
                        redirect('admin/pelanggan');
                    }
                    $uid = DB::insert('user', [
                        'nama'=>$nama,'email'=>$email,'password'=>password_hash('password123', PASSWORD_DEFAULT),
                        'no_telepon'=>$telp,'alamat'=>$alamat,'role'=>'pelanggan','status'=>'aktif',
                    ]);
                    DB::insert('pelanggan', ['id_user'=>$uid,'nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat]);
                    flash('success', 'Pelanggan baru berhasil ditambahkan (password default: password123).');
                }
            } elseif ($op === 'delete') {
                DB::delete('pelanggan', (int)($_POST['id_pelanggan'] ?? 0));
                flash('info', 'Data pelanggan dihapus.');
            }
            redirect('admin/pelanggan');
        }

        $rows = DB::all('pelanggan', 'id_pelanggan', 'ASC');
        foreach ($rows as &$p) {
            $u = DB::find('user', $p['id_user']);
            $p['email'] = $u['email'] ?? '-';
            $p['member'] = calculate_member_discount((int)$p['id_pelanggan']);
        }
        render_view('admin/pelanggan', [
            'pageTitle'    => 'Kelola Data Pelanggan',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
        ], 'dashboard');
    }

    private static function kapster(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'save') {
                $id = (int)($_POST['id_kapster'] ?? 0);
                $nama = trim($_POST['nama'] ?? '');
                $telp = trim($_POST['no_telepon'] ?? '');
                $alamat = trim($_POST['alamat'] ?? '');
                $spesialisasi = trim($_POST['spesialisasi'] ?? 'Rias Pengantin');
                $status = $_POST['status'] ?? 'aktif';
                if ($nama === '' || $telp === '') {
                    flash('error', 'Nama dan nomor telepon kapster wajib diisi.');
                    redirect('admin/kapster');
                }
                if ($id > 0) {
                    $k = DB::find('kapster', $id);
                    DB::update('kapster', $id, compact('nama','alamat','spesialisasi','status') + ['no_telepon'=>$telp]);
                    if ($k) DB::update('user', $k['id_user'], ['nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat,'status'=>$status]);
                    flash('success', 'Data kapster berhasil diperbarui.');
                } else {
                    $email = strtolower(trim($_POST['email'] ?? ''));
                    if ($email === '' || DB::findBy('user', 'email', $email)) {
                        flash('error', 'Email kapster wajib diisi dan belum terdaftar.');
                        redirect('admin/kapster');
                    }
                    $uid = DB::insert('user', [
                        'nama'=>$nama,'email'=>$email,'password'=>password_hash('password123', PASSWORD_DEFAULT),
                        'no_telepon'=>$telp,'alamat'=>$alamat,'role'=>'kapster','status'=>$status,
                    ]);
                    DB::insert('kapster', ['id_user'=>$uid,'nama'=>$nama,'no_telepon'=>$telp,'alamat'=>$alamat,'spesialisasi'=>$spesialisasi,'status'=>$status]);
                    flash('success', 'Kapster baru berhasil ditambahkan (password default: password123).');
                }
            } elseif ($op === 'delete') {
                DB::delete('kapster', (int)($_POST['id_kapster'] ?? 0));
                flash('info', 'Data kapster dihapus.');
            }
            redirect('admin/kapster');
        }

        $rows = DB::all('kapster', 'id_kapster', 'ASC');
        foreach ($rows as &$k) {
            $u = DB::find('user', $k['id_user']);
            $k['email'] = $u['email'] ?? '-';
        }
        render_view('admin/kapster', [
            'pageTitle'    => 'Kelola Data Kapster',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
        ], 'dashboard');
    }

    private static function layanan(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'save') {
                $id = (int)($_POST['id_layanan'] ?? 0);
                $data = [
                    'nama_layanan' => trim($_POST['nama_layanan'] ?? ''),
                    'kategori'     => trim($_POST['kategori'] ?? 'Rias Pengantin'),
                    'deskripsi'    => trim($_POST['deskripsi'] ?? ''),
                    'durasi'       => trim($_POST['durasi'] ?? '120 Menit'),
                    'harga'        => (float)($_POST['harga'] ?? 0),
                    'status'       => $_POST['status'] ?? 'aktif',
                ];
                if ($data['nama_layanan'] === '' || $data['harga'] <= 0) {
                    flash('error', 'Nama layanan dan harga yang valid wajib diisi.');
                    redirect('admin/layanan');
                }
                if ($id > 0) {
                    DB::update('layanan', $id, $data);
                    flash('success', 'Layanan berhasil diperbarui.');
                } else {
                    DB::insert('layanan', $data);
                    flash('success', 'Layanan baru berhasil ditambahkan.');
                }
            } elseif ($op === 'delete') {
                DB::delete('layanan', (int)($_POST['id_layanan'] ?? 0));
                flash('info', 'Layanan berhasil dihapus.');
            }
            redirect('admin/layanan');
        }

        render_view('admin/layanan', [
            'pageTitle'    => 'Kelola Layanan',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => DB::all('layanan', 'id_layanan', 'ASC'),
        ], 'dashboard');
    }

    private static function jadwal(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'save') {
                $id = (int)($_POST['id_jadwal'] ?? 0);
                $idKapster = (int)($_POST['id_kapster'] ?? 0);
                $tanggal = trim($_POST['tanggal'] ?? '');
                $mulai = trim($_POST['jam_mulai'] ?? '');
                $selesai = trim($_POST['jam_selesai'] ?? '');
                $status = $_POST['status'] ?? 'tersedia';
                if ($idKapster <= 0 || $tanggal === '' || $mulai === '' || $selesai === '') {
                    flash('error', 'Semua kolom jadwal wajib dilengkapi.');
                    redirect('admin/jadwal');
                }
                if (strlen($mulai) === 5) $mulai .= ':00';
                if (strlen($selesai) === 5) $selesai .= ':00';
                if ($selesai <= $mulai) {
                    flash('error', 'Jam selesai harus lebih besar dari jam mulai.');
                    redirect('admin/jadwal');
                }

                // Cek bentrok jadwal kapster pada tanggal yang sama
                $siblings = DB::where('jadwal_kapster', ['id_kapster' => $idKapster, 'tanggal' => $tanggal]);
                foreach ($siblings as $s) {
                    if ($id > 0 && (int)$s['id_jadwal'] === $id) continue;
                    if ($mulai < $s['jam_selesai'] && $selesai > $s['jam_mulai']) {
                        flash('error', 'Peringatan: jadwal bentrok dengan slot ' . substr($s['jam_mulai'],0,5) . ' - ' . substr($s['jam_selesai'],0,5) . '.');
                        redirect('admin/jadwal');
                    }
                }

                $data = ['id_kapster'=>$idKapster,'tanggal'=>$tanggal,'jam_mulai'=>$mulai,'jam_selesai'=>$selesai,'status'=>$status];
                if ($id > 0) {
                    $activeReservations = array_filter(
                        DB::where('reservasi', ['id_jadwal' => $id]),
                        fn($r) => $r['status_reservasi'] !== 'dibatalkan'
                    );
                    if ($activeReservations) {
                        flash('warning', 'Slot sedang dipakai reservasi aktif. Ubah waktu melalui menu Kelola Reservasi.');
                        redirect('admin/jadwal');
                    }
                    DB::update('jadwal_kapster', $id, $data);
                    flash('success', 'Jadwal kapster berhasil diperbarui.');
                } else {
                    DB::insert('jadwal_kapster', $data);
                    flash('success', 'Slot jadwal kapster berhasil ditambahkan.');
                }
            } elseif ($op === 'delete') {
                $id = (int)($_POST['id_jadwal'] ?? 0);
                $activeReservations = array_filter(
                    DB::where('reservasi', ['id_jadwal' => $id]),
                    fn($r) => $r['status_reservasi'] !== 'dibatalkan'
                );
                if ($activeReservations) {
                    flash('warning', 'Slot sedang dipakai reservasi aktif dan tidak dapat dihapus.');
                } else {
                    DB::delete('jadwal_kapster', $id);
                    flash('info', 'Jadwal kapster berhasil dihapus.');
                }
            }
            redirect('admin/jadwal');
        }

        $kapsterList = DB::all('kapster');
        $kapsterMap = [];
        foreach ($kapsterList as $k) $kapsterMap[$k['id_kapster']] = $k;

        render_view('admin/jadwal', [
            'pageTitle'    => 'Kelola Jadwal Kapster',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => DB::all('jadwal_kapster', 'tanggal', 'DESC'),
            'kapsterList'  => $kapsterList,
            'kapsterMap'   => $kapsterMap,
        ], 'dashboard');
    }

    private static function reservasi(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'reschedule') {
                $id = (int)($_POST['id_reservasi'] ?? 0);
                $idJadwal = (int)($_POST['id_jadwal'] ?? 0);
                try {
                    reschedule_reservation_from_slot($id, $idJadwal);
                    $calendar = sync_google_calendar_event($id);
                    $r = DB::find('reservasi', $id);
                    $pel = $r ? DB::find('pelanggan', (int)$r['id_pelanggan']) : null;
                    if ($pel) {
                        $notification = send_whatsapp_notification(
                            (int)$pel['id_user'],
                            'perubahan jadwal',
                            "Halo {$pel['nama']}, jadwal reservasi #{$id} telah diperbarui menjadi " . tgl_indo($r['tanggal_acara']) . ' pukul ' . jam_fmt($r['jam_acara']) . '.',
                            $id
                        );
                    }
                    $message = "Jadwal reservasi #{$id} berhasil diperbarui.";
                    if (!$calendar['ok']) $message .= ' Sinkronisasi kalender gagal: ' . $calendar['message'];
                    if (isset($notification) && $notification['status'] !== 'terkirim') {
                        $message .= ' Notifikasi WhatsApp gagal: ' . $notification['detail'];
                    }
                    flash(!$calendar['ok'] || (isset($notification) && $notification['status'] !== 'terkirim') ? 'warning' : 'success', $message);
                } catch (RuntimeException $ex) {
                    flash('error', $ex->getMessage());
                }
            } elseif ($op === 'status') {
                $id = (int)($_POST['id_reservasi'] ?? 0);
                $status = $_POST['status_reservasi'] ?? 'menunggu';
                $r = DB::find('reservasi', $id);
                if (!in_array($status, ['menunggu', 'terkonfirmasi', 'diproses', 'selesai', 'dibatalkan'], true)) {
                    flash('error', 'Status reservasi tidak valid.');
                } elseif ($r && $r['status_reservasi'] === $status) {
                    flash('info', "Reservasi #{$id} sudah berstatus '{$status}'.");
                } elseif ($r && $r['status_reservasi'] === 'dibatalkan' && $status !== 'dibatalkan') {
                    flash('warning', 'Reservasi yang telah dibatalkan tidak dapat diaktifkan kembali. Buat reservasi baru.');
                } elseif ($r && $status === 'dibatalkan' && $r['status_reservasi'] !== 'dibatalkan') {
                    try {
                        cancel_reservation($id, true);
                        $calendar = remove_google_calendar_event($id);
                        $pel = DB::find('pelanggan', (int)$r['id_pelanggan']);
                        $notification = null;
                        if ($pel) {
                            $notification = send_whatsapp_notification(
                                (int)$pel['id_user'],
                                'perubahan jadwal',
                                "Halo {$pel['nama']}, reservasi #{$id} telah dibatalkan oleh Admin Ratna Wedding.",
                                $id
                            );
                        }
                        $message = "Reservasi #{$id} dibatalkan dan slot tersedia kembali.";
                        if (!$calendar['ok']) $message .= ' Penghapusan event kalender gagal: ' . $calendar['message'];
                        if ($notification && $notification['status'] !== 'terkirim') {
                            $message .= ' Notifikasi WhatsApp gagal: ' . $notification['detail'];
                        }
                        flash(!$calendar['ok'] || ($notification && $notification['status'] !== 'terkirim') ? 'warning' : 'success', $message);
                    } catch (RuntimeException $ex) {
                        flash('error', $ex->getMessage());
                    }
                } elseif ($r) {
                    DB::update('reservasi', $id, ['status_reservasi' => $status]);
                    $calendar = sync_google_calendar_event($id);
                    if ($status === 'selesai') {
                        calculate_member_discount((int)$r['id_pelanggan']);
                    }
                    $pel = DB::find('pelanggan', $r['id_pelanggan']);
                    if ($pel) {
                        send_whatsapp_notification(
                            (int)$pel['id_user'],
                            'perubahan jadwal',
                            "Halo {$pel['nama']}, status reservasi #{$id} Anda kini diperbarui menjadi: " . strtoupper($status) . ". - Ratna Wedding",
                            $id
                        );
                    }
                    $message = "Status reservasi #{$id} diperbarui menjadi '{$status}'.";
                    if (isset($calendar) && !$calendar['ok']) {
                        $message .= ' Sinkronisasi kalender gagal: ' . $calendar['message'];
                    }
                    flash(isset($calendar) && !$calendar['ok'] ? 'warning' : 'success', $message);
                } else {
                    flash('error', 'Reservasi tidak ditemukan.');
                }
            } elseif ($op === 'create') {
                $idPelanggan = (int)($_POST['id_pelanggan'] ?? 0);
                $idLayanan   = (int)($_POST['id_layanan'] ?? 0);
                $idJadwal    = (int)($_POST['id_jadwal'] ?? 0);
                $catatan     = trim($_POST['catatan'] ?? '');
                try {
                    $created = create_reservation_from_slot(
                        $idPelanggan,
                        $idLayanan,
                        $idJadwal,
                        $catatan
                    );
                } catch (RuntimeException $ex) {
                    flash('error', $ex->getMessage());
                    redirect('admin/reservasi');
                }

                $idRes = $created['id_reservasi'];
                $calendar = sync_google_calendar_event($idRes);
                $pelanggan = $created['pelanggan'];
                $layanan = $created['layanan'];
                $kapster = $created['kapster'];
                $jadwal = $created['jadwal'];
                $notifyResults = [
                    send_whatsapp_notification(
                        (int)$pelanggan['id_user'],
                        'konfirmasi reservasi',
                        "Halo {$pelanggan['nama']}, reservasi #{$idRes} untuk {$layanan['nama_layanan']} pada " . tgl_indo($jadwal['tanggal']) . ' pukul ' . jam_fmt($jadwal['jam_mulai']) . " telah dibuat. Total " . rupiah($created['total_bayar']) . ', DP minimal ' . rupiah($created['nominal_dp']) . '.',
                        $idRes
                    ),
                    send_whatsapp_notification(
                        (int)$kapster['id_user'],
                        'reservasi baru',
                        "[Kapster] Anda mendapat reservasi #{$idRes} untuk {$layanan['nama_layanan']} pada " . tgl_indo($jadwal['tanggal']) . ' pukul ' . jam_fmt($jadwal['jam_mulai']) . '.',
                        $idRes
                    ),
                ];
                foreach (DB::where('user', ['role' => 'admin', 'status' => 'aktif']) as $adminUser) {
                    $notifyResults[] = send_whatsapp_notification(
                        (int)$adminUser['id_user'],
                        'reservasi baru',
                        "[Admin] Reservasi #{$idRes} dari {$pelanggan['nama']} telah dibuat.",
                        $idRes
                    );
                }
                $failed = count(array_filter($notifyResults, fn($result) => $result['status'] !== 'terkirim'));
                $message = "Reservasi manual #{$idRes} berhasil dibuat.";
                $message .= $calendar['ok'] ? ' ' . $calendar['message'] : ' Kalender gagal disinkronkan: ' . $calendar['message'];
                if ($failed) $message .= " {$failed} notifikasi WhatsApp gagal; reservasi tetap tersimpan.";
                flash(!$calendar['ok'] || $failed ? 'warning' : 'success', $message);
            } elseif ($op === 'delete') {
                $id = (int)($_POST['id_reservasi'] ?? 0);
                $r = DB::find('reservasi', $id);
                $calendar = remove_google_calendar_event($id);
                if (!$calendar['ok']) {
                    flash('error', 'Reservasi tidak dihapus agar event kalender dapat dicoba ulang. ' . $calendar['message']);
                    redirect('admin/reservasi');
                }
                if ($r && !empty($r['id_jadwal'])) {
                    DB::update('jadwal_kapster', $r['id_jadwal'], ['status' => 'tersedia']);
                }
                DB::delete('reservasi', $id);
                flash('info', "Reservasi #{$id} berhasil dihapus.");
            }
            redirect('admin/reservasi');
        }

        render_view('admin/reservasi', [
            'pageTitle'     => 'Kelola Reservasi',
            'currentRoute'  => $route,
            'user'          => $user,
            'rows'          => enrich_reservations(DB::all('reservasi', 'id_reservasi', 'DESC')),
            'pelangganList' => DB::all('pelanggan'),
            'kapsterList'   => DB::where('kapster', ['status' => 'aktif']),
            'layananList'   => DB::where('layanan', ['status' => 'aktif']),
            'scheduleList'  => array_values(array_filter(
                DB::where('jadwal_kapster', ['status' => 'tersedia'], 'tanggal', 'ASC'),
                fn($j) => $j['tanggal'] >= date('Y-m-d')
            )),
        ], 'dashboard');
    }

    private static function membership(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $id = (int)($_POST['id_membership'] ?? 0);
            $status = $_POST['status'] ?? 'aktif';
            $skema = (int)($_POST['id_skema_diskon'] ?? 0);
            DB::update('membership', $id, ['status' => $status, 'id_skema_diskon' => $skema]);
            flash('success', 'Status membership berhasil diperbarui.');
            redirect('admin/membership');
        }

        $members = DB::all('membership', 'id_membership', 'DESC');
        foreach ($members as &$m) {
            $m['pelanggan'] = DB::find('pelanggan', $m['id_pelanggan']);
            $m['skema'] = DB::find('skema_diskon', $m['id_skema_diskon']);
            $m['freq'] = count(array_filter(
                DB::where('reservasi', ['id_pelanggan' => $m['id_pelanggan']]),
                fn($r) => $r['status_reservasi'] === 'selesai'
            ));
        }

        render_view('admin/membership', [
            'pageTitle'    => 'Kelola Membership',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $members,
            'skemas'       => DB::all('skema_diskon', 'minimal_reservasi', 'ASC'),
        ], 'dashboard');
    }

    private static function diskon(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $op = $_POST['op'] ?? '';
            if ($op === 'save') {
                $id = (int)($_POST['id_skema_diskon'] ?? 0);
                $data = [
                    'nama_skema'        => trim($_POST['nama_skema'] ?? ''),
                    'minimal_reservasi' => (int)($_POST['minimal_reservasi'] ?? 1),
                    'presentase_diskon' => (float)($_POST['presentase_diskon'] ?? 0),
                    'status'            => $_POST['status'] ?? 'aktif',
                ];
                if ($data['nama_skema'] === '' || $data['minimal_reservasi'] < 1) {
                    flash('error', 'Nama skema dan minimal reservasi wajib diisi dengan benar.');
                    redirect('admin/diskon');
                }
                if ($id > 0) {
                    DB::update('skema_diskon', $id, $data);
                    flash('success', 'Skema diskon berhasil diperbarui.');
                } else {
                    DB::insert('skema_diskon', $data);
                    flash('success', 'Skema diskon baru berhasil ditambahkan.');
                }
            } elseif ($op === 'delete') {
                DB::delete('skema_diskon', (int)($_POST['id_skema_diskon'] ?? 0));
                flash('info', 'Skema diskon dihapus.');
            }
            redirect('admin/diskon');
        }

        render_view('admin/diskon', [
            'pageTitle'    => 'Kelola Skema Diskon',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => DB::all('skema_diskon', 'minimal_reservasi', 'ASC'),
        ], 'dashboard');
    }

    private static function transaksi(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $id = (int)($_POST['id_transaksi'] ?? 0);
            $newStatus = $_POST['status_pembayaran'] ?? 'DP terverifikasi';
            if (!in_array($newStatus, ['belum dibayar', 'DP terverifikasi', 'lunas', 'ditolak'], true)) {
                flash('error', 'Status pembayaran tidak valid.');
                redirect('admin/transaksi');
            }
            $trx = DB::find('transaksi', $id);
            if ($trx) {
                DB::update('transaksi', $id, ['status_pembayaran' => $newStatus]);
                $res = DB::find('reservasi', $trx['id_reservasi']);
                if ($res) {
                    if ($newStatus === 'DP terverifikasi' && $res['status_reservasi'] === 'menunggu') {
                        DB::update('reservasi', $res['id_reservasi'], ['status_reservasi' => 'terkonfirmasi']);
                    }
                    if ($newStatus === 'lunas' && $res['status_reservasi'] !== 'selesai') {
                        DB::update('reservasi', $res['id_reservasi'], ['status_reservasi' => 'selesai']);
                        calculate_member_discount((int)$res['id_pelanggan']);
                    }
                    $pel = DB::find('pelanggan', $res['id_pelanggan']);
                    if ($pel) {
                        send_whatsapp_notification(
                            (int)$pel['id_user'],
                            'konfirmasi reservasi',
                            "Halo {$pel['nama']}, status pembayaran reservasi #{$res['id_reservasi']} kini: " . strtoupper($newStatus) . ". - Ratna Wedding",
                            (int)$res['id_reservasi']
                        );
                    }
                }
                flash('success', "Status transaksi #{$id} diperbarui menjadi '{$newStatus}'.");
            }
            redirect('admin/transaksi');
        }

        $rows = DB::all('transaksi', 'id_transaksi', 'DESC');
        foreach ($rows as &$t) {
            $r = DB::find('reservasi', $t['id_reservasi']);
            if ($r) {
                $t['reservasi'] = enrich_reservations([$r])[0];
            } else {
                $t['reservasi'] = null;
            }
        }

        render_view('admin/transaksi', [
            'pageTitle'    => 'Kelola Transaksi & Verifikasi DP',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
        ], 'dashboard');
    }

    private static function laporan(array $user, string $route): void
    {
        $start = trim($_GET['start'] ?? '');
        $end = trim($_GET['end'] ?? '');
        $rows = enrich_reservations(DB::all('reservasi', 'tanggal_acara', 'DESC'));
        $rows = array_values(array_filter($rows, function ($r) use ($start, $end) {
            if ($start !== '' && $r['tanggal_acara'] < $start) return false;
            if ($end !== '' && $r['tanggal_acara'] > $end) return false;
            return true;
        }));
        $totalRevenue = 0;
        $totalDiscount = 0;
        foreach ($rows as $r) {
            $trx = $r['transaksi'];
            if ($trx && in_array($trx['status_pembayaran'], ['DP terverifikasi', 'lunas'], true)) {
                $totalRevenue += (float)$trx['total_bayar'];
                $totalDiscount += (float)$trx['diskon'];
            }
        }
        render_view('admin/laporan', [
            'pageTitle'     => 'Laporan Reservasi & Transaksi',
            'currentRoute'  => $route,
            'user'          => $user,
            'rows'          => $rows,
            'start'         => $start,
            'end'           => $end,
            'totalRevenue'  => $totalRevenue,
            'totalDiscount' => $totalDiscount,
        ], 'dashboard');
    }

    private static function notifikasi(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $idUser = (int)($_POST['id_user'] ?? 0);
            $jenis  = trim($_POST['jenis_notifikasi'] ?? 'konfirmasi reservasi');
            $pesan  = trim($_POST['pesan'] ?? '');
            if ($idUser <= 0 || $pesan === '') {
                flash('error', 'Penerima dan isi pesan wajib diisi.');
                redirect('admin/notifikasi');
            }
            $res = send_whatsapp_notification($idUser, $jenis, $pesan);
            if ($res['status'] === 'terkirim') {
                flash('success', 'Notifikasi WhatsApp berhasil dikirim. ' . $res['detail']);
            } else {
                flash('error', 'Pengiriman gagal: ' . $res['detail']);
            }
            redirect('admin/notifikasi');
        }

        $notifs = DB::all('notifikasi', 'id_notifikasi', 'DESC');
        $userMap = [];
        foreach (DB::all('user') as $u) $userMap[$u['id_user']] = $u;
        foreach ($notifs as &$n) {
            $n['user'] = $userMap[$n['id_user']] ?? null;
        }

        render_view('admin/notifikasi', [
            'pageTitle'    => 'WhatsApp Gateway & Riwayat Notifikasi',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $notifs,
            'users'        => DB::all('user', 'nama', 'ASC'),
        ], 'dashboard');
    }

    private static function googleCalendar(array $user, string $route): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $idRes = (int)($_POST['id_reservasi'] ?? 0);
            if (($_POST['op'] ?? '') === 'delete_event' && $idRes > 0) {
                $result = remove_google_calendar_event($idRes);
                flash($result['ok'] ? 'success' : 'error', $result['message']);
            } elseif ($idRes > 0) {
                $res = sync_google_calendar_event($idRes);
                flash($res['ok'] ? 'success' : 'error', $res['message']);
            } else {
                $all = DB::all('reservasi');
                $count = 0;
                $failed = 0;
                foreach ($all as $r) {
                    if ($r['status_reservasi'] === 'dibatalkan') continue;
                    $out = sync_google_calendar_event((int)$r['id_reservasi']);
                    if ($out['ok']) {
                        $count++;
                    } else {
                        $failed++;
                    }
                }
                flash($failed ? 'warning' : 'success', "{$count} reservasi tersinkron ke Google Calendar; {$failed} gagal.");
            }
            redirect('admin/google_calendar');
        }

        $month = $_GET['month'] ?? date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $rows = enrich_reservations(DB::all('reservasi', 'tanggal_acara', 'ASC'));

        render_view('admin/google_calendar', [
            'pageTitle'    => 'Sinkronisasi Google Calendar API',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
            'month'        => $month,
        ], 'dashboard');
    }

    private static function runCron(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('admin/notifikasi');
        }
        verify_csrf();
        $result = run_h1_reminder_cron();
        flash($result['failed'] ? 'warning' : 'success', "Cronjob pengingat H-1 ({$result['target_date']}) selesai: {$result['sent']} pesan terkirim, {$result['failed']} gagal, {$result['skipped']} dilewati.");
        redirect('admin/notifikasi');
    }
}
