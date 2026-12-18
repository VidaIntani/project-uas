<?php
/* admin/dashboard.php  -  ringkasan angka + surat terbaru */
$n_warga    = $db->countWhere('warga', []);
$n_surat    = $db->countWhere('surat', []);
$n_diajukan = $db->countWhere('surat', ['status' => 'Diajukan']);
$n_selesai  = $db->countWhere('surat', ['status' => 'Selesai']);
$terbaru = $db->sql("SELECT s.*, t.nama FROM surat s
                     JOIN warga t ON t.id = s.subjek_id
                     ORDER BY s.dibuat DESC LIMIT 5");

page_start("Selamat Datang, " . $_SESSION['nama'], "Dashboard");
?>
<div class="row">
  <div class="col-lg-3 col-6">
    <div class="small-box text-bg-primary"><div class="inner"><h3><?= $n_warga ?></h3><p>Penduduk terdata</p></div></div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box text-bg-secondary"><div class="inner"><h3><?= $n_surat ?></h3><p>Total pengajuan surat</p></div></div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box text-bg-warning"><div class="inner"><h3><?= $n_diajukan ?></h3><p>Menunggu diproses</p></div></div>
  </div>
  <div class="col-lg-3 col-6">
    <div class="small-box text-bg-success"><div class="inner"><h3><?= $n_selesai ?></h3><p>Surat selesai</p></div></div>
  </div>
</div>

<?php card_start("Pengajuan surat terbaru"); ?>
<div class="table-responsive">
  <table class="table table-striped table-hover mb-0">
    <tr><th>Tanggal</th><th>Untuk</th><th>Jenis</th><th>Status</th></tr>
    <?php foreach ($terbaru as $s) { ?>
      <tr>
        <td><?= e(tgl_id($s['dibuat'])) ?></td>
        <td><?= e($s['nama']) ?></td>
        <td><?= e(JENIS_SURAT[$s['jenis']]['nama']) ?></td>
        <td><?= badge_status($s['status']) ?></td>
      </tr>
    <?php } ?>
    <?php if (!$terbaru) { ?><tr><td colspan="4" class="text-center text-secondary">Belum ada pengajuan.</td></tr><?php } ?>
  </table>
</div>
<a href="./?page=surat" class="btn btn-primary btn-sm mt-3">Kelola semua surat</a>
<?php card_end(); ?>
<?php page_end(); ?>
