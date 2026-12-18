<?php
/* shared/kelola-surat.php  -  inti alur pelayanan surat.
   Dipakai bersama oleh admin dan perangkat desa (lewat route.php masing-masing).

   Alur status:   Diajukan --proses--> Diproses --selesai--> Selesai (nomor surat dibuat)
                  Diajukan / Diproses --tolak (wajib beri alasan)--> Ditolak            */
$status_valid = ['Diajukan', 'Diproses', 'Selesai', 'Ditolak'];
$filter = $_GET['status'] ?? 'Diajukan';
if ($filter !== 'semua' && !in_array($filter, $status_valid, true)) {
    $filter = 'Diajukan';
}
$cari = trim($_GET['q'] ?? '');

/* ---------------- aksi tombol (POST) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    cek_csrf();
    $sid     = (int) ($_POST['id'] ?? 0);
    $aksi    = $_POST['aksi'];
    $catatan = trim($_POST['catatan'] ?? '');
    $s = $db->get('surat', ['id' => $sid]);

    if (!$s) {
        flash('Surat tidak ditemukan.', 'danger');
    } elseif ($aksi === 'proses' && $s['status'] === 'Diajukan') {
        $db->save('surat', ['status' => 'Diproses', 'petugas_id' => $_SESSION['uid']], ['id' => $sid]);
        flash('Surat mulai diproses.');
    } elseif ($aksi === 'selesai' && $s['status'] === 'Diproses') {
        $nomor = terbitkan_surat($db, $s, $_SESSION['uid']);   // nomor surat + agenda + kode barcode
        if ($nomor) {
            flash("Surat selesai dan tercatat di agenda desa. Nomor surat: $nomor");
        } else {
            flash("Gagal menerbitkan surat. Silakan coba lagi.", "danger");
        }
    } elseif ($aksi === 'tolak' && in_array($s['status'], ['Diajukan', 'Diproses'], true)) {
        if ($catatan === '' || mb_strlen($catatan) > 255) {
            flash('Alasan penolakan wajib diisi (maksimal 255 karakter).', 'danger');
        } else {
            $db->save('surat', [
                'status' => 'Ditolak', 'catatan' => $catatan,
                'selesai_pada' => date('Y-m-d H:i:s'), 'petugas_id' => $_SESSION['uid']
            ], ['id' => $sid]);
            flash('Surat ditolak dan alasan dikirim ke warga.');
        }
    } else {
        flash('Aksi tidak sesuai dengan status surat saat ini.', 'danger');
    }
    redirect('./?page=surat&status=' . urlencode($filter));
}

/* ---------------- ambil data ---------------- */
$hitung = ['semua' => 0];
foreach ($status_valid as $st) { $hitung[$st] = 0; }
foreach ($db->sql("SELECT status, COUNT(*) AS n FROM surat GROUP BY status") as $r) {
    $hitung[$r['status']] = (int) $r['n'];
    $hitung['semua'] += (int) $r['n'];
}

$sql = "SELECT s.*, p.nama AS pemohon_nama, t.nama AS subjek_nama, t.nik AS subjek_nik, t.rt, t.rw
        FROM surat s
        JOIN warga p ON p.id = s.pemohon_id
        JOIN warga t ON t.id = s.subjek_id";
$kondisi = [];
$par = [];
if ($filter !== 'semua') {
    $kondisi[] = "s.status = ?";
    $par[] = $filter;
}
if ($cari !== '') {
    $kondisi[] = "(t.nama LIKE ? OR t.nik LIKE ? OR p.nama LIKE ? OR p.nik LIKE ?)";
    for ($i = 0; $i < 4; $i++) {
        $par[] = '%' . $cari . '%';
    }
}
if ($kondisi) {
    $sql .= " WHERE " . implode(" AND ", $kondisi);
}
$data = $db->sql($sql . " ORDER BY s.dibuat DESC", $par);

page_start("Layanan Surat", "Layanan Surat");
card_start("Pengajuan Surat Warga");
?>
<ul class="nav nav-pills mb-3">
  <?php foreach (array_merge(['semua'], $status_valid) as $st) { ?>
    <li class="nav-item">
      <a class="nav-link <?= $filter === $st ? 'active' : '' ?>" href="./?page=surat&status=<?= urlencode($st) ?>">
        <?= $st === 'semua' ? 'Semua' : e($st) ?> <span class="badge text-bg-light"><?= $hitung[$st] ?></span>
      </a>
    </li>
  <?php } ?>
</ul>

<form method="get" action="./" class="row g-2 mb-3">
  <input type="hidden" name="page" value="surat">
  <input type="hidden" name="status" value="<?= e($filter) ?>">
  <div class="col"><input type="text" name="q" class="form-control" placeholder="Cari nama atau NIK..." value="<?= e($cari) ?>"></div>
  <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Cari</button></div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
  <tr><th>Tanggal</th><th>Surat untuk</th><th>Jenis &amp; keperluan</th><th>Status</th><th style="min-width:260px">Tindakan</th></tr>
  <?php foreach ($data as $s) { ?>
    <tr>
      <td class="text-nowrap"><?= e(tgl_id($s['dibuat'])) ?></td>
      <td>
        <?= e($s['subjek_nama']) ?><br>
        <small class="text-secondary">NIK <?= e($s['subjek_nik']) ?> &middot; RT <?= e($s['rt']) ?>/<?= e($s['rw']) ?></small>
        <?php if ($s['pemohon_id'] != $s['subjek_id']) { ?><br><small class="text-secondary">Diajukan oleh <?= e($s['pemohon_nama']) ?></small><?php } ?>
      </td>
      <td>
        <span class="badge text-bg-light border"><?= e(JENIS_SURAT[$s['jenis']]['kategori']) ?></span>
        <b><?= e(JENIS_SURAT[$s['jenis']]['nama']) ?></b><br><small><?= e($s['keperluan']) ?></small>
        <?php if (tambahan_teks($s) !== '') { ?>
          <br><small><?= e(tambahan_teks($s)) ?></small>
        <?php } ?>
      </td>
      <td>
        <?= badge_status($s['status']) ?>
        <?php if ($s['nomor']) { ?><br><small class="text-secondary"><?= e($s['nomor']) ?></small><?php } ?>
        <?php if ($s['catatan']) { ?><br><small class="text-danger"><?= e($s['catatan']) ?></small><?php } ?>
      </td>
      <td>
        <?php if ($s['status'] === 'Diajukan' || $s['status'] === 'Diproses') { ?>
          <form method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <input type="text" name="catatan" class="form-control form-control-sm mb-1" maxlength="255" placeholder="Alasan (wajib jika ditolak)">
            <?php if ($s['status'] === 'Diajukan') { ?>
              <button type="submit" name="aksi" value="proses" class="btn btn-primary btn-sm">Proses</button>
            <?php } else { ?>
              <button type="submit" name="aksi" value="selesai" class="btn btn-success btn-sm">Selesaikan</button>
            <?php } ?>
            <button type="submit" name="aksi" value="tolak" class="btn btn-outline-danger btn-sm">Tolak</button>
          </form>
        <?php } elseif ($s['status'] === 'Selesai') { ?>
          <a href="../cetak.php?id=<?= (int) $s['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">Cetak surat</a>
        <?php } else { ?>
          <span class="text-secondary">-</span>
        <?php } ?>
      </td>
    </tr>
  <?php } ?>
  <?php if (!$data) { ?><tr><td colspan="5" class="text-center text-secondary">Tidak ada pengajuan untuk filter ini.</td></tr><?php } ?>
</table>
</div>
<?php card_end(); page_end(); ?>
