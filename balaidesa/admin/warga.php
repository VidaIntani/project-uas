<?php
/* admin/warga.php  -  DATA PENDUDUK desa (tabel warga), dicari lewat nama / NIK / No. KK */
$cari = trim($_GET['q'] ?? '');
if ($cari === '') {
    $data = $db->sql("SELECT * FROM warga ORDER BY no_kk, tgl_lahir");
} else {
    $like = '%' . $cari . '%';
    $data = $db->sql("SELECT * FROM warga WHERE nama LIKE ? OR nik LIKE ? OR no_kk LIKE ? ORDER BY no_kk, tgl_lahir", [$like, $like, $like]);
}

page_start("Data Penduduk", "Data Penduduk");
card_start("Daftar Penduduk Desa");
?>
<form method="get" action="./" class="row g-2 mb-3">
  <input type="hidden" name="page" value="warga">
  <div class="col-auto"><a href="./?page=tambah-warga" class="btn btn-success">Tambah</a></div>
  <div class="col"><input type="text" name="q" class="form-control" placeholder="Cari nama, NIK, atau No. KK..." value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
  <tr><th>No</th><th>NIK</th><th>Nama</th><th>L/P</th><th>Tgl lahir</th><th>No. KK</th><th>RT/RW</th><th>Akun</th><th>Opsi</th></tr>
  <?php $n = 0; foreach ($data as $d) { $n++; ?>
    <tr>
      <td><?= $n ?></td>
      <td><?= e($d['nik']) ?></td>
      <td><?= e($d['nama']) ?></td>
      <td><?= e($d['jk']) ?></td>
      <td class="text-nowrap"><?= e(tgl_id($d['tgl_lahir'], false)) ?></td>
      <td><?= e($d['no_kk']) ?></td>
      <td><?= e($d['rt']) ?>/<?= e($d['rw']) ?></td>
      <td><?= $d['user_id'] ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Belum</span>' ?></td>
      <td class="text-nowrap">
        <a href="./?page=edit-warga&id=<?= (int) $d['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
        <form method="post" action="./?page=hapus-warga" class="d-inline" onsubmit="return confirm('Hapus penduduk ini beserta akun dan seluruh pengajuan suratnya?')">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
        </form>
      </td>
    </tr>
  <?php } ?>
  <tr><td colspan="9" class="text-center">
    <?= $n == 0 ? 'Tidak ada data penduduk.' : 'Ditampilkan <span class="text-success">' . $n . '</span> data.' ?>
  </td></tr>
</table>
</div>
<?php card_end(); page_end(); ?>
