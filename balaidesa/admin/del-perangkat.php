<?php
/* admin/del-perangkat.php  -  hapus akun perangkat desa (surat yang pernah diprosesnya
   tetap ada; kolom petugas_id otomatis jadi NULL oleh ON DELETE SET NULL) */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($db->countWhere("users", ['id' => $id, 'role' => 'perangkat']) > 0) {
        $db->del("users", ['id' => $id]);
        flash("Akun perangkat dihapus.");
    }
}
redirect('./?page=perangkat');
