<?php
/* perangkat/dashboard.php  -  antrean kerja perangkat desa */
$n_diajukan = $db->countWhere('surat', ['status' => 'Diajukan']);
$n_diproses = $db->countWhere('surat', ['status' => 'Diproses']);
$hari_ini = $db->sql("SELECT COUNT(*) AS n FROM surat WHERE status = 'Selesai' AND DATE(selesai_pada) = CURDATE()");
$n_hari_ini = (int) $hari_ini[0]['n'];

$antre = $db->sql("SELECT s.*, t.nama FROM surat s
                   JOIN warga t ON t.id = s.subjek_id
                   WHERE s.status IN ('Diajukan','Diproses')
                   ORDER BY s.dibuat ASC LIMIT 6");

page_start("Selamat Datang, " . $_SESSION['nama'], "Dashboard");
?>
<div class="row">
  <div class="col-md-4 col-12">
    <div class="small-box text-bg-warning"><div class="inner"><h3><?= $n_diajukan ?></h3><p>Menunggu diproses</p></div></div>
  </div>
  <div class="col-md-4 col-6">
    <div class="small-box text-bg-info"><div class="inner"><h3><?= $n_diproses ?></h3><p>Sedang diproses</p></div></div>
  </div>
  <div class="col-md-4 col-6">
    <div class="small-box text-bg-success"><div class="inner"><h3><?= $n_hari_ini ?></h3><p>Selesai hari ini</p></div></div>
  </div>
</div>

<?php card_start("Antrean pengajuan (yang paling lama di atas)"); ?>
<div class="table-responsive">
  <table class="table table-striped mb-0">
    <tr><th>Tanggal</th><th>Untuk</th><th>Jenis</th><th>Status</th></tr>
    <?php foreach ($antre as $s) { ?>
      <tr>
        <td><?= e(tgl_id($s['dibuat'])) ?></td>
        <td><?= e($s['nama']) ?></td>
        <td><?= e(JENIS_SURAT[$s['jenis']]['nama']) ?></td>
        <td><?= badge_status($s['status']) ?></td>
      </tr>
    <?php } ?>
    <?php if (!$antre) { ?><tr><td colspan="4" class="text-center text-secondary">Tidak ada antrean. Kerja bagus!</td></tr><?php } ?>
  </table>
</div>
<a href="./?page=surat" class="btn btn-primary btn-sm mt-3">Buka layanan surat</a>
<?php card_end(); ?>
<?php page_end(); ?>
