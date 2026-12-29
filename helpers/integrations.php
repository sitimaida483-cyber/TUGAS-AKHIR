<?php
/**
 * Integrasi Pihak Ketiga:
 * 1. WhatsApp Gateway Fonnte
 * 2. Google Calendar API
 */

function send_whatsapp_notification(int $idUser, string $jenis, string $pesan, ?int $idReservasi = null): array
{
    $user = DB::find('user', $idUser);
    $phone = $user['no_telepon'] ?? '';
    $mode = app_config('fonnte_mode', 'simulation');
    $token = app_config('fonnte_token', '');
    $status = 'gagal';
    $detail = 'Pengguna tidak ditemukan.';

    if ($user && !$phone) {
        $status = 'gagal';
        $detail = 'Nomor WhatsApp pengguna kosong.';
    } elseif ($user && $mode === 'simulation') {
        $status = 'terkirim';
        $detail = 'Terkirim via mode simulasi Fonnte.';
    } elseif ($user && $mode === 'live' && $token === '') {
        $detail = 'Token Fonnte belum diatur pada file .env.';
    } elseif ($user && $mode === 'live' && !extension_loaded('curl')) {
        $detail = 'Ekstensi cURL belum aktif pada PHP.';
    } elseif ($user && $mode === 'live') {
        $curl = curl_init();
        if ($curl === false) {
            $detail = 'Tidak dapat memulai koneksi ke Fonnte.';
        } else {
        curl_setopt_array($curl, [
            CURLOPT_URL            => app_config('fonnte_url', 'https://api.fonnte.com/send'),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => [
                'target'  => $phone,
                'message' => $pesan,
            ],
            CURLOPT_HTTPHEADER     => [
                "Authorization: {$token}",
            ],
        ]);
        $response = curl_exec($curl);
        $err = curl_error($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false || $err !== '') {
            $detail = 'Koneksi Fonnte gagal: ' . $err;
        } elseif ($httpCode < 200 || $httpCode >= 300) {
            $detail = "Fonnte merespons HTTP {$httpCode}.";
        } else {
            $json = json_decode((string)$response, true);
            if (!empty($json['status'])) {
                $status = 'terkirim';
                $detail = 'Terkirim melalui WhatsApp Gateway Fonnte.';
            } else {
                $detail = 'Fonnte merespons gagal: ' . ($json['reason'] ?? 'Unknown error');
            }
        }
        }
    } elseif ($user) {
        $detail = 'Mode Fonnte tidak valid; gunakan simulation atau live.';
    }

    try {
        $id = DB::insert('notifikasi', [
            'id_user'          => $idUser,
            'id_reservasi'     => $idReservasi,
            'jenis_notifikasi' => $jenis,
            'pesan'            => $pesan,
            'waktu_kirim'      => date('Y-m-d H:i:s'),
            'status_kirim'     => $status,
        ]);
    } catch (PDOException $e) {
        error_log('Gagal menyimpan riwayat WhatsApp: ' . $e->getMessage());
        return [
            'id_notifikasi' => 0,
            'status' => 'gagal',
            'detail' => $detail . ' Riwayat notifikasi gagal disimpan.',
        ];
    }

    return [
        'id_notifikasi' => $id,
        'status'        => $status,
        'detail'        => $detail,
    ];
}

