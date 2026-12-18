<?php
/* admin/del-pengumuman.php  -  hapus (DELETE). Hanya lewat POST + token CSRF,
   jadi tidak bisa terpicu hanya dengan membuka/klik sebuah link. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id > 0) {
        $db->del("pengumuman", ['id' => $id]);
        flash("Pengumuman dihapus.");
    }
}
redirect('./?page=pengumuman');
