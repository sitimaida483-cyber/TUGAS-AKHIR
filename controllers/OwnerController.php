<?php
/**
 * OwnerController — Fitur aktor Owner / Pemilik Ratna Wedding
 */
class OwnerController
{
    public static function handle(string $action, string $route): void
    {
        $user = require_role(['owner']);
        match ($action) {
            'dashboard'          => self::dashboard($user, $route),
            'laporan_reservasi'  => self::laporanReservasi($user, $route),
            'laporan_pendapatan' => self::laporanPendapatan($user, $route),
            'rekap_transaksi'    => self::rekapTransaksi($user, $route),
            'layanan_populer'    => self::layananPopuler($user, $route),
            default              => self::dashboard($user, 'owner/dashboard'),
        };
    }

    private static function dashboard(array $user, string $route): void
    {
        $res = enrich_reservations(DB::all('reservasi', 'tanggal_acara', 'DESC'));
        $trx = DB::all('transaksi');
        $pendapatan = 0.0;
        $diskonTotal = 0.0;
        $lunasCount = 0;
        foreach ($trx as $t) {
            if (in_array($t['status_pembayaran'], ['DP terverifikasi', 'lunas'], true)) {
                $pendapatan += (float)$t['total_bayar'];
                $diskonTotal += (float)$t['diskon'];
            }
            if ($t['status_pembayaran'] === 'lunas') $lunasCount++;
        }
        $rankings = compute_service_rankings();

        // Status breakdown untuk visual bar
        $statusCount = ['menunggu'=>0,'terkonfirmasi'=>0,'diproses'=>0,'selesai'=>0,'dibatalkan'=>0];
        foreach ($res as $r) {
            $s = $r['status_reservasi'];
            if (isset($statusCount[$s])) $statusCount[$s]++;
        }

        render_view('owner/dashboard', [
            'pageTitle'     => 'Dashboard Usaha Owner',
            'currentRoute'  => $route,
            'user'          => $user,
            'pendapatan'    => $pendapatan,
            'diskonTotal'   => $diskonTotal,
            'totalRes'      => count($res),
            'totalMember'   => count(DB::where('membership', ['status' => 'aktif'])),
            'lunasCount'    => $lunasCount,
            'statusCount'   => $statusCount,
            'topPopular'    => array_slice($rankings['popular'], 0, 5),
            'recentRes'     => array_slice($res, 0, 5),
        ], 'dashboard');
    }

    private static function laporanReservasi(array $user, string $route): void
    {
        $start = trim($_GET['start'] ?? '');
        $end = trim($_GET['end'] ?? '');
        $rows = enrich_reservations(DB::all('reservasi', 'tanggal_acara', 'DESC'));
        $rows = array_values(array_filter($rows, function ($r) use ($start, $end) {
            if ($start !== '' && $r['tanggal_acara'] < $start) return false;
            if ($end !== '' && $r['tanggal_acara'] > $end) return false;
            return true;
        }));

        render_view('owner/laporan_reservasi', [
            'pageTitle'    => 'Laporan Reservasi',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
            'start'        => $start,
            'end'          => $end,
        ], 'dashboard');
    }

    private static function laporanPendapatan(array $user, string $route): void
    {
        $rows = DB::all('transaksi', 'tanggal_transaksi', 'DESC');
        $byMonth = [];
        $totalBruto = 0;
        $totalDiskon = 0;
        $totalNetto = 0;
        foreach ($rows as &$t) {
            $r = DB::find('reservasi', $t['id_reservasi']);
            $t['reservasi'] = $r ? enrich_reservations([$r])[0] : null;
            if (in_array($t['status_pembayaran'], ['DP terverifikasi', 'lunas'], true)) {
                $m = substr($t['tanggal_transaksi'], 0, 7);
                $byMonth[$m] = ($byMonth[$m] ?? 0) + (float)$t['total_bayar'];
                $totalBruto += (float)$t['total_harga'];
                $totalDiskon += (float)$t['diskon'];
                $totalNetto += (float)$t['total_bayar'];
            }
        }
        ksort($byMonth);

        render_view('owner/laporan_pendapatan', [
            'pageTitle'    => 'Laporan Pendapatan',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
            'byMonth'      => $byMonth,
            'totalBruto'   => $totalBruto,
            'totalDiskon'  => $totalDiskon,
            'totalNetto'   => $totalNetto,
        ], 'dashboard');
    }

    private static function rekapTransaksi(array $user, string $route): void
    {
        $rows = DB::all('transaksi', 'id_transaksi', 'DESC');
        foreach ($rows as &$t) {
            $r = DB::find('reservasi', $t['id_reservasi']);
            $t['reservasi'] = $r ? enrich_reservations([$r])[0] : null;
        }
        render_view('owner/rekap_transaksi', [
            'pageTitle'    => 'Rekap Transaksi',
            'currentRoute' => $route,
            'user'         => $user,
            'rows'         => $rows,
        ], 'dashboard');
    }

    private static function layananPopuler(array $user, string $route): void
    {
        $start = trim($_GET['start'] ?? '');
        $end = trim($_GET['end'] ?? '');
        $rankings = compute_service_rankings($start ?: null, $end ?: null);

        render_view('owner/layanan_populer', [
            'pageTitle'    => 'Layanan Terpopuler & Best Seller',
            'currentRoute' => $route,
            'user'         => $user,
            'rankings'     => $rankings,
            'start'        => $start,
            'end'          => $end,
        ], 'dashboard');
    }
}
