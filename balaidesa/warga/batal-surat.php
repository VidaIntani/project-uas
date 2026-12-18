<?php
/* warga/batal-surat.php  -  warga membatalkan pengajuannya sendiri,
   hanya selama status masih 'Diajukan' (belum diambil perangkat desa). */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    // syarat dicek di SQL: milik warga ini DAN masih Diajukan
    $hapus = $db->jalankan("DELETE s FROM surat s JOIN warga p ON p.id = s.pemohon_id
                            WHERE s.id = ? AND p.user_id = ? AND s.status = 'Diajukan'", [$id, $_SESSION['uid']]);
    if ($hapus > 0) {
        flash("Pengajuan dibatalkan.");
    } else {
        flash("Pengajuan tidak bisa dibatalkan (sudah diproses atau bukan milikmu).", "danger");
    }
}
redirect('./?page=riwayat-surat');