function sync_google_calendar_event(int $idReservasi): array
{
    $reservasi = DB::find('reservasi', $idReservasi);
    if (!$reservasi) {
        return ['ok' => false, 'message' => 'Data reservasi tidak ditemukan.'];
    }

    $pelanggan = DB::find('pelanggan', $reservasi['id_pelanggan']);
    $kapster   = DB::find('kapster', $reservasi['id_kapster']);
    $layanan   = DB::find('layanan', $reservasi['id_layanan']);

    $summary = sprintf(
        'Ratna Wedding - %s (%s)',
        $layanan['nama_layanan'] ?? 'Layanan',
        $pelanggan['nama'] ?? 'Pelanggan'
    );
    $startIso = $reservasi['tanggal_acara'] . 'T' . substr($reservasi['jam_acara'], 0, 5) . ':00+08:00';
    $endTs = strtotime($reservasi['tanggal_acara'] . ' ' . $reservasi['jam_acara'])
        + service_duration_minutes($layanan ?? []) * 60;
    $endIso = date('Y-m-d\TH:i:s', $endTs) . '+08:00';

    $mode = app_config('gcal_mode', 'simulation');
    $token = app_config('gcal_access_token', '');
    $calendarId = urlencode((string)app_config('gcal_calendar_id', 'primary'));

    if ($mode === 'live' && $token === '') {
        return ['ok' => false, 'message' => 'Google Calendar access token belum diatur pada file .env.'];
    }
    if ($mode === 'live' && !extension_loaded('curl')) {
        return ['ok' => false, 'message' => 'Ekstensi cURL belum aktif pada PHP.'];
    }
    if ($mode === 'live') {
        $payload = json_encode([
            'summary'     => $summary,
            'description' => "Kapster: " . ($kapster['nama'] ?? '-') . "\nCatatan: " . ($reservasi['catatan'] ?? '-'),
            'location'    => app_config('address'),
            'start'       => ['dateTime' => $startIso, 'timeZone' => app_config('timezone', 'Asia/Makassar')],
            'end'         => ['dateTime' => $endIso, 'timeZone' => app_config('timezone', 'Asia/Makassar')],
        ]);

        $eventId = $reservasi['google_event_id'] ?? '';
        $url = "https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events" . ($eventId ? "/{$eventId}" : '');
        $method = $eventId ? 'PUT' : 'POST';

        $curl = curl_init();
        if ($curl === false) {
            return ['ok' => false, 'message' => 'Tidak dapat memulai koneksi ke Google Calendar API.'];
        }
        curl_setopt_array($curl, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$token}",
                'Content-Type: application/json',
            ],
        ]);
        $response = curl_exec($curl);
        $err = curl_error($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($response === false || $err !== '') {
            return ['ok' => false, 'message' => 'Gagal menghubungi Google Calendar API: ' . $err];
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            return ['ok' => false, 'message' => "Google Calendar API merespons HTTP {$httpCode}."];
        }
        $json = json_decode((string)$response, true);
        if (!empty($json['id'])) {
            DB::update('reservasi', $idReservasi, [
                'google_event_id'  => $json['id'],
                'google_synced_at' => date('Y-m-d H:i:s'),
            ]);
            return ['ok' => true, 'event_id' => $json['id'], 'message' => 'Berhasil disinkronkan ke Google Calendar.'];
        }
        return ['ok' => false, 'message' => 'Google Calendar API menolak permintaan. Periksa token akses.'];
    }
    if ($mode !== 'simulation') {
        return ['ok' => false, 'message' => 'Mode Google Calendar tidak valid; gunakan simulation atau live.'];
    }

    // Mode simulasi siap uji coba lokal
    $eventId = $reservasi['google_event_id'] ?: ('gcal_rw_' . (1000 + $idReservasi));
    DB::update('reservasi', $idReservasi, [
        'google_event_id'  => $eventId,
        'google_synced_at' => date('Y-m-d H:i:s'),
    ]);

    return [
        'ok'       => true,
        'event_id' => $eventId,
        'message'  => "Event {$eventId} tersinkronisasi (mode simulasi Google Calendar API).",
    ];
}

