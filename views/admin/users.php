<section class="panel">
  <div class="panel-head"><h3>Tambah Akun Pengguna</h3></div><div class="panel-body">
  <form method="post" action="<?= url('admin/users') ?>" class="form-row-3">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="save">
    <div class="form-group"><label>Nama</label><input class="form-control" name="nama" required maxlength="100"></div>
    <div class="form-group"><label>Email</label><input class="form-control" name="email" type="email" required maxlength="100"></div>
    <div class="form-group"><label>Telepon</label><input class="form-control" name="no_telepon" type="tel" required maxlength="15"></div>
    <div class="form-group"><label>Peran</label><select class="form-control" name="role"><option value="pelanggan">Pelanggan</option><option value="kapster">Kapster</option><option value="admin">Admin</option><option value="owner">Owner</option></select></div>
    <div class="form-group"><label>Status</label><select class="form-control" name="status"><option>aktif</option><option>nonaktif</option></select></div>
    <div class="form-group"><label>Password awal</label><input class="form-control" name="password" type="password" minlength="6" autocomplete="new-password" required></div>
    <div class="form-group" style="grid-column:1/-1"><label>Alamat</label><textarea class="form-control" name="alamat"></textarea></div>
    <button class="btn btn-primary" type="submit">Simpan akun</button>
  </form></div>
</section>
<section class="panel"><div class="panel-head"><h3>Daftar Akun</h3><input class="form-control" data-table-filter="usersTable" placeholder="Cari akun" style="max-width:260px"></div>
<div class="table-responsive"><table id="usersTable" class="data-table"><thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><?= e($row['nama']) ?></td><td><?= e($row['email']) ?></td><td><?= e($row['no_telepon']) ?></td><td><?= e(ucfirst($row['role'])) ?></td><td><span class="badge <?= e(status_badge_class($row['status'])) ?>"><?= e($row['status']) ?></span></td><td>
<details class="table-icon-details"><summary class="btn btn-outline btn-sm btn-icon" aria-label="Ubah" title="Ubah"><?= action_icon('edit') ?></summary><form method="post" action="<?= url('admin/users') ?>" class="card mt-2">
<input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="save"><input type="hidden" name="id_user" value="<?= (int)$row['id_user'] ?>">
<label>Nama<input class="form-control" name="nama" value="<?= e($row['nama']) ?>" required></label><label>Email<input class="form-control" name="email" type="email" value="<?= e($row['email']) ?>" required></label>
<label>Telepon<input class="form-control" name="no_telepon" value="<?= e($row['no_telepon']) ?>" required></label><label>Peran<select class="form-control" name="role"><?php foreach (['pelanggan','kapster','admin','owner'] as $roleOption): ?><option value="<?= e($roleOption) ?>" <?= $row['role']===$roleOption?'selected':'' ?>><?= e(ucfirst($roleOption)) ?></option><?php endforeach; ?></select></label>
<label>Status<select class="form-control" name="status"><option value="aktif" <?= $row['status']==='aktif'?'selected':'' ?>>Aktif</option><option value="nonaktif" <?= $row['status']==='nonaktif'?'selected':'' ?>>Nonaktif</option></select></label><label>Password baru (opsional)<input class="form-control" name="password" type="password" minlength="6"></label><label>Alamat<textarea class="form-control" name="alamat"><?= e($row['alamat'] ?? '') ?></textarea></label><button class="btn btn-primary mt-2">Simpan perubahan</button></form></details>
<form class="table-icon-form" method="post" action="<?= url('admin/users') ?>" data-confirm="Hapus akun ini?" style="display:inline"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id_user" value="<?= (int)$row['id_user'] ?>"><button class="btn btn-danger-soft btn-sm btn-icon" type="submit" aria-label="Hapus" title="Hapus"><?= action_icon('delete') ?></button></form>
</td></tr><?php endforeach; ?>
</tbody></table></div></section>
