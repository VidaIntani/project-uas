<?php
/* shared/pengumuman-daftar.php  -  daftar pengumuman (hanya baca) untuk perangkat dan warga */
$cari = trim($_GET['q'] ?? '');
if ($cari === '') {
    $data = $db->sql("SELECT * FROM pengumuman ORDER BY waktu DESC");
} else {
    $data = $db->sql("SELECT * FROM pengumuman WHERE judul LIKE ? OR isipengumuman LIKE ? ORDER BY waktu DESC",
        ['%' . $cari . '%', '%' . $cari . '%']);
}
$warna = ['Penting' => 'danger', 'Layanan' => 'primary', 'Kegiatan' => 'success', 'Info' => 'secondary'];

page_start("Pengumuman Desa", "Pengumuman");
?>
<form method="get" action="./" class="row g-2 mb-3">
  <input type="hidden" name="page" value="pengumuman">
  <div class="col"><input type="text" name="q" class="form-control" placeholder="Cari pengumuman..." value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
</form>

<?php foreach ($data as $d) { ?>
  <div class="card mb-3">
    <div class="card-body">
      <span class="badge text-bg-<?= $warna[$d['kategori']] ?? 'secondary' ?> mb-2"><?= e($d['kategori']) ?></span>
      <h5 class="card-title"><?= e($d['judul']) ?></h5>
      <p class="card-text"><?= e($d['isipengumuman']) ?></p>
      <small class="text-secondary"><?= e(tgl_id($d['waktu'])) ?></small>
    </div>
  </div>
<?php } ?>
<?php if (!$data) { ?><div class="alert alert-secondary">Belum ada pengumuman.</div><?php } ?>
<?php page_end(); ?>
