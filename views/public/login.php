<section class="auth-wrap">
  <div class="auth-card">
    <div class="auth-visual">
      <img src="<?= asset('assets/img/hero-bridal.jpg') ?>" alt="">
      <div>
        <span class="eyebrow" style="color:#f3dfb0">Selamat datang</span>
        <h2 style="font-size:36px;color:#fff">Momen cantik Anda dimulai di sini.</h2>
        <p style="color:rgba(255,255,255,.82)">Masuk untuk mengelola reservasi dan melihat jadwal Anda.</p>
      </div>
    </div>
    <div class="auth-form-pane">
      <h1>Masuk akun</h1>
      <p class="text-muted">Gunakan email dan password yang terdaftar.</p>
      <form method="post" action="<?= url('auth/login') ?>" class="mt-3">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="email">Email</label>
          <input class="form-control" id="email" name="email" type="email" autocomplete="email" required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary btn-lg" type="submit" style="width:100%">Masuk</button>
      </form>
      <p class="text-center mt-3">Belum punya akun? <a class="text-primary" href="<?= url('auth/register') ?>">Daftar pelanggan</a></p>
      <?php if (DB::mode() === 'demo'): ?>
        <div class="mt-4">
          <strong>Akses cepat pratinjau</strong>
          <p class="form-hint">Pilih akun demo untuk melihat panel sesuai peran.</p>
          <div class="demo-pills">
            <?php foreach (['pelanggan' => 'Pelanggan', 'admin' => 'Admin', 'owner' => 'Owner', 'kapster' => 'Kapster'] as $role => $label): ?>
              <form method="post" action="<?= url('auth/demo', ['role' => $role]) ?>"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><button class="demo-pill" type="submit"><strong><?= e($label) ?></strong><span>Masuk tanpa password</span></button></form>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
