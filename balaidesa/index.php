<?php
/* index.php  -  halaman login (satu pintu untuk admin, perangkat desa, dan warga) */
require_once 'config.php';
mulai_sesi();

// sudah login? langsung arahkan ke folder sesuai perannya
if (!empty($_SESSION['login'])) {
  header("location: ./" . $_SESSION['role']);
  exit;
}

$db = new Database();
$pesan = "";
if (($_GET['msg'] ?? '') === 'timeout') {
  $pesan = "Sesi berakhir karena tidak ada aktivitas. Silakan masuk lagi.";
}

if (isset($_POST['clogin'])) {
  cek_csrf();
  $user = trim($_POST['tuser'] ?? '');
  $pass = $_POST['tpass'] ?? '';
  $data = $db->get("users", ['user' => $user]);

  if (!$data) {
    $pesan = "Username atau password salah.";
  } elseif ($data['kunci_sampai'] && strtotime($data['kunci_sampai']) > time()) {
    $sisa = strtotime($data['kunci_sampai']) - time();
    $pesan = "Akun dikunci sementara. Coba lagi dalam $sisa detik.";
  } elseif (password_verify($pass, $data['pass'])) {
    // berhasil: nol-kan hitungan salah, buat sesi baru
    $db->save("users", ['gagal' => 0, 'kunci_sampai' => null], ['id' => $data['id']]);
    session_regenerate_id(true);
    $_SESSION['login'] = true;
    $_SESSION['uid']   = (int) $data['id'];
    $_SESSION['user']  = $data['user'];
    $_SESSION['nama']  = $data['nama'];
    $_SESSION['role']  = $data['role'];
    $_SESSION[$data['role']] = true;      // gaya SIAKAD: $_SESSION['warga'] = true
    $_SESSION['aktif'] = time();
    header("location: ./" . $data['role']);
    exit;
  } else {
    // salah password: hitung, kunci kalau sudah 5x
    $gagal = (int) $data['gagal'] + 1;
    if ($gagal >= MAKS_SALAH) {
      $db->save("users", ['gagal' => 0, 'kunci_sampai' => date('Y-m-d H:i:s', time() + KUNCI_DETIK)], ['id' => $data['id']]);
      $pesan = "Salah password " . MAKS_SALAH . " kali. Akun dikunci " . KUNCI_DETIK . " detik.";
    } else {
      $db->save("users", ['gagal' => $gagal], ['id' => $data['id']]);
      $pesan = "Username atau password salah.";
    }
  }
}
?>
<!doctype html>
<html lang="id">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Balai Desa - Masuk</title>

    <!--begin::Theme Init (prevents flash of incorrect theme on load, #6043)-->
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;

        // Applications with their own theming opt out of AdminLTE's color mode
        // entirely, here as well as in the bundle.
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }

        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {
          // localStorage may be unavailable (private mode, sandboxed iframe).
        }
        // Mirror the precedence in color-mode.ts: the visitor's stored choice
        // wins, then a theme this page declared itself, then the OS preference.
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        // Flag values computed here, so the bundle does not mistake them for a
        // theme the page declared and stop following the OS preference.
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>
    <!--end::Theme Init-->

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
    <!--end::Accessibility Meta Tags-->

    <meta name="description" content="Sistem Pelayanan Surat Balai Desa" />

    <!--begin::Accessibility Features-->
    <!-- Skip links will be dynamically added by accessibility.js -->
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="preload" href="assets/css/adminlte.css" as="style" />
    <!--end::Accessibility Features-->

    <!--begin::Fonts-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      integrity="sha256-5UwXtC6TaPHCAbVQ59waEAqOssHyhn/twyuLRRWszzo="
      crossorigin="anonymous"
      media="print"
      onload="this.media = 'all'"
    />
    <!--end::Fonts-->

    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(OverlayScrollbars)-->

    <!--begin::Third Party Plugin(Bootstrap Icons)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(Bootstrap Icons)-->

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="assets/css/adminlte.css" />
    <!--end::Required Plugin(AdminLTE)-->
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="login-page bg-body-secondary">
    <main class="login-box">
      <h1 class="login-logo"><b>Balai Desa</b> <?= e(NAMA_DESA) ?></h1>
      <div class="card">
        <div class="card-body login-card-body">
          <p class="login-box-msg">Masukkan Username / NIK dan Password</p>

          <?php if ($pesan !== "") { ?>
            <div class="alert alert-danger py-2" role="alert"><?= e($pesan) ?></div>
          <?php } ?>

          <form action="" method="post">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="loginUser">Username atau NIK</label>
            <div class="input-group mb-3">
              <input id="loginUser" name="tuser" type="text" class="form-control" placeholder="Username / NIK" autocomplete="username" required />
              <div class="input-group-text"><span class="bi bi-person"></span></div>
            </div>
            <label class="visually-hidden" for="loginPassword">Password</label>
            <div class="input-group mb-3">
              <input id="loginPassword" name="tpass" type="password" class="form-control" placeholder="Password" autocomplete="current-password" required />
              <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
            </div>
            <div class="d-grid gap-2">
              <input type="submit" class="btn btn-primary" value="Masuk" name="clogin">
            </div>
          </form>

          <p class="mb-1 mt-3"><small class="text-secondary">Lupa password? Hubungi perangkat desa di balai desa.</small></p>
          <p class="mb-0"><a href="daftar.php" class="text-center">Warga baru? Aktivasi akun dengan NIK</a></p>
        </div>
      </div>
    </main>
    <!-- /.login-box -->

    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Third Party Plugin(OverlayScrollbars)--><!--begin::Required Plugin(popperjs for Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(popperjs for Bootstrap 5)--><!--begin::Required Plugin(Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(Bootstrap 5)--><!--begin::Required Plugin(AdminLTE)-->
    <script src="assets/js/adminlte.js"></script>
    <!--end::Required Plugin(AdminLTE)-->
    <!--begin::OverlayScrollbars Configure-->
    <script>
      const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
      const Default = {
        scrollbarTheme: 'os-theme-light',
        scrollbarAutoHide: 'leave',
        scrollbarClickScroll: true,
      };
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

        // Disable OverlayScrollbars on mobile devices to prevent touch interference
        const isMobile = window.innerWidth <= 992;

        if (
          sidebarWrapper &&
          globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
          !isMobile
        ) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
              theme: Default.scrollbarTheme,
              autoHide: Default.scrollbarAutoHide,
              clickScroll: Default.scrollbarClickScroll,
            },
          });
        }
      });
    </script>
    <!--end::OverlayScrollbars Configure-->

    <!--begin::Color Mode Toggle-->
    <!-- The light/dark/auto switcher ships in adminlte.js as the ColorMode
     module (since 4.1) — no page script needed. Only the no-flash snippet
     in <head> stays inline, because it must run before first paint. -->
    <!--end::Color Mode Toggle-->

    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
