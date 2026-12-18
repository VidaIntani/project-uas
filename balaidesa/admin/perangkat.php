<?php
/* admin/perangkat.php  -  daftar akun perangkat desa (users dengan role 'perangkat') */
$data = $db->getWhere("users", ['role' => 'perangkat']);

page_start("Data Perangkat Desa", "Data Perangkat");
card_start("Daftar Perangkat Desa");
?>
<p><a href="./?page=tambah-perangkat" class="btn btn-success">Tambah</a></p>
<div class="table-responsive">
<table class="table table-striped table-hover">
  <tr><th>No</th><th>Username</th><th>Nama / Jabatan</th><th>Opsi</th></tr>
  <?php $n = 0; foreach ($data as $d) { $n++; ?>
    <tr>
      <td><?= $n ?></td>
      <td><?= e($d['user']) ?></td>
      <td><?= e($d['nama']) ?></td>
      <td class="text-nowrap">
        <a href="./?page=edit-perangkat&id=<?= (int) $d['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
        <form method="post" action="./?page=hapus-perangkat" class="d-inline" onsubmit="return confirm('Apakah data akan dihapus?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
        </form>
      </td>
    </tr>
  <?php } ?>
  <?php if ($n == 0) { ?><tr><td colspan="4" class="text-center">Belum ada perangkat desa.</td></tr><?php } ?>
</table>
</div>
<?php card_end(); page_end(); ?>