function remove_google_calendar_event(int $idReservasi): array
{
    $reservasi = DB::find('reservasi', $idReservasi);
    if (!$reservasi || empty($reservasi['google_event_id'])) {
        return ['ok' => true, 'message' => 'Tidak ada event kalender yang perlu dihapus.'];
    }
    $mode = app_config('gcal_mode', 'simulation');
    $token = app_config('gcal_access_token', '');
    if ($mode === 'live' && $token === '') {
        return ['ok' => false, 'message' => 'Google Calendar access token belum diatur pada file .env.'];
    }
    if ($mode === 'live' && !extension_loaded('curl')) {
        return ['ok' => false, 'message' => 'Ekstensi cURL belum aktif pada PHP.'];
    }
    if ($mode === 'live') {
        $calendarId = urlencode((string)app_config('gcal_calendar_id', 'primary'));
        $eventId = urlencode($reservasi['google_event_id']);
        $curl = curl_init();
        if ($curl === false) {
            return ['ok' => false, 'message' => 'Tidak dapat memulai koneksi ke Google Calendar API.'];
        }
        curl_setopt_array($curl, [
            CURLOPT_URL            => "https://www.googleapis.com/calendar/v3/calendars/{$calendarId}/events/{$eventId}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CUSTOMREQUEST  => 'DELETE',
            CURLOPT_HTTPHEADER     => ["Authorization: Bearer {$token}"],
        ]);
        $response = curl_exec($curl);
        $err = curl_error($curl);
        $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($response === false || $err !== '') {
            return ['ok' => false, 'message' => 'Gagal menghubungi Google Calendar API: ' . $err];
        }
        if ($httpCode !== 404 && ($httpCode < 200 || $httpCode >= 300)) {
            return ['ok' => false, 'message' => "Google Calendar API merespons HTTP {$httpCode}."];
        }
    } elseif ($mode !== 'simulation') {
        return ['ok' => false, 'message' => 'Mode Google Calendar tidak valid; gunakan simulation atau live.'];
    }
    DB::update('reservasi', $idReservasi, [
        'google_event_id'  => null,
        'google_synced_at' => null,
    ]);
    return ['ok' => true, 'message' => 'Event kalender berhasil dihapus.'];
}

function run_h1_reminder_cron(): array
{
    $tomorrow = date('Y-m-d', strtotime('+1 day'));
    $reservations = DB::where('reservasi', ['tanggal_acara' => $tomorrow]);
    $existingNotifs = DB::where('notifikasi', ['jenis_notifikasi' => 'pengingat jadwal']);
    $sentFor = [];
    foreach ($existingNotifs as $n) {
        if (!empty($n['id_reservasi']) && $n['status_kirim'] === 'terkirim') {
            $sentFor[(int)$n['id_reservasi']] = true;
        }
    }

    $sent = 0;
    $failed = 0;
    $skipped = 0;
    foreach ($reservations as $r) {
        if (!in_array($r['status_reservasi'], ['menunggu', 'terkonfirmasi'], true)) {
            $skipped++;
            continue;
        }
        if (!empty($sentFor[(int)$r['id_reservasi']])) {
            $skipped++;
            continue;
        }
        $pelanggan = DB::find('pelanggan', $r['id_pelanggan']);
        $kapster   = DB::find('kapster', $r['id_kapster']);
        $layanan   = DB::find('layanan', $r['id_layanan']);
        if (!$pelanggan) continue;

        $pesan = sprintf(
            'Pengingat H-1: Halo %s, jadwal %s Anda besok (%s) pukul %s bersama Kapster %s. Mohon hadir 15 menit sebelumnya. - Ratna Wedding',
            $pelanggan['nama'],
            $layanan['nama_layanan'] ?? 'Layanan',
            tgl_indo($r['tanggal_acara']),
            jam_fmt($r['jam_acara']),
            $kapster['nama'] ?? '-'
        );
        $result = send_whatsapp_notification((int)$pelanggan['id_user'], 'pengingat jadwal', $pesan, (int)$r['id_reservasi']);
        if ($result['status'] === 'terkirim') {
            $sent++;
        } else {
            $failed++;
        }
    }

    return [
        'target_date' => $tomorrow,
        'sent'        => $sent,
        'failed'      => $failed,
        'skipped'     => $skipped,
    ];
}
