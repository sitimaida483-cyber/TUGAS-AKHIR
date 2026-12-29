<?php
/**
 * AuthController — Login, Registrasi Pelanggan, Logout
 */
class AuthController
{
    public static function handle(string $action, string $route): void
    {
        match ($action) {
            'login'    => self::login($route),
            'register' => self::register($route),
            'logout'   => self::logout(),
            'demo'     => self::quickDemoLogin(),
            default    => self::login($route),
        };
    }

    private static function login(string $route): void
    {
        $user = current_user();
        if ($user) {
            redirect(dashboard_route_for($user['role']));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $email = strtolower(trim($_POST['email'] ?? ''));
            $password = $_POST['password'] ?? '';

            if ($email === '' || $password === '') {
                flash('error', 'Email dan password wajib diisi.');
                redirect('auth/login');
            }

            $found = DB::findBy('user', 'email', $email);
            if (!$found || !password_verify($password, $found['password'])) {
                flash('error', 'Email atau password tidak sesuai.');
                redirect('auth/login');
            }
            if (($found['status'] ?? 'aktif') !== 'aktif') {
                flash('error', 'Akun Anda sedang nonaktif. Silakan hubungi Admin Ratna Wedding.');
                redirect('auth/login');
            }

            $_SESSION['user_id'] = (int)$found['id_user'];
            flash('success', 'Selamat datang kembali, ' . $found['nama'] . '!');
            redirect(dashboard_route_for($found['role']));
        }

        render_view('public/login', [
            'pageTitle'    => 'Masuk Akun',
            'currentRoute' => $route,
        ], 'public');
    }

    private static function quickDemoLogin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('auth/login');
        }
        verify_csrf();
        $role = $_GET['role'] ?? 'pelanggan';
        if (!in_array($role, ['pelanggan', 'admin', 'owner', 'kapster'], true)) {
            flash('error', 'Peran akun demo tidak valid.');
            redirect('auth/login');
        }
        $users = DB::where('user', ['role' => $role, 'status' => 'aktif']);
        if ($users) {
            $_SESSION['user_id'] = (int)$users[0]['id_user'];
            flash('success', 'Masuk cepat sebagai ' . ucfirst($role) . ' (' . $users[0]['nama'] . ').');
            redirect(dashboard_route_for($users[0]['role']));
        }
        flash('error', 'Akun demo untuk peran tersebut tidak ditemukan.');
        redirect('auth/login');
    }

    private static function register(string $route): void
    {
        if (current_user()) {
            redirect(dashboard_route_for(current_user()['role']));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verify_csrf();
            $nama     = trim($_POST['nama'] ?? '');
            $email    = strtolower(trim($_POST['email'] ?? ''));
            $telepon  = trim($_POST['no_telepon'] ?? '');
            $alamat   = trim($_POST['alamat'] ?? '');
            $password = $_POST['password'] ?? '';
            $confirm  = $_POST['password_confirmation'] ?? '';

            if ($nama === '' || $email === '' || $telepon === '' || $password === '') {
                flash('error', 'Semua kolom bertanda wajib harus dilengkapi.');
                redirect('auth/register');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                flash('error', 'Format email tidak valid.');
                redirect('auth/register');
            }
            if (strlen($nama) > 100 || strlen($email) > 100 || strlen($telepon) > 15 || !preg_match('/^[0-9+() -]{8,15}$/', $telepon)) {
                flash('error', 'Nama, email, atau nomor telepon melebihi batas atau tidak valid.');
                redirect('auth/register');
            }
            if (strlen($password) < 6) {
                flash('error', 'Password minimal 6 karakter.');
                redirect('auth/register');
            }
            if ($password !== $confirm) {
                flash('error', 'Konfirmasi password tidak cocok.');
                redirect('auth/register');
            }
            if (DB::findBy('user', 'email', $email)) {
                flash('error', 'Email tersebut sudah terdaftar. Silakan gunakan email lain atau login.');
                redirect('auth/register');
            }

            $userId = DB::insert('user', [
                'nama'       => $nama,
                'email'      => $email,
                'password'   => password_hash($password, PASSWORD_DEFAULT),
                'no_telepon' => $telepon,
                'alamat'     => $alamat,
                'role'       => 'pelanggan',
                'status'     => 'aktif',
            ]);

            DB::insert('pelanggan', [
                'id_user'    => $userId,
                'nama'       => $nama,
                'no_telepon' => $telepon,
                'alamat'     => $alamat,
            ]);

            flash('success', 'Registrasi akun berhasil! Silakan masuk menggunakan email dan password Anda.');
            redirect('auth/login');
        }

        render_view('public/register', [
            'pageTitle'    => 'Daftar Akun Pelanggan',
            'currentRoute' => $route,
        ], 'public');
    }

    private static function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('auth/login');
        }
        verify_csrf();
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        flash('info', 'Anda telah keluar dari sesi akun.');
        redirect('auth/login');
    }
}
