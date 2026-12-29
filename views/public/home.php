<?php
$serviceImages = [
    'Rias Pengantin' => 'assets/img/service-attire.jpg',
    'Adat'           => 'assets/img/service-attire.jpg',
    'Prewedding'     => 'assets/img/service-makeup.jpg',
    'Keluarga'       => 'assets/img/service-makeup.jpg',
    'Event'          => 'assets/img/service-makeup.jpg',
];
?>
<section class="hero">
  <img class="hero-bg" src="<?= asset('assets/img/hero-bridal.jpg') ?>" alt="Rias pengantin Ratna Wedding">
  <div class="hero-overlay"></div>
  <div class="container">
    <div class="hero-content">
      <span class="hero-eyebrow">Bridal Atelier · Tanah Laut</span>
      <h1>Hari istimewa Anda, <em>dirias dengan sepenuh hati.</em></h1>
      <p>Rias pengantin dan layanan kecantikan yang dirancang untuk membuat setiap momen berharga terasa lebih istimewa.</p>
      <div class="hero-cta">
        <a class="btn btn-gold btn-lg" href="<?= url('layanan') ?>">Jelajahi Layanan</a>
        <a class="btn btn-outline btn-lg" href="<?= url('jadwal') ?>">Lihat Jadwal</a>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Temukan tampilan Anda</span>
      <h2>Layanan untuk setiap momen</h2>
      <p>Dari akad hingga perayaan, pilih paket rias yang paling sesuai dengan cerita Anda.</p>
    </div>
    <?php if ($layanan): ?>
      <div class="grid-3">
        <?php foreach ($layanan as $item): ?>
          <?php
            $category = $item['kategori'] ?? 'Layanan';
            $image = $serviceImages[$category] ?? 'assets/img/service-makeup.jpg';
          ?>
          <article class="service-card">
            <a class="service-card-media" href="<?= url('layanan', ['id' => (int)$item['id_layanan']]) ?>">
              <img src="<?= asset($image) ?>" alt="<?= e($item['nama_layanan']) ?>" loading="lazy">
              <span class="service-card-tag"><?= e($category) ?></span>
            </a>
            <div class="service-card-body">
              <h3><?= e($item['nama_layanan']) ?></h3>
              <p><?= e($item['deskripsi'] ?? '') ?></p>
              <div class="service-meta">
                <span class="price"><?= rupiah($item['harga'] ?? 0) ?></span>
                <span class="duration"><?= e($item['durasi'] ?? '') ?></span>
              </div>
              <a class="btn btn-soft" href="<?= url('layanan', ['id' => (int)$item['id_layanan']]) ?>">Lihat detail</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-4">
        <a class="btn btn-outline" href="<?= url('layanan') ?>">Lihat semua layanan</a>
      </div>
    <?php else: ?>
      <div class="card empty-state">Belum ada layanan yang tersedia.</div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-alt">
  <div class="container grid-2" style="align-items:center">
    <div>
      <span class="eyebrow">Tim profesional</span>
      <h2 style="font-size:clamp(30px,3.6vw,42px);color:var(--primary-dark);margin-bottom:14px">Sentuhan ahli untuk hari yang tak terlupakan</h2>
      <p class="text-muted">Tim makeup artist kami siap membantu mewujudkan tampilan yang nyaman, anggun, dan sesuai keinginan Anda.</p>
      <?php if ($kapster): ?>
        <div class="grid-2 mt-3">
          <?php foreach ($kapster as $artist): ?>
            <div class="card">
              <span class="eyebrow">Makeup artist</span>
              <h3><?= e($artist['nama']) ?></h3>
              <p class="text-muted mb-0"><?= e($artist['spesialisasi'] ?? 'Rias pengantin dan kecantikan') ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="card" style="padding:32px">
      <span class="eyebrow">Keuntungan member</span>
      <h3 style="font-size:28px;color:var(--primary-dark);margin-bottom:10px">Makin istimewa setiap kali kembali</h3>
      <p class="text-muted">Nikmati diskon khusus berdasarkan jumlah reservasi Anda.</p>
      <?php if ($skema): ?>
        <?php foreach ($skema as $tier): ?>
          <div class="flex-between" style="padding:12px 0;border-bottom:1px solid var(--border)">
            <span><strong><?= e($tier['nama_skema']) ?></strong><br><small class="text-muted">Mulai <?= (int)$tier['minimal_reservasi'] ?> reservasi</small></span>
            <span class="badge badge-info"><?= (int)$tier['presentase_diskon'] ?>% diskon</span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
      <a class="btn btn-primary mt-3" href="<?= url('auth/register') ?>">Buat akun pelanggan</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Rencanakan lebih awal</span>
      <h2>Jadwal yang tersedia</h2>
      <p>Pilih waktu yang cocok dan pesan jadwal rias Anda.</p>
    </div>
    <?php if ($jadwal): ?>
      <div class="grid-3">
        <?php foreach ($jadwal as $slot): ?>
          <?php $artist = $kapsterMap[$slot['id_kapster']] ?? null; ?>
          <div class="card">
            <div class="flex-between">
              <span class="badge badge-success">Tersedia</span>
              <span class="text-muted"><?= e(tgl_indo($slot['tanggal'], true)) ?></span>
            </div>
            <h3 class="mt-2"><?= e(jam_fmt($slot['jam_mulai'])) ?></h3>
            <p class="text-muted mb-0"><?= e($artist['nama'] ?? 'Makeup artist') ?> · sampai <?= e(substr($slot['jam_selesai'], 0, 5)) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="text-center mt-4">
        <a class="btn btn-outline" href="<?= url('jadwal') ?>">Cek semua jadwal</a>
      </div>
    <?php else: ?>
      <div class="card empty-state">Belum ada jadwal yang tersedia. Silakan cek kembali nanti.</div>
    <?php endif; ?>
  </div>
</section>

<section class="section section-alt">
  <div class="container text-center">
    <span class="eyebrow">Saatnya merencanakan hari Anda</span>
    <h2 style="font-size:clamp(30px,3.6vw,42px);color:var(--primary-dark);margin-bottom:12px">Momen istimewa dimulai dari sini</h2>
    <p class="text-muted">Lihat layanan kami dan temukan jadwal yang paling sesuai.</p>
    <a class="btn btn-primary btn-lg mt-3" href="<?= url('layanan') ?>">Mulai jelajahi</a>
  </div>
</section>
