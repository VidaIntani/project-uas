<?php
/* route.php  -  penentu isi halaman (sama seperti SIAKAD).
   URL  ./?page=xxx  -> file yang di-require. Halaman di luar daftar -> dashboard. */
$p = $_GET['page'] ?? 'dashboard';

switch ($p) {
    case 'pengumuman':        require_once 'pengumuman.php'; break;
    case 'tambah-pengumuman':
    case 'edit-pengumuman':   require_once 'form-pengumuman.php'; break;
    case 'hapus-pengumuman':  require_once 'del-pengumuman.php'; break;

    case 'warga':             require_once 'warga.php'; break;
    case 'tambah-warga':
    case 'edit-warga':        require_once 'form-warga.php'; break;
    case 'hapus-warga':       require_once 'del-warga.php'; break;

    case 'perangkat':         require_once 'perangkat.php'; break;
    case 'tambah-perangkat':
    case 'edit-perangkat':    require_once 'form-perangkat.php'; break;
    case 'hapus-perangkat':   require_once 'del-perangkat.php'; break;

    case 'surat':             require_once '../shared/kelola-surat.php'; break;
    case 'agenda':            require_once '../shared/agenda-surat.php'; break;
    case 'akun':              require_once '../shared/akun.php'; break;

    default:                  require_once 'dashboard.php'; break;
}
