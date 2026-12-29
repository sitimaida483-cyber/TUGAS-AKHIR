<div class="grid-4">
  <article class="kpi-card"><div><div class="kpi-label">Reservasi</div><div class="kpi-value"><?= (int)$counts['reservasi'] ?></div><div class="kpi-sub">Hari ini: <?= count($todayRes) ?></div></div></article>
  <article class="kpi-card"><div><div class="kpi-label">Pelanggan</div><div class="kpi-value"><?= (int)$counts['pelanggan'] ?></div><div class="kpi-sub"><?= (int)$counts['kapster'] ?> kapster aktif</div></div></article>
  <article class="kpi-card"><div><div class="kpi-label">Menunggu DP</div><div class="kpi-value"><?= (int)$counts['pending_dp'] ?></div><div class="kpi-sub"><?= (int)$counts['synced'] ?> event tersinkron</div></div></article>
  <article class="kpi-card"><div><div class="kpi-label">Pendapatan tercatat</div><div class="kpi-value"><?= e(rupiah($counts['revenue'])) ?></div><div class="kpi-sub"><?= (int)$counts['notifikasi'] ?> notifikasi</div></div></article>
</div>
<section class="panel mt-3">
  <div class="panel-head"><h3>Reservasi Terbaru</h3><a class="btn btn-outline btn-sm" href="<?= url('admin/reservasi') ?>">Kelola reservasi</a></div>
  <div class="table-responsive"><table class="data-table"><thead><tr><th>Pelanggan</th><th>Layanan</th><th>Kapster</th><th>Jadwal</th><th>Status</th><th>Pembayaran</th></tr></thead><tbody>
  <?php foreach ($recentRes as $r): ?><tr>
    <td><?= e($r['pelanggan']['nama'] ?? '-') ?></td><td><?= e($r['layanan']['nama_layanan'] ?? '-') ?></td>
    <td><?= e($r['kapster']['nama'] ?? '-') ?></td><td><?= e(tgl_indo($r['tanggal_acara'])) ?> · <?= e(substr($r['jam_acara'], 0, 5)) ?></td>
    <td><span class="badge <?= e(status_badge_class($r['status_reservasi'])) ?>"><?= e($r['status_reservasi']) ?></span></td>
    <td><?= e($r['transaksi']['status_pembayaran'] ?? '-') ?></td>
  </tr><?php endforeach; ?>
  <?php if (!$recentRes): ?><tr><td colspan="6" class="empty-state">Belum ada reservasi.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="panel">
  <div class="panel-head"><h3>Akses Cepat</h3></div>
  <div class="panel-body flex" style="flex-wrap:wrap">
    <a class="btn btn-primary" href="<?= url('admin/transaksi') ?>">Verifikasi DP</a>
    <a class="btn btn-outline" href="<?= url('admin/google_calendar') ?>">Sinkron Kalender</a>
    <a class="btn btn-outline" href="<?= url('admin/notifikasi') ?>">Riwayat WhatsApp</a>
    <a class="btn btn-outline" href="<?= url('admin/laporan') ?>">Lihat Laporan</a>
  </div>
</section>
