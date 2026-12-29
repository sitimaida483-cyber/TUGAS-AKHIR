<section class="section">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow">Rencanakan hari istimewa</span>
      <h1 style="font-size:clamp(34px,4vw,48px);color:var(--primary-dark)">Jadwal Tersedia</h1>
      <p>Temukan waktu dan makeup artist yang sesuai untuk acara Anda.</p>
    </div>
    <form class="card form-row" method="get" action="<?= url('jadwal') ?>" style="align-items:end;margin-bottom:24px">
      <div class="form-group mb-0">
        <label for="tanggal">Tanggal</label>
        <input class="form-control" id="tanggal" name="tanggal" type="date" value="<?= e($tanggal) ?>">
      </div>
      <div class="form-group mb-0">
        <label for="kapster">Makeup artist</label>
        <select class="form-control" id="kapster" name="id_kapster">
          <option value="0">Semua makeup artist</option>
          <?php foreach ($kapster as $artist): ?>
            <option value="<?= (int)$artist['id_kapster'] ?>" <?= (int)$idKapster === (int)$artist['id_kapster'] ? 'selected' : '' ?>><?= e($artist['nama']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex gap-2">
        <button class="btn btn-primary" type="submit">Cari jadwal</button>
        <a class="btn btn-outline" href="<?= url('jadwal') ?>">Reset</a>
      </div>
    </form>
    <?php if ($jadwal): ?>
      <div class="grid-3">
        <?php foreach ($jadwal as $slot): ?>
          <?php $artist = $kapsterMap[$slot['id_kapster']] ?? null; ?>
          <article class="card">
            <div class="flex-between">
              <span class="badge <?= e(status_badge_class($slot['status'])) ?>"><?= e($slot['status']) ?></span>
              <span class="text-muted"><?= e(tgl_indo($slot['tanggal'], true)) ?></span>
            </div>
            <h2 class="mt-2"><?= e(jam_fmt($slot['jam_mulai'])) ?></h2>
            <p class="text-muted">Sampai <?= e(substr($slot['jam_selesai'], 0, 5)) ?> WITA</p>
            <div class="flex-between" style="border-top:1px solid var(--border);padding-top:12px">
              <strong><?= e($artist['nama'] ?? 'Makeup artist') ?></strong>
              <?php if (($slot['status'] ?? '') === 'tersedia'): ?>
                <a class="btn btn-sm btn-soft" href="<?= url('auth/register') ?>">Pilih jadwal</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card empty-state">Tidak ada jadwal yang cocok. Coba tanggal lain.</div>
    <?php endif; ?>
  </div>
</section>
