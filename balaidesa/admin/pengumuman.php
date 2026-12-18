<?php
/* admin/pengumuman.php  -  daftar + pencarian pengumuman (READ) */
$cari = trim($_GET['q'] ?? '');
if ($cari === '') {
    $data = $db->sql("SELECT * FROM pengumuman ORDER BY waktu DESC");
} else {
    $data = $db->sql("SELECT * FROM pengumuman WHERE judul LIKE ? ORDER BY waktu DESC", ['%' . $cari . '%']);
}

page_start("Pengaturan Pengumuman", "Pengumuman");
card_start("Daftar Pengumuman");
?>
<form method="get" action="./" class="row g-2 mb-3">
  <input type="hidden" name="page" value="pengumuman">
  <div class="col-auto"><a href="./?page=tambah-pengumuman" class="btn btn-success">Tambah</a></div>
  <div class="col"><input type="text" name="q" class="form-control" placeholder="Cari judul..." value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover">
  <tr><th>No</th><th>Judul</th><th>Kategori</th><th>Waktu</th><th>Opsi</th></tr>
  <?php $n = 0; foreach ($data as $d) { $n++; ?>
    <tr>
      <td><?= $n ?></td>
      <td><?= e($d['judul']) ?></td>
      <td><span class="badge text-bg-secondary"><?= e($d['kategori']) ?></span></td>
      <td><?= e(tgl_id($d['waktu'])) ?></td>
      <td class="text-nowrap">
        <a href="./?page=edit-pengumuman&id=<?= (int) $d['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
        <form method="post" action="./?page=hapus-pengumuman" class="d-inline" onsubmit="return confirm('Apakah data akan dihapus?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
        </form>
      </td>
    </tr>
  <?php } ?>
  <tr><td colspan="5" class="text-center">
    <?php if ($n == 0) { ?>
      Tidak ditemukan data<?= $cari !== '' ? ' berdasarkan kata kunci <span class="text-danger">' . e($cari) . '</span>' : '' ?>.
    <?php } else { ?>
      Ditampilkan <span class="text-success"><?= $n ?></span> data.
    <?php } ?>
  </td></tr>
</table>
</div>
<?php card_end(); page_end(); ?>
