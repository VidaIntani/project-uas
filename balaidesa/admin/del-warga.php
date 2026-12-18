<?php
/* admin/del-warga.php  -  hapus data penduduk.
   Surat milik/tentang penduduk ini ikut terhapus (ON DELETE CASCADE di SQL).
   Akun login-nya (kalau ada) dihapus manual di sini. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $w = $db->get("warga", ['id' => $id]);
    if ($w) {
        try {
            $db->mulai();
            $db->del("warga", ['id' => $w['id']]);
            if ($w['user_id']) {
                $db->del("users", ['id' => $w['user_id']]);
            }
            $db->komit();
            flash("Data penduduk dihapus.");
        } catch (Exception $e) {
            $db->batal();
            flash("Gagal menghapus data.", "danger");
        }
    }
}
redirect('./?page=warga');
