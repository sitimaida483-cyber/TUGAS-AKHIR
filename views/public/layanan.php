<?php
$serviceImages = [
    'Rias Pengantin' => 'assets/img/service-attire.jpg',
    'Adat'           => 'assets/img/service-attire.jpg',
    'Prewedding'     => 'assets/img/service-makeup.jpg',
    'Keluarga'       => 'assets/img/service-makeup.jpg',
    'Event'          => 'assets/img/service-makeup.jpg',
];
?>
<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Ratna Wedding · Tanah Laut</span>
      <h1 style="font-size:clamp(34px,4vw,48px);color:var(--primary-dark)">Layanan &amp; Paket Rias</h1>
      <p>Pilihan rias untuk hari pernikahan, sesi foto, dan momen istimewa lainnya.</p>
    </div>
    <div class="pill-tabs service-category-tabs">
      <a class="pill-tab <?= $kategori === '' ? 'active' : '' ?>" href="<?= url('layanan') ?>">Semua</a>
      <?php foreach ($categories as $category): ?>
        <a class="pill-tab <?= $kategori === $category ? 'active' : '' ?>" href="<?= url('layanan', ['kategori' => $category]) ?>"><?= e($category) ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($layanan): ?>
      <div class="grid-3">
        <?php foreach ($layanan as $item): ?>
          <?php $image = $serviceImages[$item['kategori'] ?? ''] ?? 'assets/img/service-makeup.jpg'; ?>
          <article class="service-card">
            <a class="service-card-media" href="<?= url('layanan', ['id' => (int)$item['id_layanan']]) ?>">
              <img src="<?= asset($image) ?>" alt="<?= e($item['nama_layanan']) ?>" loading="lazy">
              <span class="service-card-tag"><?= e($item['kategori'] ?? 'Layanan') ?></span>
            </a>
            <div class="service-card-body">
              <h2><?= e($item['nama_layanan']) ?></h2>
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
    <?php else: ?>
      <div class="card empty-state">Belum ada layanan untuk kategori ini.</div>
    <?php endif; ?>
  </div>
</section>
