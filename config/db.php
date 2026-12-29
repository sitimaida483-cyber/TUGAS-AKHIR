<?php
/**
 * Layer Database Terpadu (MySQL PDO + Automatic Demo Preview Store)
 *
 * Jika MySQL aktif dan database `ratna_wedding` sudah diimpor, sistem otomatis
 * menggunakan MySQL sesuai laporan. Jika belum tersedia, sistem otomatis berjalan
 * menggunakan `database/demo_store.json` agar seluruh tampilan & alur langsung
 * dapat dilihat dan dicoba tanpa hambatan.
 */

class DB
{
    private static ?PDO $pdo = null;
    private static string $mode = 'demo';
    private static string $jsonPath = '';
    private static ?array $cache = null;
    private static bool $initialized = false;

    private static array $primaryKeys = [
        'user'             => 'id_user',
        'pelanggan'        => 'id_pelanggan',
        'kapster'          => 'id_kapster',
        'layanan'          => 'id_layanan',
        'jadwal_kapster'   => 'id_jadwal',
        'skema_diskon'     => 'id_skema_diskon',
        'membership'       => 'id_membership',
        'reservasi'        => 'id_reservasi',
        'transaksi'        => 'id_transaksi',
        'detail_transaksi' => 'id_detail_transaksi',
        'notifikasi'       => 'id_notifikasi',
    ];

    public static function init(array $config): void
    {
        if (self::$initialized) {
            return;
        }
        self::$initialized = true;
        self::$jsonPath = dirname(__DIR__) . '/database/demo_store.json';

        $dbMode = strtolower((string)($config['db_mode'] ?? 'auto'));
        if (!in_array($dbMode, ['auto', 'mysql', 'demo'], true)) {
            throw new RuntimeException('DB_MODE harus bernilai auto, mysql, atau demo.');
        }

        if ($dbMode === 'mysql' && !extension_loaded('pdo_mysql')) {
            throw new RuntimeException('DB_MODE=mysql tetapi ekstensi pdo_mysql belum aktif di PHP.');
        }

        if ($dbMode !== 'demo' && extension_loaded('pdo_mysql')) {
            try {
                $db = $config['db'];
                $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['database']};charset={$db['charset']}";
                $pdo = new PDO($dsn, $db['username'], $db['password'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_TIMEOUT            => 1,
                ]);
                self::$pdo = $pdo;
                self::$mode = 'mysql';
                return;
            } catch (PDOException $e) {
                if ($dbMode === 'mysql') {
                    throw new RuntimeException('Koneksi MySQL gagal: ' . $e->getMessage(), 0, $e);
                }
                error_log('Koneksi MySQL gagal; aplikasi melanjutkan ke mode demo: ' . $e->getMessage());
            }
        } elseif ($dbMode === 'auto') {
            error_log('Ekstensi pdo_mysql tidak tersedia; aplikasi melanjutkan ke mode demo.');
        }

        if ($dbMode === 'mysql') {
            throw new RuntimeException('Koneksi MySQL tidak dapat dibuat.');
        }

