<?php
/* panduan.php  -  contoh memakai class Database (seperti panduan.php di SIAKAD).
   Hanya bisa dibuka admin. Halaman ini TIDAK mengubah data; contoh tulis ada di komentar. */
require_once 'config.php';
mulai_sesi();
if (empty($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("location: ./");
    exit;
}
$db = new Database();

$contoh = <<<'KODE'
// 1) mengambil koneksi + membuat objek database
require_once 'config.php';
$db = new Database();

// 2) menampilkan semua data dari sebuah tabel
$data = $db->show("pengumuman");

// 3) mengambil banyak baris dengan syarat  (boleh lebih dari satu syarat -> digabung AND)
$perangkat = $db->getWhere("users", ['role' => 'perangkat']);

// 4) mengambil SATU baris (false kalau tidak ada)
$u = $db->get("users", ['user' => 'admin']);

// 5) menghitung jumlah baris
$n = $db->countWhere("surat", ['status' => 'Diajukan']);

// 6) menambah data (mengembalikan 1 kalau berhasil, 0 kalau gagal)
$db->insert("pengumuman", [
    'judul' => 'Tes', 'isipengumuman' => 'Isi tes', 'kategori' => 'Info', 'waktu' => date('Y-m-d H:i:s')
]);

// 7) mengubah data:  save(tabel, [kolom yang diubah], [syarat])
$db->save("pengumuman", ['judul' => 'Judul baru'], ['id' => 1]);

// 8) menghapus data (syarat wajib ada)
$db->del("pengumuman", ['id' => 1]);

// 9) SQL bebas - nilai dari pengguna WAJIB lewat tanda ?  (aman dari SQL Injection)
$cari = $db->sql("SELECT * FROM pengumuman WHERE judul LIKE ?", ['%desa%']);
KODE;
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Panduan Database</title>
<style>body{font-family:system-ui,sans-serif;max-width:820px;margin:30px auto;padding:0 16px}pre{background:#f4f4f4;padding:14px;overflow:auto;border-radius:6px}</style>
</head>
<body>
<h2>Panduan memakai class Database</h2>
<p><a href="./admin/">&laquo; Kembali ke dashboard admin</a></p>
<pre><?= e($contoh) ?></pre>

<h3>Demo baca-saja: daftar pengguna di tabel users</h3>
<ul>
<?php foreach ($db->show("users") as $d) { ?>
  <li><?= e($d['user']) ?> &mdash; <?= e($d['role']) ?></li>
<?php } ?>
</ul>
</body>
</html>
