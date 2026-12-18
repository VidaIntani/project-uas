<?php
/* warga/dashboard.php  -  ringkasan surat milik warga yang login */
$warga = warga_saya($db);
$rekap = ['Diajukan' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Ditolak' => 0];
foreach ($db->sql("SELECT s.status, COUNT(*) AS n FROM surat s JOIN warga p ON p.id = s.pemohon_id
                   WHERE p.user_id = ? GROUP BY s.status", [$_SESSION['uid']]) as $r) {
    $rekap[$r['status']] = (int) $r['n'];
}
$info = $db->sql("SELECT * FROM pengumuman ORDER BY waktu DESC LIMIT 3");
$keluarga = $warga ? $db->sql("SELECT nik, nama, jk, tgl_lahir FROM warga WHERE no_kk = ? ORDER BY tgl_lahir", [$warga['no_kk']]) : [];

page_start("Halo, " . $_SESSION['nama'], "Dashboard");
?>
<div class="row">
  <div class="col-md-3 col-6"><div class="small-box text-bg-warning"><div class="inner"><h3><?= $rekap['Diajukan'] ?></h3><p>Diajukan</p></div></div></div>
  <div class="col-md-3 col-6"><div class="small-box text-bg-info"><div class="inner"><h3><?= $rekap['Diproses'] ?></h3><p>Diproses</p></div></div></div>
  <div class="col-md-3 col-6"><div class="small-box text-bg-success"><div class="inner"><h3><?= $rekap['Selesai'] ?></h3><p>Selesai</p></div></div></div>
  <div class="col-md-3 col-6"><div class="small-box text-bg-danger"><div class="inner"><h3><?= $rekap['Ditolak'] ?></h3><p>Ditolak</p></div></div></div>
</div>

<div class="row">
  <div class="col-lg-5">
    <?php card_start("Data diri"); ?>
      <?php if ($warga) { ?>
        <table class="table table-borderless mb-3">
          <tr><th style="width:110px">NIK</th><td><?= e($warga['nik']) ?></td></tr>
          <tr><th>Alamat</th><td><?= e($warga['alamat']) ?>, RT <?= e($warga['rt']) ?>/RW <?= e($warga['rw']) ?></td></tr>
          <tr><th>Pekerjaan</th><td><?= e($warga['pekerjaan'] ?: '-') ?></td></tr>
          <tr><th>No. KK</th><td><?= e($warga['no_kk']) ?></td></tr>
        </table>
        <p class="mb-1"><b>Anggota KK</b> <small class="text-secondary">(bisa diurus suratnya dengan memasukkan NIK)</small></p>
        <ul class="mb-3">
          <?php foreach ($keluarga as $a) { ?>
            <li><?= e($a['nama']) ?> <small class="text-secondary">&middot; <?= e($a['nik']) ?> &middot; <?= e(umur($a['tgl_lahir'])) ?> th</small></li>
          <?php } ?>
        </ul>
      <?php } ?>
      <a href="./?page=ajukan-surat" class="btn btn-primary">Ajukan surat baru</a>
      <a href="./?page=riwayat-surat" class="btn btn-outline-secondary">Lihat riwayat</a>
    <?php card_end(); ?>
  </div>
  <div class="col-lg-7">
    <?php card_start("Pengumuman terbaru"); ?>
      <?php foreach ($info as $d) { ?>
        <div class="mb-3">
          <b><?= e($d['judul']) ?></b> <span class="badge text-bg-secondary"><?= e($d['kategori']) ?></span><br>
          <span><?= e($d['isipengumuman']) ?></span><br>
          <small class="text-secondary"><?= e(tgl_id($d['waktu'])) ?></small>
        </div>
      <?php } ?>
      <?php if (!$info) { ?><span class="text-secondary">Belum ada pengumuman.</span><?php } ?>
      <a href="./?page=pengumuman">Semua pengumuman &raquo;</a>
    <?php card_end(); ?>
  </div>
</div>
<?php page_end(); ?>
