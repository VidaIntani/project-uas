<?php
/* cetak.php  -  tampilan surat siap cetak (Ctrl+P / tombol Cetak, bisa juga "Simpan sebagai PDF").
   Hak akses: perangkat/admin boleh mencetak semua surat yang SELESAI;
   warga hanya boleh mencetak surat yang DIA ajukan sendiri dan sudah SELESAI.
   Tanda tangan berupa barcode (QR) yang mengarah ke verifikasi.php. */
require_once 'config.php';
mulai_sesi();
if (empty($_SESSION['login'])) {
    header("location: ./");
    exit;
}
if (time() - ($_SESSION['aktif'] ?? 0) > SESI_DETIK) {
    session_destroy();
    header("location: ./?msg=timeout");
    exit;
}
$_SESSION['aktif'] = time();

$db = new Database();
$id = (int) ($_GET['id'] ?? 0);

/* t = warga yang diurus suratnya (data diri di surat), pm = pemohon, pt = petugas, a = agenda */
$r = $db->sql("SELECT s.*, t.nama, t.nik, t.no_kk, t.jk, t.tempat_lahir, t.tgl_lahir, t.agama,
                      t.status_kawin, t.pekerjaan, t.alamat, t.rt, t.rw,
                      pm.user_id AS pemohon_user, pt.nama AS petugas, a.no_agenda, a.tahun
               FROM surat s
               JOIN warga t ON t.id = s.subjek_id
               JOIN warga pm ON pm.id = s.pemohon_id
               LEFT JOIN users pt ON pt.id = s.petugas_id
               LEFT JOIN agenda_surat a ON a.surat_id = s.id
               WHERE s.id = ?", [$id]);
if (!$r) {
    http_response_code(404);
    die("Surat tidak ditemukan.");
}
$s = $r[0];

if ($_SESSION['role'] === 'warga' && (int) $s['pemohon_user'] !== (int) $_SESSION['uid']) {
    http_response_code(403);
    die("Kamu tidak berhak mencetak surat ini.");
}
if ($s['status'] !== 'Selesai') {
    die("Surat belum selesai diproses, belum bisa dicetak.");
}

$jenis = JENIS_SURAT[$s['jenis']];
$tgl = tgl_panjang($s['selesai_pada']);
$tujuan = tujuan_surat($jenis['tujuan']);

/* isian surat dalam bentuk siap cetak (sudah di-escape) */
$ket = e($s['keperluan']);
$det = e($s['detail']);
$tglk = $s['tgl_kejadian'] ? e(tgl_panjang($s['tgl_kejadian'])) : '';
$desa = e(NAMA_DESA);
$status = e($s['status_kawin']);

/* alamat yang dibuka saat QR dipindai */
$urlVerif = $s['kode_verifikasi'] ? url_dasar() . '/verifikasi.php?k=' . $s['kode_verifikasi'] : '';

/* logo desa (opsional): taruh file  assets/img/logo-desa.png  (atau .jpg/.jpeg/.webp)
   Kalau tidak ada file-nya, kop tampil tanpa logo. */
$logo = "";
foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
    if (is_file(__DIR__ . "/assets/img/logo-desa.$ext")) {
        $logo = "assets/img/logo-desa.$ext";
        break;
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= e($jenis['nama']) ?> - <?= e($s['nomor']) ?></title>
<style>
  body { font-family: "Times New Roman", serif; font-size: 12pt; color: #000; margin: 0; background: #eee; }
  .kertas { width: 210mm; min-height: 297mm; margin: 10px auto; padding: 16mm 22mm; background: #fff; box-sizing: border-box; }
  .kop { position: relative; text-align: center; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 16px; line-height: 1.3; min-height: 80px; }
  .kop .logo { position: absolute; left: 0; top: 0; height: 80px; width: auto; max-width: 80px; object-fit: contain; }
  .kop .teks { padding: 0 90px; }
  .kop h2, .kop h3 { margin: 0; text-transform: uppercase; }
  .kop h2 { font-size: 14pt; } .kop h3 { font-size: 16pt; }
  .kop small { font-size: 9.5pt; }
  .judul { text-align: center; margin-bottom: 14px; }
  .judul b { text-decoration: underline; text-transform: uppercase; font-size: 13pt; }
  table.data td { padding: 2px 6px; vertical-align: top; }
  p { text-align: justify; line-height: 1.55; margin: 8px 0; }
  .ttd { width: 250px; margin-left: auto; text-align: center; margin-top: 22px; page-break-inside: avoid; }
  .ttd .qr { width: 92px; height: 92px; margin: 6px auto; }
  .ttd .ket { font-size: 8.5pt; color: #333; line-height: 1.25; margin-top: 4px; }
  .noprint { text-align: center; margin: 10px; }
  @media print { body { background: #fff; } .kertas { margin: 0; box-shadow: none; } .noprint { display: none; } }
  @page { size: A4; margin: 0; }
</style>
</head>
<body>
<div class="noprint">
  <button onclick="window.print()">Cetak / Simpan PDF</button>
  <button onclick="window.close()">Tutup</button>
</div>

<div class="kertas">
  <div class="kop">
    <?php if ($logo !== "") { ?>
      <img src="<?= e($logo) ?>" alt="Logo Desa <?= e(NAMA_DESA) ?>" class="logo">
    <?php } ?>
    <div class="teks">
      <h2>Pemerintah Kabupaten <?= e(KABUPATEN) ?></h2>
      <h2>Kecamatan <?= e(KECAMATAN) ?></h2>
      <h3>Desa <?= e(NAMA_DESA) ?></h3>
      <small>Kantor Desa <?= e(NAMA_DESA) ?>, Kec. <?= e(KECAMATAN) ?>, Kab. <?= e(KABUPATEN) ?>, <?= e(PROVINSI) ?><br>
      Telp. <?= e(TELEPON_DESA) ?> &middot; Email: <?= e(EMAIL_DESA) ?></small>
    </div>
  </div>

  <div class="judul">
    <b><?= e($jenis['nama']) ?></b><br>
    Nomor: <?= e($s['nomor']) ?>
  </div>

  <?php if ($tujuan !== "") { ?>
    <p style="margin-bottom:0">Kepada Yth.<br><?= e($tujuan) ?><br>di Tempat</p>
  <?php } ?>

  <p>Yang bertanda tangan di bawah ini, Kepala Desa <?= $desa ?>, Kecamatan <?= e(KECAMATAN) ?>, Kabupaten <?= e(KABUPATEN) ?>, menerangkan bahwa:</p>

  <table class="data">
    <tr><td>Nama</td><td>:</td><td><?= e($s['nama']) ?></td></tr>
    <tr><td>NIK</td><td>:</td><td><?= e($s['nik']) ?></td></tr>
    <tr><td>Tempat/Tgl. Lahir</td><td>:</td><td><?= e(ttl($s)) ?></td></tr>
    <tr><td>Jenis Kelamin</td><td>:</td><td><?= e(jk_teks($s['jk'])) ?></td></tr>
    <tr><td>Agama</td><td>:</td><td><?= e($s['agama']) ?></td></tr>
    <tr><td>Status Perkawinan</td><td>:</td><td><?= $status ?></td></tr>
    <tr><td>Pekerjaan</td><td>:</td><td><?= e($s['pekerjaan'] ?: '-') ?></td></tr>
    <tr><td>Alamat</td><td>:</td><td><?= e($s['alamat']) ?>, RT <?= e($s['rt']) ?>/RW <?= e($s['rw']) ?>, Desa <?= $desa ?></td></tr>
  </table>

  <?php if ($s['jenis'] === 'lain_domisili') { ?>
    <p>Orang tersebut di atas benar-benar berdomisili dan tercatat sebagai warga Desa <?= $desa ?> pada alamat tersebut.
    Surat keterangan ini dibuat untuk keperluan: <b><?= $ket ?></b>.</p>
  <?php } elseif ($s['jenis'] === 'capil_ktp') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> dan bermaksud mengurus perekaman Kartu Tanda Penduduk
    Elektronik (KTP-el) dengan keterangan: <b><?= $ket ?></b>. Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'capil_kk') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> yang tercatat dalam Kartu Keluarga Nomor
    <b><?= e($s['no_kk']) ?></b> dan bermaksud mengurus perubahan Kartu Keluarga dengan keterangan: <b><?= $ket ?></b>.
    Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'capil_mutasi') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> yang tercatat dalam Kartu Keluarga Nomor
    <b><?= e($s['no_kk']) ?></b> dan bermaksud mengurus mutasi (perpindahan) penduduk dengan keterangan: <b><?= $ket ?></b>.
    Daerah tujuan/asal pindah: <b><?= $det ?></b>, tanggal pindah: <b><?= $tglk ?></b>. Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'capil_akta_mati') { ?>
    <p>Orang tersebut di atas telah meninggal dunia pada tanggal <b><?= $tglk ?></b> dengan keterangan: <b><?= $ket ?></b>.
    Peristiwa tersebut dilaporkan oleh <b><?= $det ?></b> selaku pelapor/ahli waris. Surat pengantar ini dibuat untuk
    pengurusan akta kematian. Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'capil_akta_lahir') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> yang tercatat dalam Kartu Keluarga Nomor
    <b><?= e($s['no_kk']) ?></b>. Surat pengantar ini dibuat untuk pengurusan akta kelahiran dengan keterangan:
    <b><?= $ket ?></b>. Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'kua_nikah') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?>, berstatus <b><?= $status ?></b>,
    dan bermaksud melangsungkan pernikahan dengan calon pasangan bernama <b><?= $det ?></b>
    yang direncanakan pada tanggal <b><?= $tglk ?></b>. Surat pengantar nikah ini dibuat sebagai kelengkapan
    pendaftaran di Kantor Urusan Agama.</p>
  <?php } elseif ($s['jenis'] === 'kua_andon') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?>, berstatus <b><?= $status ?></b>,
    dan bermaksud melangsungkan pernikahan di luar wilayah kantor urusan agama tempat tinggalnya (andon nikah)
    dengan calon pasangan bernama <b><?= $det ?></b>, direncanakan pada tanggal <b><?= $tglk ?></b>,
    bertempat di <b><?= $ket ?></b>. Surat pengantar ini dibuat sebagai kelengkapan pendaftaran pernikahan.</p>
  <?php } elseif ($s['jenis'] === 'kua_cerai') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> yang berstatus <b><?= $status ?></b> dengan pasangan
    bernama <b><?= $det ?></b>, dan bermaksud mengurus perceraian dengan keterangan: <b><?= $ket ?></b>.
    Surat pengantar ini hanya sebagai kelengkapan administrasi dan tidak mendahului keputusan pihak yang berwenang.</p>
  <?php } elseif ($s['jenis'] === 'kua_rujuk') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?>, berstatus <b><?= $status ?></b>, dan bermaksud
    melakukan rujuk dengan mantan pasangan bernama <b><?= $det ?></b> yang direncanakan pada tanggal <b><?= $tglk ?></b>,
    dengan keterangan: <b><?= $ket ?></b>. Surat pengantar ini dibuat sebagai kelengkapan pendaftaran di Kantor Urusan Agama.</p>
  <?php } elseif ($s['jenis'] === 'dinsos_sktm') { ?>
    <p>Berdasarkan pengamatan dan data yang ada pada kami, orang tersebut di atas tergolong keluarga yang kurang mampu secara ekonomi.
    Surat keterangan ini dibuat untuk keperluan: <b><?= $ket ?></b>.</p>
  <?php } elseif ($s['jenis'] === 'dinsos_dtsen') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> yang tercatat dalam Kartu Keluarga Nomor
    <b><?= e($s['no_kk']) ?></b> dan bermaksud mengajukan pendaftaran/pemutakhiran data pada Data Tunggal Sosial dan Ekonomi
    Nasional (DTSEN) dengan keterangan: <b><?= $ket ?></b>. Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'dinsos_pbi') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> dan bermaksud mengajukan kepesertaan Penerima Bantuan Iuran
    Jaminan Kesehatan Nasional (PBI JKN) BPJS Kesehatan dengan keterangan: <b><?= $ket ?></b>.<?php if ($det !== '') { ?>
    Nomor BPJS: <b><?= $det ?></b>.<?php } ?> Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'dinsos_listrik') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> dan bermaksud mengajukan pemasangan/penyesuaian meteran
    listrik bersubsidi dengan keterangan: <b><?= $ket ?></b>.<?php if ($det !== '') { ?>
    ID pelanggan/No. meter: <b><?= $det ?></b>.<?php } ?> Mohon dapat dilayani sebagaimana mestinya.</p>
  <?php } elseif ($s['jenis'] === 'bank_usaha') { ?>
    <p>Orang tersebut di atas benar memiliki usaha berupa <b><?= $ket ?></b> yang berlokasi di wilayah Desa <?= $desa ?>.
    Surat keterangan ini dibuat untuk dipergunakan sebagai kelengkapan administrasi pada lembaga perbankan.</p>
  <?php } elseif ($s['jenis'] === 'bank_tanah') { ?>
    <p>Berdasarkan keterangan yang bersangkutan dan pengetahuan kami, orang tersebut di atas menguasai sebidang tanah yang terletak di
    <b><?= $det ?></b>, Desa <?= $desa ?>, dengan keterangan: <b><?= $ket ?></b>. Taksiran harga tanah tersebut disampaikan
    berdasarkan harga pasar setempat dan dibuat sebagai keterangan pendukung bagi pihak bank/lembaga keuangan.</p>
  <?php } elseif ($s['jenis'] === 'polisi_skck') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> dan bermaksud mengurus Surat Keterangan Catatan Kepolisian (SKCK)
    untuk keperluan: <b><?= $ket ?></b>. Sepanjang pengetahuan kami, yang bersangkutan berkelakuan baik di lingkungan desa dan
    tidak pernah tersangkut perkara pidana.</p>
  <?php } elseif ($s['jenis'] === 'polisi_keramaian') { ?>
    <p>Orang tersebut di atas adalah benar penduduk Desa <?= $desa ?> dan bermaksud menyelenggarakan kegiatan
    <b><?= $det ?></b> pada tanggal <b><?= $tglk ?></b>, dengan keterangan tempat dan perkiraan jumlah tamu: <b><?= $ket ?></b>.
    Mohon kiranya diberikan izin keramaian sesuai ketentuan yang berlaku.</p>
  <?php } elseif ($s['jenis'] === 'polisi_kehilangan') { ?>
    <p>Orang tersebut di atas telah kehilangan <b><?= $det ?></b> pada tanggal <b><?= $tglk ?></b> dengan kronologi singkat:
    <b><?= $ket ?></b>. Surat pengantar ini dibuat sebagai kelengkapan laporan kehilangan kepada pihak kepolisian.</p>
  <?php } ?>

  <p>Demikian surat ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.</p>

  <div class="ttd">
    <?= $desa ?>, <?= e($tgl) ?><br>
    Kepala Desa <?= $desa ?>
    <?php if ($urlVerif !== "") { ?>
      <div class="qr" id="qr"></div>
    <?php } else { ?>
      <div style="height:70px"></div>
    <?php } ?>
    <b><u><?= e(KEPALA_DESA) ?></u></b>
    <?php if ($urlVerif !== "") { ?>
      <div class="ket">Ditandatangani secara elektronik.<br>Pindai kode QR untuk memeriksa keaslian surat.<br>Kode: <?= e($s['kode_verifikasi']) ?></div>
    <?php } ?>
  </div>

  <p style="font-size:9pt;color:#555;margin-top:22px;">Diproses oleh: <?= e($s['petugas'] ?: '-') ?><?php if ($s['no_agenda']) { ?> &middot; No. agenda: <?= str_pad((string) $s['no_agenda'], 3, '0', STR_PAD_LEFT) ?>/<?= (int) $s['tahun'] ?><?php } ?>.</p>
</div>

<?php if ($urlVerif !== "") { ?>
<!-- pustaka QR (lisensi MIT, Kazuhiko Arase) disimpan lokal sehingga tetap jalan tanpa internet -->
<script src="assets/js/qrcode.js"></script>
<script>
(function () {
  var kotak = document.getElementById('qr');
  try {
    var q = window.qrcode(0, 'M');
    q.addData(<?= json_encode($urlVerif, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    q.make();
    kotak.innerHTML = q.createSvgTag();
  } catch (err) {
    kotak.textContent = '(QR gagal dibuat)';
  }
})();
</script>
<?php } ?>
</body>
</html>
