<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-visual">
      <img src="<?= asset('assets/img/hero-bridal.jpg') ?>" alt="">
      <div>
        <span class="eyebrow" style="color:#f3dfb0">Akun pelanggan</span>
        <h2 style="font-size:36px;color:#fff">Simpan rencana hari istimewa Anda.</h2>
        <p style="color:rgba(255,255,255,.82)">Buat akun agar lebih mudah melihat layanan dan mengelola reservasi.</p>
      </div>
    </div>
    <div class="auth-form-pane">
      <h1>Daftar pelanggan</h1>
      <p class="text-muted">Isi data berikut untuk membuat akun.</p>
      <form method="post" action="<?= url('auth/register') ?>" class="mt-3">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="nama">Nama lengkap *</label>
          <input class="form-control" id="nama" name="nama" autocomplete="name" maxlength="100" required>
        </div>
        <div class="form-group">
          <label for="email">Email *</label>
          <input class="form-control" id="email" name="email" type="email" autocomplete="email" maxlength="100" required>
        </div>
        <div class="form-group">
          <label for="no_telepon">Nomor telepon *</label>
          <input class="form-control" id="no_telepon" name="no_telepon" type="tel" autocomplete="tel" maxlength="15" pattern="[0-9+() -]{8,15}" required>
        </div>
        <div class="form-group">
          <label for="alamat">Alamat</label>
          <textarea class="form-control" id="alamat" name="alamat" autocomplete="street-address"></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="password">Password *</label>
            <input class="form-control" id="password" name="password" type="password" minlength="6" autocomplete="new-password" required>
          </div>
          <div class="form-group">
            <label for="password_confirmation">Ulangi password *</label>
            <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" minlength="6" autocomplete="new-password" required>
          </div>
        </div>
        <button class="btn btn-primary btn-lg" type="submit" style="width:100%">Buat akun</button>
      </form>
      <p class="text-center mt-3">Sudah punya akun? <a class="text-primary" href="<?= url('auth/login') ?>">Masuk</a></p>
    </div>
  </div>
</section>
