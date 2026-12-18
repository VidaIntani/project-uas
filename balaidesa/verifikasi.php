<?php
/* verifikasi.php  -  halaman PUBLIK (tanpa login) tujuan kode QR di surat.
   Siapa pun yang memindai QR bisa memeriksa apakah surat itu benar diterbitkan desa.
   Data pribadi sengaja dibatasi: nama disamarkan dan NIK tidak ditampilkan. */
require_once 'config.php';
$db = new Database();

$k = strtolower(preg_replace('/[^0-9a-fA-F]/', '', $_GET['k'] ?? ''));
$surat = false;
if (strlen($k) === 16) {
    $r = $db->sql("SELECT s.nomor, s.jenis, s.selesai_pada, t.nama, a.no_agenda, a.tahun
                   FROM surat s
                   JOIN warga t ON t.id = s.subjek_id
                   LEFT JOIN agenda_surat a ON a.surat_id = s.id
                   WHERE s.kode_verifikasi = ? AND s.status = 'Selesai'", [$k]);
    $surat = $r ? $r[0] : false;
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Verifikasi Surat - Desa <?= e(NAMA_DESA) ?></title>
<style>
  body { font-family: system-ui, "Segoe UI", Arial, sans-serif; background: #f1f4f8; margin: 0; padding: 24px 12px; color: #1b2733; }
  .kartu { max-width: 460px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 12px rgba(0,0,0,.08); }
  h1 { font-size: 18px; margin: 0 0 4px; } .desa { color: #5b6b7a; font-size: 14px; margin-bottom: 18px; }
  .status { padding: 14px; border-radius: 8px; font-weight: 600; margin-bottom: 16px; }
  .sah { background: #e6f6ec; color: #146c2e; } .tidak { background: #fdeaea; color: #a12622; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  td { padding: 6px 0; vertical-align: top; } td:first-child { color: #5b6b7a; width: 42%; }
  .kecil { color: #7a8794; font-size: 12px; margin-top: 16px; }
</style>
</head>
<body>
<div class="kartu">
  <h1>Verifikasi Keaslian Surat</h1>
  <div class="desa">Pemerintah Desa <?= e(NAMA_DESA) ?>, Kec. <?= e(KECAMATAN) ?>, Kab. <?= e(KABUPATEN) ?></div>

  <?php if ($surat) { ?>
    <div class="status sah">&#10004; Surat ini SAH dan tercatat di agenda desa.</div>
    <table>
      <tr><td>Nomor surat</td><td><b><?= e($surat['nomor']) ?></b></td></tr>
      <tr><td>Jenis surat</td><td><?= e(JENIS_SURAT[$surat['jenis']]['nama']) ?></td></tr>
      <tr><td>Atas nama</td><td><?= e(samarkan_nama($surat['nama'])) ?></td></tr>
      <tr><td>Tanggal terbit</td><td><?= e(tgl_panjang($surat['selesai_pada'])) ?></td></tr>
      <?php if ($surat['no_agenda']) { ?>
        <tr><td>No. agenda</td><td><?= str_pad((string) $surat['no_agenda'], 3, '0', STR_PAD_LEFT) ?>/<?= (int) $surat['tahun'] ?></td></tr>
      <?php } ?>
      <tr><td>Penandatangan</td><td>Kepala Desa <?= e(NAMA_DESA) ?> (<?= e(KEPALA_DESA) ?>)</td></tr>
    </table>
    <div class="kecil">Cocokkan nomor surat dan nama di atas dengan surat yang kamu pegang.</div>
  <?php } else { ?>
    <div class="status tidak">&#10008; Surat TIDAK ditemukan atau belum diterbitkan.</div>
    <p>Kode verifikasi tidak cocok dengan data desa. Surat ini bisa saja palsu atau kodenya salah dipindai.
       Hubungi kantor desa: <?= e(TELEPON_DESA) ?> (<?= e(JAM_LAYANAN) ?>).</p>
  <?php } ?>
</div>
</body>
</html>
