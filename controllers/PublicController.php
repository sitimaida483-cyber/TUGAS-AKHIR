<?php
/**
 * PublicController — Halaman pengunjung umum (tanpa login)
 */
class PublicController
{
    public static function home(string $route): void
    {
        $layanan = array_slice(DB::where('layanan', ['status' => 'aktif']), 0, 6);
        $kapster = DB::where('kapster', ['status' => 'aktif']);
        $skema   = DB::where('skema_diskon', ['status' => 'aktif'], 'minimal_reservasi', 'ASC');
        $jadwal  = DB::where('jadwal_kapster', ['status' => 'tersedia'], 'tanggal', 'ASC');
        $jadwal  = array_values(array_filter($jadwal, fn($j) => $j['tanggal'] >= date('Y-m-d')));
        $jadwal  = array_slice($jadwal, 0, 6);

        $kapsterMap = [];
        foreach ($kapster as $k) $kapsterMap[$k['id_kapster']] = $k;

        render_view('public/home', [
            'pageTitle'    => 'Beranda',
            'currentRoute' => $route,
            'layanan'      => $layanan,
            'kapster'      => $kapster,
            'kapsterMap'   => $kapsterMap,
            'skema'        => $skema,
            'jadwal'       => $jadwal,
            'stats'        => [
                'layanan'   => count(DB::where('layanan', ['status' => 'aktif'])),
                'kapster'   => count($kapster),
                'reservasi' => count(DB::all('reservasi')),
            ],
        ], 'public');
    }

    public static function layanan(string $route): void
    {
        $kategori = trim($_GET['kategori'] ?? '');
        $all = DB::where('layanan', ['status' => 'aktif']);
        $categories = array_values(array_unique(array_map(fn($l) => $l['kategori'] ?? 'Rias Pengantin', $all)));
        if ($kategori !== '') {
            $all = array_values(array_filter($all, fn($l) => ($l['kategori'] ?? '') === $kategori));
        }

        render_view('public/layanan', [
            'pageTitle'    => 'Layanan & Paket Rias',
            'currentRoute' => $route,
            'layanan'      => $all,
            'categories'   => $categories,
            'kategori'     => $kategori,
        ], 'public');
    }

    public static function layananDetail(string $route, int $id): void
    {
        $item = DB::find('layanan', $id);
        if (!$item) {
            flash('warning', 'Layanan tidak ditemukan.');
            redirect('layanan');
        }
        $jadwal = DB::where('jadwal_kapster', ['status' => 'tersedia'], 'tanggal', 'ASC');
        $jadwal = array_values(array_filter($jadwal, fn($j) => $j['tanggal'] >= date('Y-m-d')));
        $kapsterMap = [];
        foreach (DB::all('kapster') as $k) $kapsterMap[$k['id_kapster']] = $k;

        render_view('public/layanan_detail', [
            'pageTitle'    => $item['nama_layanan'],
            'currentRoute' => 'layanan',
            'item'         => $item,
            'jadwal'       => array_slice($jadwal, 0, 5),
            'kapsterMap'   => $kapsterMap,
        ], 'public');
    }

    public static function jadwal(string $route): void
    {
        $tanggal = trim($_GET['tanggal'] ?? '');
        $idKapster = (int)($_GET['id_kapster'] ?? 0);
        $kapster = DB::where('kapster', ['status' => 'aktif']);
        $kapsterMap = [];
        foreach (DB::all('kapster') as $k) $kapsterMap[$k['id_kapster']] = $k;

        $jadwal = DB::all('jadwal_kapster', 'tanggal', 'ASC');
        $jadwal = array_values(array_filter($jadwal, function ($j) use ($tanggal, $idKapster) {
            if ($j['status'] !== 'tersedia') return false;
            if ($tanggal !== '' && $j['tanggal'] !== $tanggal) return false;
            if ($tanggal === '' && $j['tanggal'] < date('Y-m-d')) return false;
            if ($idKapster > 0 && (int)$j['id_kapster'] !== $idKapster) return false;
            return true;
        }));

        render_view('public/jadwal', [
            'pageTitle'    => 'Jadwal Tersedia',
            'currentRoute' => $route,
            'jadwal'       => $jadwal,
            'kapster'      => $kapster,
            'kapsterMap'   => $kapsterMap,
            'tanggal'      => $tanggal,
            'idKapster'    => $idKapster,
        ], 'public');
    }
}