        self::$mode = 'demo';
        if (!file_exists(self::$jsonPath)) {
            self::$cache = self::seedData();
            self::persistJson();
        } else {
            $raw = @file_get_contents(self::$jsonPath);
            $decoded = json_decode($raw ?: '', true);
            if (!is_array($decoded) || !isset($decoded['tables'])) {
                self::$cache = self::seedData();
                self::persistJson();
            } else {
                self::$cache = $decoded;
            }
        }
    }

    public static function mode(): string
    {
        return self::$mode;
    }

    public static function transaction(callable $callback)
    {
        if (self::isMysql()) {
            self::$pdo->beginTransaction();
            try {
                $result = $callback();
                self::$pdo->commit();
                return $result;
            } catch (Throwable $e) {
                if (self::$pdo->inTransaction()) {
                    self::$pdo->rollBack();
                }
                throw $e;
            }
        }

        $snapshot = self::$cache;
        try {
            return $callback();
        } catch (Throwable $e) {
            self::$cache = $snapshot;
            self::persistJson();
            throw $e;
        }
    }

    public static function claimScheduleSlot(int $idJadwal): bool
    {
        if (self::isMysql()) {
            $stmt = self::$pdo->prepare(
                "UPDATE `jadwal_kapster` SET `status` = 'terpesan' WHERE `id_jadwal` = :id AND `status` = 'tersedia'"
            );
            $stmt->execute([':id' => $idJadwal]);
            return $stmt->rowCount() === 1;
        }

        $schedule = self::find('jadwal_kapster', $idJadwal);
        return $schedule
            && $schedule['status'] === 'tersedia'
            && self::update('jadwal_kapster', $idJadwal, ['status' => 'terpesan']);
    }

    public static function isMysql(): bool
    {
        return self::$mode === 'mysql';
    }

    public static function pdo(): ?PDO
    {
        return self::$pdo;
    }

    public static function pk(string $table): string
    {
        return self::$primaryKeys[$table] ?? 'id';
    }

    public static function all(string $table, ?string $orderBy = null, string $dir = 'ASC'): array
    {
        if (self::isMysql()) {
            $sql = "SELECT * FROM `{$table}`";
            if ($orderBy) {
                $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
                $sql .= " ORDER BY `{$orderBy}` {$dir}";
            }
            return self::$pdo->query($sql)->fetchAll();
        }

        $rows = array_values(self::$cache['tables'][$table] ?? []);
        if ($orderBy) {
            $desc = strtoupper($dir) === 'DESC';
            usort($rows, function ($a, $b) use ($orderBy, $desc) {
                $va = $a[$orderBy] ?? '';
                $vb = $b[$orderBy] ?? '';
                if (is_numeric($va) && is_numeric($vb)) {
                    $cmp = $va <=> $vb;
                } else {
                    $cmp = strcmp((string)$va, (string)$vb);
                }
                return $desc ? -$cmp : $cmp;
            });
        }
        return $rows;
    }

    public static function where(string $table, array $conditions, ?string $orderBy = null, string $dir = 'ASC'): array
    {
        if (self::isMysql()) {
            $clauses = [];
            $params = [];
            foreach ($conditions as $col => $val) {
                if ($val === null) {
                    $clauses[] = "`{$col}` IS NULL";
                } else {
                    $clauses[] = "`{$col}` = :{$col}";
                    $params[":{$col}"] = $val;
                }
            }
            $sql = "SELECT * FROM `{$table}`";
            if ($clauses) {
                $sql .= ' WHERE ' . implode(' AND ', $clauses);
            }
            if ($orderBy) {
                $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
                $sql .= " ORDER BY `{$orderBy}` {$dir}";
            }
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }

        $rows = self::all($table, $orderBy, $dir);
        return array_values(array_filter($rows, function ($row) use ($conditions) {
            foreach ($conditions as $col => $val) {
                $rv = $row[$col] ?? null;
                if ($val === null) {
                    if ($rv !== null && $rv !== '') return false;
                } else {
                    if ((string)$rv !== (string)$val) return false;
                }
            }
            return true;
        }));
    }

    public static function find(string $table, $id): ?array
    {
        $pk = self::pk($table);
        $rows = self::where($table, [$pk => $id]);
        return $rows[0] ?? null;
    }

    public static function findForUpdate(string $table, $id): ?array
    {
        if (!self::isMysql()) {
            return self::find($table, $id);
        }
        $pk = self::pk($table);
        $stmt = self::$pdo->prepare("SELECT * FROM `{$table}` WHERE `{$pk}` = :id FOR UPDATE");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findBy(string $table, string $column, $value): ?array
    {
        $rows = self::where($table, [$column => $value]);
        return $rows[0] ?? null;
    }

    public static function insert(string $table, array $data): int
    {
        if (self::isMysql()) {
            $cols = array_keys($data);
            $quoted = array_map(fn($c) => "`{$c}`", $cols);
            $placeholders = array_map(fn($c) => ":{$c}", $cols);
            $sql = "INSERT INTO `{$table}` (" . implode(', ', $quoted) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = self::$pdo->prepare($sql);
            $stmt->execute($data);
            return (int)self::$pdo->lastInsertId();
        }

        $pk = self::pk($table);
        $nextId = (int)(self::$cache['auto_inc'][$table] ?? 1);
        $data[$pk] = $nextId;
        if (!isset($data['created_at']) && $table !== 'detail_transaksi') {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        self::$cache['tables'][$table][] = $data;
        self::$cache['auto_inc'][$table] = $nextId + 1;
        self::persistJson();
        return $nextId;
    }

    public static function update(string $table, $id, array $data): bool
    {
        $pk = self::pk($table);
        unset($data[$pk]);
        if (!$data) return false;

        if (self::isMysql()) {
            $sets = [];
            $params = [':__pk' => $id];
            foreach ($data as $col => $val) {
                $sets[] = "`{$col}` = :{$col}";
                $params[":{$col}"] = $val;
            }
            $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE `{$pk}` = :__pk";
            $stmt = self::$pdo->prepare($sql);
            return $stmt->execute($params);
        }

        $updated = false;
        foreach (self::$cache['tables'][$table] as &$row) {
            if ((string)($row[$pk] ?? '') === (string)$id) {
                foreach ($data as $k => $v) {
                    $row[$k] = $v;
                }
                $updated = true;
                break;
            }
        }
        if ($updated) {
            self::persistJson();
        }
        return $updated;
    }

    public static function delete(string $table, $id): bool
    {
        $pk = self::pk($table);
        if (self::isMysql()) {
            $stmt = self::$pdo->prepare("DELETE FROM `{$table}` WHERE `{$pk}` = :id");
            return $stmt->execute([':id' => $id]);
        }

        $before = count(self::$cache['tables'][$table] ?? []);
        self::$cache['tables'][$table] = array_values(array_filter(
            self::$cache['tables'][$table] ?? [],
            fn($row) => (string)($row[$pk] ?? '') !== (string)$id
        ));
        $changed = count(self::$cache['tables'][$table]) < $before;
        if ($changed) {
            self::persistJson();
        }
        return $changed;
    }

    private static function persistJson(): void
    {
        $dir = dirname(self::$jsonPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            self::$jsonPath,
            json_encode(self::$cache, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    private static function seedData(): array
    {
        $pw = password_hash('password123', PASSWORD_DEFAULT);
        $today = date('Y-m-d');
        $dPlus = fn(int $days) => date('Y-m-d', strtotime("+{$days} days"));
        $dMinus = fn(int $days) => date('Y-m-d', strtotime("-{$days} days"));

        return [
            'auto_inc' => [
                'user'             => 8,
                'pelanggan'        => 4,
                'kapster'          => 3,
                'layanan'          => 7,
                'jadwal_kapster'   => 12,
                'skema_diskon'     => 4,
                'membership'       => 3,
                'reservasi'        => 8,
                'transaksi'        => 8,
                'detail_transaksi' => 8,
                'notifikasi'       => 8,
            ],
            'tables' => [
                'user' => [
                    ['id_user'=>1,'nama'=>'Siti Maida','email'=>'admin@ratnawedding.id','password'=>$pw,'no_telepon'=>'081250001001','alamat'=>'Desa Kandangan Baru, Panyipatan, Tanah Laut','role'=>'admin','status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_user'=>2,'nama'=>'Hj. Ratna Dewi','email'=>'owner@ratnawedding.id','password'=>$pw,'no_telepon'=>'081250001002','alamat'=>'Desa Kandangan Baru, Panyipatan, Tanah Laut','role'=>'owner','status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_user'=>3,'nama'=>'Alya Rahma','email'=>'alya@ratnawedding.id','password'=>$pw,'no_telepon'=>'081250001003','alamat'=>'Jl. Ahmad Yani, Pelaihari, Tanah Laut','role'=>'kapster','status'=>'aktif','created_at'=>$dMinus(55).' 09:00:00'],
                    ['id_user'=>4,'nama'=>'Nisa Kartika','email'=>'nisa@ratnawedding.id','password'=>$pw,'no_telepon'=>'081250001004','alamat'=>'Kec. Panyipatan, Tanah Laut','role'=>'kapster','status'=>'aktif','created_at'=>$dMinus(50).' 09:00:00'],
                    ['id_user'=>5,'nama'=>'Dinda Permata','email'=>'dinda@mail.com','password'=>$pw,'no_telepon'=>'085248002001','alamat'=>'Desa Batu Tungku, Panyipatan','role'=>'pelanggan','status'=>'aktif','created_at'=>$dMinus(45).' 10:15:00'],
                    ['id_user'=>6,'nama'=>'Putri Amelia','email'=>'putri@mail.com','password'=>$pw,'no_telepon'=>'085248002002','alamat'=>'Desa Tanjung Dewa, Panyipatan','role'=>'pelanggan','status'=>'aktif','created_at'=>$dMinus(40).' 11:30:00'],
                    ['id_user'=>7,'nama'=>'Rina Wulandari','email'=>'rina@mail.com','password'=>$pw,'no_telepon'=>'085248002003','alamat'=>'Pelaihari, Tanah Laut','role'=>'pelanggan','status'=>'aktif','created_at'=>$dMinus(20).' 14:20:00'],
                ],
                'pelanggan' => [
                    ['id_pelanggan'=>1,'id_user'=>5,'nama'=>'Dinda Permata','no_telepon'=>'085248002001','alamat'=>'Desa Batu Tungku, Panyipatan','created_at'=>$dMinus(45).' 10:15:00'],
                    ['id_pelanggan'=>2,'id_user'=>6,'nama'=>'Putri Amelia','no_telepon'=>'085248002002','alamat'=>'Desa Tanjung Dewa, Panyipatan','created_at'=>$dMinus(40).' 11:30:00'],
                    ['id_pelanggan'=>3,'id_user'=>7,'nama'=>'Rina Wulandari','no_telepon'=>'085248002003','alamat'=>'Pelaihari, Tanah Laut','created_at'=>$dMinus(20).' 14:20:00'],
                ],
                'kapster' => [
                    ['id_kapster'=>1,'id_user'=>3,'nama'=>'Alya Rahma','no_telepon'=>'081250001003','alamat'=>'Jl. Ahmad Yani, Pelaihari, Tanah Laut','spesialisasi'=>'Rias Pengantin Adat & Modern','status'=>'aktif','created_at'=>$dMinus(55).' 09:00:00'],
                    ['id_kapster'=>2,'id_user'=>4,'nama'=>'Nisa Kartika','no_telepon'=>'081250001004','alamat'=>'Kec. Panyipatan, Tanah Laut','spesialisasi'=>'Makeup Flawless, Hijab Styling & Wisuda','status'=>'aktif','created_at'=>$dMinus(50).' 09:00:00'],
                ],
                'layanan' => [
                    ['id_layanan'=>1,'nama_layanan'=>'Paket Rias Pengantin Akad','kategori'=>'Rias Pengantin','deskripsi'=>'Rias pengantin flawless untuk akad nikah lengkap dengan hijab styling/sanggul modern, softlens, dan touch-up ringan.','durasi'=>'150 Menit','harga'=>1800000,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_layanan'=>2,'nama_layanan'=>'Paket Rias Pengantin Resepsi VIP','kategori'=>'Rias Pengantin','deskripsi'=>'Rias pengantin lengkap akad & resepsi, 2 pasang busana pengantin premium, melati segar, serta pendampingan penuh.','durasi'=>'300 Menit','harga'=>4500000,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_layanan'=>3,'nama_layanan'=>'Rias Pengantin Adat Banjar','kategori'=>'Adat','deskripsi'=>'Tata rias dan busana pengantin khas adat Banjar (Bagajah Gamuling / Baamar Galung Pancar Matahari) autentik & elegan.','durasi'=>'240 Menit','harga'=>3800000,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_layanan'=>4,'nama_layanan'=>'Makeup Prewedding Outdoor','kategori'=>'Prewedding','deskripsi'=>'Makeup tahan lama dengan nuansa natural glowing untuk sesi foto prewedding indoor maupun outdoor.','durasi'=>'120 Menit','harga'=>950000,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_layanan'=>5,'nama_layanan'=>'Makeup Ibu & Keluarga Pengantin','kategori'=>'Keluarga','deskripsi'=>'Rias wajah elegan dan penataan hijab/sanggul rapi untuk ibu pengantin, besan, atau keluarga inti.','durasi'=>'90 Menit','harga'=>450000,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_layanan'=>6,'nama_layanan'=>'Makeup Wisuda & Pesta','kategori'=>'Event','deskripsi'=>'Rias wajah segar dan tahan seharian untuk momen wisuda, lamaran, maupun acara formal lainnya.','durasi'=>'75 Menit','harga'=>350000,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                ],
                'jadwal_kapster' => [
                    ['id_jadwal'=>1,'id_kapster'=>1,'tanggal'=>$today,'jam_mulai'=>'08:00:00','jam_selesai'=>'11:00:00','status'=>'terpesan','created_at'=>$dMinus(14).' 08:00:00'],
                    ['id_jadwal'=>2,'id_kapster'=>2,'tanggal'=>$today,'jam_mulai'=>'13:00:00','jam_selesai'=>'15:00:00','status'=>'terpesan','created_at'=>$dMinus(14).' 08:00:00'],
                    ['id_jadwal'=>3,'id_kapster'=>1,'tanggal'=>$dPlus(1),'jam_mulai'=>'07:00:00','jam_selesai'=>'12:00:00','status'=>'terpesan','created_at'=>$dMinus(12).' 08:00:00'],
                    ['id_jadwal'=>4,'id_kapster'=>2,'tanggal'=>$dPlus(1),'jam_mulai'=>'09:00:00','jam_selesai'=>'11:00:00','status'=>'tersedia','created_at'=>$dMinus(10).' 08:00:00'],
                    ['id_jadwal'=>5,'id_kapster'=>1,'tanggal'=>$dPlus(2),'jam_mulai'=>'08:00:00','jam_selesai'=>'12:00:00','status'=>'tersedia','created_at'=>$dMinus(10).' 08:00:00'],
                    ['id_jadwal'=>6,'id_kapster'=>2,'tanggal'=>$dPlus(2),'jam_mulai'=>'13:00:00','jam_selesai'=>'16:00:00','status'=>'tersedia','created_at'=>$dMinus(10).' 08:00:00'],
                    ['id_jadwal'=>7,'id_kapster'=>1,'tanggal'=>$dPlus(3),'jam_mulai'=>'08:00:00','jam_selesai'=>'13:00:00','status'=>'terpesan','created_at'=>$dMinus(8).' 08:00:00'],
                    ['id_jadwal'=>8,'id_kapster'=>2,'tanggal'=>$dPlus(3),'jam_mulai'=>'09:00:00','jam_selesai'=>'11:30:00','status'=>'tersedia','created_at'=>$dMinus(8).' 08:00:00'],
                    ['id_jadwal'=>9,'id_kapster'=>1,'tanggal'=>$dPlus(5),'jam_mulai'=>'08:00:00','jam_selesai'=>'12:00:00','status'=>'tersedia','created_at'=>$dMinus(5).' 08:00:00'],
                    ['id_jadwal'=>10,'id_kapster'=>2,'tanggal'=>$dPlus(5),'jam_mulai'=>'10:00:00','jam_selesai'=>'13:00:00','status'=>'tersedia','created_at'=>$dMinus(5).' 08:00:00'],
                    ['id_jadwal'=>11,'id_kapster'=>1,'tanggal'=>$dPlus(7),'jam_mulai'=>'07:30:00','jam_selesai'=>'12:30:00','status'=>'tersedia','created_at'=>$dMinus(3).' 08:00:00'],
                ],
                'skema_diskon' => [
                    ['id_skema_diskon'=>1,'nama_skema'=>'Silver Member','minimal_reservasi'=>2,'presentase_diskon'=>5,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_skema_diskon'=>2,'nama_skema'=>'Gold Member','minimal_reservasi'=>4,'presentase_diskon'=>10,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                    ['id_skema_diskon'=>3,'nama_skema'=>'Platinum Bridal','minimal_reservasi'=>6,'presentase_diskon'=>15,'status'=>'aktif','created_at'=>$dMinus(60).' 08:00:00'],
                ],
                'membership' => [
                    ['id_membership'=>1,'id_pelanggan'=>1,'id_skema_diskon'=>1,'tanggal_daftar'=>$dMinus(35),'status'=>'aktif','created_at'=>$dMinus(35).' 09:00:00'],
                    ['id_membership'=>2,'id_pelanggan'=>2,'id_skema_diskon'=>1,'tanggal_daftar'=>$dMinus(25),'status'=>'aktif','created_at'=>$dMinus(25).' 10:00:00'],
                ],
                'reservasi' => [
                    ['id_reservasi'=>1,'id_pelanggan'=>1,'id_kapster'=>1,'id_layanan'=>2,'id_jadwal'=>null,'tanggal_acara'=>$dMinus(28),'jam_acara'=>'07:00:00','status_reservasi'=>'selesai','status_kehadiran'=>'hadir','catatan'=>'Busana akad ivory & resepsi champagne gold.','google_event_id'=>'gcal_rw_1001','google_synced_at'=>$dMinus(28).' 06:00:00','created_at'=>$dMinus(35).' 10:00:00'],
                    ['id_reservasi'=>2,'id_pelanggan'=>1,'id_kapster'=>2,'id_layanan'=>4,'id_jadwal'=>null,'tanggal_acara'=>$dMinus(16),'jam_acara'=>'14:00:00','status_reservasi'=>'selesai','status_kehadiran'=>'hadir','catatan'=>'Tema outdoor Pantai Takisung, natural glow.','google_event_id'=>'gcal_rw_1002','google_synced_at'=>$dMinus(16).' 12:00:00','created_at'=>$dMinus(22).' 15:20:00'],
                    ['id_reservasi'=>3,'id_pelanggan'=>2,'id_kapster'=>1,'id_layanan'=>3,'id_jadwal'=>null,'tanggal_acara'=>$dMinus(12),'jam_acara'=>'08:00:00','status_reservasi'=>'selesai','status_kehadiran'=>'hadir','catatan'=>'Adat Banjar Bagajah Gamuling lengkap.','google_event_id'=>'gcal_rw_1003','google_synced_at'=>$dMinus(12).' 06:30:00','created_at'=>$dMinus(20).' 09:40:00'],
                    ['id_reservasi'=>4,'id_pelanggan'=>2,'id_kapster'=>2,'id_layanan'=>5,'id_jadwal'=>null,'tanggal_acara'=>$dMinus(5),'jam_acara'=>'09:00:00','status_reservasi'=>'selesai','status_kehadiran'=>'hadir','catatan'=>'Makeup ibu pengantin & hijab do rapi.','google_event_id'=>'gcal_rw_1004','google_synced_at'=>$dMinus(5).' 07:30:00','created_at'=>$dMinus(10).' 13:10:00'],
                    ['id_reservasi'=>5,'id_pelanggan'=>3,'id_kapster'=>1,'id_layanan'=>1,'id_jadwal'=>1,'tanggal_acara'=>$today,'jam_acara'=>'08:00:00','status_reservasi'=>'diproses','status_kehadiran'=>'hadir','catatan'=>'Akad nikah pukul 10.30 WITA di Masjid Kandangan Baru.','google_event_id'=>'gcal_rw_1005','google_synced_at'=>$dMinus(1).' 09:00:00','created_at'=>$dMinus(7).' 11:00:00'],
                    ['id_reservasi'=>6,'id_pelanggan'=>1,'id_kapster'=>2,'id_layanan'=>6,'id_jadwal'=>2,'tanggal_acara'=>$today,'jam_acara'=>'13:00:00','status_reservasi'=>'terkonfirmasi','status_kehadiran'=>'belum hadir','catatan'=>'Makeup pesta keluarga, soft pink look.','google_event_id'=>'gcal_rw_1006','google_synced_at'=>$dMinus(1).' 10:00:00','created_at'=>$dMinus(4).' 16:45:00'],
                    ['id_reservasi'=>7,'id_pelanggan'=>2,'id_kapster'=>1,'id_layanan'=>2,'id_jadwal'=>3,'tanggal_acara'=>$dPlus(1),'jam_acara'=>'07:00:00','status_reservasi'=>'terkonfirmasi','status_kehadiran'=>'belum hadir','catatan'=>'Resepsi gedung Serbaguna Pelaihari.','google_event_id'=>'gcal_rw_1007','google_synced_at'=>$dMinus(2).' 14:00:00','created_at'=>$dMinus(3).' 12:15:00'],
                ],
                'transaksi' => [
                    ['id_transaksi'=>1,'id_reservasi'=>1,'tanggal_transaksi'=>$dMinus(28),'total_harga'=>4500000,'diskon'=>0,'total_bayar'=>4500000,'nominal_dp'=>1350000,'metode_pembayaran'=>'Transfer Bank BRI','bukti_pembayaran'=>'demo_bukti_1.svg','status_pembayaran'=>'lunas','created_at'=>$dMinus(35).' 10:05:00'],
                    ['id_transaksi'=>2,'id_reservasi'=>2,'tanggal_transaksi'=>$dMinus(16),'total_harga'=>950000,'diskon'=>0,'total_bayar'=>950000,'nominal_dp'=>285000,'metode_pembayaran'=>'Transfer Bank BRI','bukti_pembayaran'=>'demo_bukti_2.svg','status_pembayaran'=>'lunas','created_at'=>$dMinus(22).' 15:25:00'],
                    ['id_transaksi'=>3,'id_reservasi'=>3,'tanggal_transaksi'=>$dMinus(12),'total_harga'=>3800000,'diskon'=>0,'total_bayar'=>3800000,'nominal_dp'=>1140000,'metode_pembayaran'=>'Transfer Bank BRI','bukti_pembayaran'=>'demo_bukti_3.svg','status_pembayaran'=>'lunas','created_at'=>$dMinus(20).' 09:45:00'],
                    ['id_transaksi'=>4,'id_reservasi'=>4,'tanggal_transaksi'=>$dMinus(5),'total_harga'=>450000,'diskon'=>0,'total_bayar'=>450000,'nominal_dp'=>135000,'metode_pembayaran'=>'Tunai','bukti_pembayaran'=>'','status_pembayaran'=>'lunas','created_at'=>$dMinus(10).' 13:15:00'],
                    ['id_transaksi'=>5,'id_reservasi'=>5,'tanggal_transaksi'=>$today,'total_harga'=>1800000,'diskon'=>0,'total_bayar'=>1800000,'nominal_dp'=>540000,'metode_pembayaran'=>'Transfer Bank BRI','bukti_pembayaran'=>'demo_bukti_5.svg','status_pembayaran'=>'DP terverifikasi','created_at'=>$dMinus(7).' 11:05:00'],
                    ['id_transaksi'=>6,'id_reservasi'=>6,'tanggal_transaksi'=>$today,'total_harga'=>350000,'diskon'=>17500,'total_bayar'=>332500,'nominal_dp'=>100000,'metode_pembayaran'=>'Transfer Bank BRI','bukti_pembayaran'=>'demo_bukti_6.svg','status_pembayaran'=>'DP terverifikasi','created_at'=>$dMinus(4).' 16:50:00'],
                    ['id_transaksi'=>7,'id_reservasi'=>7,'tanggal_transaksi'=>$dPlus(1),'total_harga'=>4500000,'diskon'=>225000,'total_bayar'=>4275000,'nominal_dp'=>1282500,'metode_pembayaran'=>'Transfer Bank BRI','bukti_pembayaran'=>'','status_pembayaran'=>'belum dibayar','created_at'=>$dMinus(3).' 12:20:00'],
                ],
                'detail_transaksi' => [
                    ['id_detail_transaksi'=>1,'id_transaksi'=>1,'id_layanan'=>2,'jumlah'=>1,'harga_satuan'=>4500000,'subtotal'=>4500000],
                    ['id_detail_transaksi'=>2,'id_transaksi'=>2,'id_layanan'=>4,'jumlah'=>1,'harga_satuan'=>950000,'subtotal'=>950000],
                    ['id_detail_transaksi'=>3,'id_transaksi'=>3,'id_layanan'=>3,'jumlah'=>1,'harga_satuan'=>3800000,'subtotal'=>3800000],
                    ['id_detail_transaksi'=>4,'id_transaksi'=>4,'id_layanan'=>5,'jumlah'=>1,'harga_satuan'=>450000,'subtotal'=>450000],
                    ['id_detail_transaksi'=>5,'id_transaksi'=>5,'id_layanan'=>1,'jumlah'=>1,'harga_satuan'=>1800000,'subtotal'=>1800000],
                    ['id_detail_transaksi'=>6,'id_transaksi'=>6,'id_layanan'=>6,'jumlah'=>1,'harga_satuan'=>350000,'subtotal'=>350000],
                    ['id_detail_transaksi'=>7,'id_transaksi'=>7,'id_layanan'=>2,'jumlah'=>1,'harga_satuan'=>4500000,'subtotal'=>4500000],
                ],
                'notifikasi' => [
                    ['id_notifikasi'=>1,'id_user'=>5,'id_reservasi'=>1,'jenis_notifikasi'=>'konfirmasi reservasi','pesan'=>'Halo Dinda Permata, reservasi #1 (Paket Rias Pengantin Resepsi VIP) telah dikonfirmasi & disinkronkan ke Google Calendar.','waktu_kirim'=>$dMinus(35).' 10:06:00','status_kirim'=>'terkirim','created_at'=>$dMinus(35).' 10:06:00'],
                    ['id_notifikasi'=>2,'id_user'=>6,'id_reservasi'=>3,'jenis_notifikasi'=>'konfirmasi reservasi','pesan'=>'Halo Putri Amelia, reservasi #3 (Rias Pengantin Adat Banjar) telah dikonfirmasi oleh Ratna Wedding.','waktu_kirim'=>$dMinus(20).' 09:46:00','status_kirim'=>'terkirim','created_at'=>$dMinus(20).' 09:46:00'],
                    ['id_notifikasi'=>3,'id_user'=>7,'id_reservasi'=>5,'jenis_notifikasi'=>'pengingat jadwal','pesan'=>'Pengingat H-1: Halo Rina Wulandari, jadwal rias Akad Anda besok pukul 08:00 WITA bersama Kapster Alya Rahma.','waktu_kirim'=>$dMinus(1).' 09:00:00','status_kirim'=>'terkirim','created_at'=>$dMinus(1).' 09:00:00'],
                    ['id_notifikasi'=>4,'id_user'=>5,'id_reservasi'=>6,'jenis_notifikasi'=>'pengingat jadwal','pesan'=>'Pengingat H-1: Halo Dinda Permata, jadwal Makeup Wisuda & Pesta Anda besok pukul 13:00 WITA bersama Kapster Nisa Kartika.','waktu_kirim'=>$dMinus(1).' 09:01:00','status_kirim'=>'terkirim','created_at'=>$dMinus(1).' 09:01:00'],
                    ['id_notifikasi'=>5,'id_user'=>1,'id_reservasi'=>7,'jenis_notifikasi'=>'reservasi baru','pesan'=>'[Admin] Reservasi baru #7 dari Putri Amelia untuk Paket Rias Pengantin Resepsi VIP pada '.$dPlus(1).' 07:00 WITA.','waktu_kirim'=>$dMinus(3).' 12:20:00','status_kirim'=>'terkirim','created_at'=>$dMinus(3).' 12:20:00'],
                    ['id_notifikasi'=>6,'id_user'=>3,'id_reservasi'=>7,'jenis_notifikasi'=>'reservasi baru','pesan'=>'[Kapster] Jadwal baru #7 ditugaskan ke Alya Rahma pada '.$dPlus(1).' pukul 07:00 WITA.','waktu_kirim'=>$dMinus(3).' 12:20:00','status_kirim'=>'terkirim','created_at'=>$dMinus(3).' 12:20:00'],
                    ['id_notifikasi'=>7,'id_user'=>6,'id_reservasi'=>7,'jenis_notifikasi'=>'konfirmasi reservasi','pesan'=>'Halo Putri Amelia, reservasi #7 berhasil dibuat dengan diskon Silver Member (5%). Silakan selesaikan DP 30%.','waktu_kirim'=>$dMinus(3).' 12:21:00','status_kirim'=>'terkirim','created_at'=>$dMinus(3).' 12:21:00'],
                ],
            ],
        ];
    }
}
