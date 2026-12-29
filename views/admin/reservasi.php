<?php $kapsterById=[]; foreach ($kapsterList as $kapsterRow) $kapsterById[$kapsterRow['id_kapster']]=$kapsterRow; ?>
<section class="panel"><div class="panel-head"><h3>Tambah Reservasi Manual</h3></div><div class="panel-body"><form method="post" action="<?= url('admin/reservasi') ?>" class="form-row-3">
<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="create">
<div class="form-group"><label>Pelanggan</label><select class="form-control" name="id_pelanggan" required><?php foreach ($pelangganList as $p): ?><option value="<?= (int)$p['id_pelanggan'] ?>"><?= e($p['nama']) ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>Layanan</label><select class="form-control" name="id_layanan" required><?php foreach ($layananList as $l): ?><option value="<?= (int)$l['id_layanan'] ?>"><?= e($l['nama_layanan']) ?></option><?php endforeach; ?></select></div>
<div class="form-group" style="grid-column:1/-1"><label>Slot tersedia</label><select class="form-control" name="id_jadwal" required><?php foreach ($scheduleList as $j): ?><option value="<?= (int)$j['id_jadwal'] ?>"><?= e(tgl_indo($j['tanggal'],true)) ?> · <?= e(substr($j['jam_mulai'],0,5)) ?>–<?= e(substr($j['jam_selesai'],0,5)) ?> · <?= e($kapsterById[$j['id_kapster']]['nama'] ?? 'Kapster') ?></option><?php endforeach; ?></select></div>
<div class="form-group" style="grid-column:1/-1"><label>Catatan</label><input class="form-control" name="catatan" maxlength="2000"></div><button class="btn btn-primary" type="submit" <?= !$scheduleList || !$pelangganList || !$layananList ? 'disabled' : '' ?>>Buat reservasi</button></form></div></section>
<section class="panel"><div class="panel-head"><h3>Daftar Reservasi</h3><input class="form-control" data-table-filter="reservationsTable" placeholder="Cari reservasi" style="max-width:260px"></div><div class="table-responsive"><table id="reservationsTable" class="data-table"><thead><tr><th>No.</th><th>Pelanggan</th><th>Layanan / Kapster</th><th>Jadwal</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= (int)$r['id_reservasi'] ?></td>
  <td><?= e($r['pelanggan']['nama'] ?? '-') ?></td>
  <td><?= e($r['layanan']['nama_layanan'] ?? '-') ?><br><small><?= e($r['kapster']['nama'] ?? '-') ?></small></td>
  <td><?= e(tgl_indo($r['tanggal_acara'])) ?><br><?= e(substr($r['jam_acara'],0,5)) ?></td>
  <td><form method="post" action="<?= url('admin/reservasi') ?>" class="flex">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="status"><input type="hidden" name="id_reservasi" value="<?= (int)$r['id_reservasi'] ?>">
    <select class="form-control" name="status_reservasi"><?php foreach (['menunggu','terkonfirmasi','diproses','selesai','dibatalkan'] as $st): ?><option value="<?= e($st) ?>" <?= $r['status_reservasi']===$st?'selected':'' ?>><?= e(ucfirst($st)) ?></option><?php endforeach; ?></select>
    <button class="btn btn-outline btn-sm">Simpan</button>
  </form></td>
  <td><?= e($r['transaksi']['status_pembayaran'] ?? '-') ?></td>
  <td>
    <?php if (in_array($r['status_reservasi'], ['menunggu','terkonfirmasi'], true) && $scheduleList): ?>
    <details class="table-icon-details"><summary class="btn btn-outline btn-sm btn-icon" aria-label="Ubah jadwal" title="Ubah jadwal"><?= action_icon('edit') ?></summary>
      <form method="post" action="<?= url('admin/reservasi') ?>" class="card mt-2">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="reschedule"><input type="hidden" name="id_reservasi" value="<?= (int)$r['id_reservasi'] ?>">
        <label>Slot baru<select class="form-control" name="id_jadwal" required><?php foreach ($scheduleList as $slot): ?><option value="<?= (int)$slot['id_jadwal'] ?>"><?= e(tgl_indo($slot['tanggal'])) ?> · <?= e(substr($slot['jam_mulai'],0,5)) ?> · <?= e($kapsterById[$slot['id_kapster']]['nama'] ?? 'Kapster') ?></option><?php endforeach; ?></select></label>
        <button class="btn btn-primary mt-2">Simpan jadwal</button>
      </form>
    </details>
    <?php endif; ?>
    <form class="table-icon-form" method="post" action="<?= url('admin/reservasi') ?>" data-confirm="Hapus reservasi <?= (int)$r['id_reservasi'] ?>?">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id_reservasi" value="<?= (int)$r['id_reservasi'] ?>">
      <button class="btn btn-danger-soft btn-sm btn-icon" type="submit" aria-label="Hapus" title="Hapus"><?= action_icon('delete') ?></button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="7" class="empty-state">Belum ada reservasi.</td></tr><?php endif; ?></tbody></table></div></section>
