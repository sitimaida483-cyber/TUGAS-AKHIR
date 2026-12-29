<section class="section">
  <div class="container">
    <p class="text-muted"><a href="<?= url('layanan') ?>">Layanan</a> / <?= e($item['kategori'] ?? 'Detail') ?></p>
    <div class="grid-2 mt-3" style="align-items:center">
      <img src="<?= asset(in_array($item['kategori'] ?? '', ['Rias Pengantin', 'Adat'], true) ? 'assets/img/service-attire.jpg' : 'assets/img/service-makeup.jpg') ?>" alt="<?= e($item['nama_layanan']) ?>" style="width:100%;height:420px;object-fit:cover;border-radius:var(--radius-xl)">
      <div>
        <span class="eyebrow"><?= e($item['kategori'] ?? 'Layanan') ?></span>
        <h1 style="font-size:clamp(34px,4vw,48px);color:var(--primary-dark);margin-bottom:14px"><?= e($item['nama_layanan']) ?></h1>
        <p class="text-muted"><?= e($item['deskripsi'] ?? '') ?></p>
        <div class="service-meta mt-3">
          <span class="price"><?= rupiah($item['harga'] ?? 0) ?></span>
          <span class="duration"><?= e($item['durasi'] ?? '') ?></span>
        </div>
        <div class="hero-cta mt-3">
          <a class="btn btn-primary btn-lg" href="<?= url('auth/register') ?>">Daftar untuk reservasi</a>
          <a class="btn btn-outline btn-lg" href="<?= url('jadwal') ?>">Cek jadwal</a>
        </div>
        <p class="form-hint mt-2">Sudah punya akun? <a class="text-primary" href="<?= url('auth/login') ?>">Masuk di sini</a>.</p>
      </div>
    </div>
    <?php if ($jadwal): ?>
      <div class="mt-4">
        <div class="section-head">
          <span class="eyebrow">Waktu terdekat</span>
          <h2>Jadwal yang tersedia</h2>
        </div>
        <div class="grid-3">
          <?php foreach ($jadwal as $slot): ?>
            <?php $artist = $kapsterMap[$slot['id_kapster']] ?? null; ?>
            <div class="card">
              <span class="badge badge-success">Tersedia</span>
              <h3 class="mt-2"><?= e(tgl_indo($slot['tanggal'], true)) ?></h3>
              <p class="text-muted mb-0"><?= e(jam_fmt($slot['jam_mulai'])) ?> · <?= e($artist['nama'] ?? 'Makeup artist') ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
