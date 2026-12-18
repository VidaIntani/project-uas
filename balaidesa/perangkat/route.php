<?php
/* perangkat/route.php  -  perangkat desa memakai halaman bersama di folder shared/ */
$p = $_GET['page'] ?? 'dashboard';

switch ($p) {
    case 'surat':       require_once '../shared/kelola-surat.php'; break;
    case 'pengumuman':  require_once '../shared/pengumuman-daftar.php'; break;
    case 'agenda':      require_once '../shared/agenda-surat.php'; break;
    case 'akun':        require_once '../shared/akun.php'; break;
    default:            require_once 'dashboard.php'; break;
}
