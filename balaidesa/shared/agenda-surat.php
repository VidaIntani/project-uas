<?php
/* shared/agenda-surat.php  -  BUKU AGENDA SURAT KELUAR desa.
   Terisi otomatis setiap kali perangkat desa menekan "Selesaikan" pada sebuah surat
   (lihat fungsi terbitkan_surat di config.php). Dipakai admin dan perangkat desa. */
$tahunIni = (int) date('Y');
$tahun = (int) ($_GET['tahun'] ?? $tahunIni);
$cari = trim($_GET['q'] ?? '');

$daftarTahun = array_map(function ($r) { return (int) $r['tahun']; },
    $db->sql("SELECT DISTINCT tahun FROM agenda_surat ORDER BY tahun DESC"));
if (!in_array($tahunIni, $daftarTahun, true)) {
    array_unshift($daftarTahun, $tahunIni);
}

$sql = "SELECT a.no_agenda, a.tanggal, s.id AS surat_id, s.nomor, s.jenis, s.keperluan, s.detail, s.tgl_kejadian,
               t.nama AS subjek_nama, t.nik AS subjek_nik
        FROM agenda_surat a
        JOIN surat s ON s.id = a.surat_id
        JOIN warga t ON t.id = s.subjek_id
        WHERE a.tahun = ?";
$par = [$tahun];
if ($cari !== '') {
    $sql .= " AND (t.nama LIKE ? OR t.nik LIKE ? OR s.nomor LIKE ?)";
    $par[] = '%' . $cari . '%';
    $par[] = '%' . $cari . '%';
    $par[] = '%' . $cari . '%';
}
$data = $db->sql($sql . " ORDER BY a.no_agenda DESC", $par);

page_start("Agenda Surat Desa", "Agenda Surat");
card_start("Buku agenda surat keluar tahun " . $tahun);
?>
<form method="get" action="./" class="row g-2 mb-3">
  <input type="hidden" name="page" value="agenda">
  <div class="col-auto">
    <select name="tahun" class="form-select" onchange="this.form.submit()">
      <?php foreach ($daftarTahun as $th) { ?>
        <option value="<?= $th ?>" <?= $th === $tahun ? 'selected' : '' ?>><?= $th ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="col"><input type="text" name="q" class="form-control" placeholder="Cari nama, NIK, atau nomor surat..." value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
  <tr><th>No. agenda</th><th>Tanggal</th><th>Nomor surat</th><th>Jenis surat</th><th>Untuk</th><th>Opsi</th></tr>
  <?php foreach ($data as $d) { ?>
    <tr>
      <td><?= str_pad((string) $d['no_agenda'], 3, '0', STR_PAD_LEFT) ?></td>
      <td class="text-nowrap"><?= e(tgl_id($d['tanggal'], false)) ?></td>
      <td class="text-nowrap"><?= e($d['nomor']) ?></td>
      <td><b><?= e(JENIS_SURAT[$d['jenis']]['nama']) ?></b><br><small class="text-secondary"><?= e($d['keperluan']) ?></small></td>
      <td><?= e($d['subjek_nama']) ?><br><small class="text-secondary">NIK <?= e($d['subjek_nik']) ?></small></td>
      <td><a href="../cetak.php?id=<?= (int) $d['surat_id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">Cetak</a></td>
    </tr>
  <?php } ?>
  <?php if (!$data) { ?><tr><td colspan="6" class="text-center text-secondary">Belum ada surat yang tercatat di agenda untuk filter ini.</td></tr><?php } ?>
  <tr><td colspan="6" class="text-center">Total tercatat: <span class="text-success"><?= count($data) ?></span> surat.</td></tr>
</table>
</div>
<?php card_end(); page_end(); ?>
