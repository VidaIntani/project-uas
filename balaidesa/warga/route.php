<?php
/* warga/route.php */
$p = $_GET['page'] ?? 'dashboard';

switch ($p) {
    case 'ajukan-surat':   require_once 'ajukan-surat.php'; break;
    case 'riwayat-surat':  require_once 'riwayat-surat.php'; break;
    case 'batal-surat':    require_once 'batal-surat.php'; break;
    case 'pengumuman':     require_once '../shared/pengumuman-daftar.php'; break;
    case 'akun':           require_once '../shared/akun.php'; break;
    default:               require_once 'dashboard.php'; break;
}