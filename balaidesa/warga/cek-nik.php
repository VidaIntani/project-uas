<?php
/* warga/cek-nik.php  -  endpoint kecil (JSON) untuk verifikasi NIK secara langsung saat warga mengetik.
   Dipanggil JavaScript dari ajukan-surat.php. Aturan privasi: hanya NIK yang satu
   Kartu Keluarga dengan warga yang login yang dikenali; NIK orang lain dijawab "tidak ditemukan". */
require_once '../config.php';
wajib_login('warga');
header('Content-Type: application/json; charset=utf-8');

$db = new Database();
$nik = preg_replace('/\D/', '', $_GET['nik'] ?? '');
$saya = warga_saya($db);

if (!$saya || !preg_match('/^\d{16}$/', $nik)) {
    echo json_encode(['ok' => false, 'pesan' => 'NIK harus 16 digit angka.']);
    exit;
}
$r = $db->sql("SELECT nama, jk, tgl_lahir, status_kawin FROM warga WHERE nik = ? AND no_kk = ?", [$nik, $saya['no_kk']]);
if (!$r) {
    echo json_encode(['ok' => false, 'pesan' => 'NIK tidak ditemukan dalam Kartu Keluarga kamu.']);
    exit;
}
$w = $r[0];
echo json_encode([
    'ok' => true,
    'pesan' => 'Terverifikasi: ' . $w['nama'] . ' (' . jk_teks($w['jk']) . ', ' . umur($w['tgl_lahir']) . ' tahun, ' . $w['status_kawin'] . ')'
], JSON_UNESCAPED_UNICODE);
