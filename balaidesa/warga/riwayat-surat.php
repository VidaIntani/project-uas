<?php
/* warga/riwayat-surat.php  -  daftar pengajuan yang diajukan akun ini (READ) */
$data = $db->sql("SELECT s.*, t.nama AS subjek_nama, t.nik AS subjek_nik
                  FROM surat s
                  JOIN warga p ON p.id = s.pemohon_id
                  JOIN warga t ON t.id = s.subjek_id
                  WHERE p.user_id = ? ORDER BY s.dibuat DESC", [$_SESSION['uid']]);

page_start("Riwayat Surat", "Riwayat Surat");
card_start("Pengajuan surat saya");
?>
<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
  <tr><th>Tanggal</th><th>Untuk</th><th>Jenis &amp; keperluan</th><th>Status</th><th>Opsi</th></tr>
  <?php foreach ($data as $s) { ?>
    <tr>
      <td class="text-nowrap"><?= e(tgl_id($s['dibuat'])) ?></td>
      <td><?= e($s['subjek_nama']) ?><br><small class="text-secondary">NIK <?= e($s['subjek_nik']) ?></small></td>
      <td>
        <span class="badge text-bg-light border"><?= e(JENIS_SURAT[$s['jenis']]['kategori']) ?></span>
        <b><?= e(JENIS_SURAT[$s['jenis']]['nama']) ?></b><br><small><?= e($s['keperluan']) ?></small>
        <?php if (tambahan_teks($s) !== '') { ?>
          <br><small class="text-secondary"><?= e(tambahan_teks($s)) ?></small>
        <?php } ?>
      </td>
      <td>
        <?= badge_status($s['status']) ?>
        <?php if ($s['nomor']) { ?><br><small class="text-secondary">No. <?= e($s['nomor']) ?></small><?php } ?>
        <?php if ($s['status'] === 'Ditolak' && $s['catatan']) { ?><br><small class="text-danger">Alasan: <?= e($s['catatan']) ?></small><?php } ?>
      </td>
      <td class="text-nowrap">
        <?php if ($s['status'] === 'Selesai') { ?>
          <a href="../cetak.php?id=<?= (int) $s['id'] ?>" target="_blank" class="btn btn-primary btn-sm">Cetak surat</a>
        <?php } elseif ($s['status'] === 'Diajukan') { ?>
          <form method="post" action="./?page=batal-surat" class="d-inline" onsubmit="return confirm('Batalkan pengajuan ini?')">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
          </form>
        <?php } else { ?>
          <span class="text-secondary">-</span>
        <?php } ?>
      </td>
    </tr>
  <?php } ?>
  <?php if (!$data) { ?>
    <tr><td colspan="5" class="text-center text-secondary">Belum ada pengajuan. <a href="./?page=ajukan-surat">Ajukan surat pertamamu</a>.</td></tr>
  <?php } ?>
</table>
</div>
<?php card_end(); page_end(); ?>
