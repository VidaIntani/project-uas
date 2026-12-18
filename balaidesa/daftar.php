<?php
/* daftar.php  -  aktivasi akun warga.
   Warga TIDAK mengisi biodata sendiri: datanya sudah ada di tabel warga (data penduduk desa).
   Verifikasi memakai NIK + tanggal lahir yang cocok dengan data desa, lalu membuat akun. */
require_once 'config.php';
mulai_sesi();
if (!empty($_SESSION['login'])) {
  header("location: ./" . $_SESSION['role']);
  exit;
}
$db = new Database();
$err = "";
$ok = false;
$nik = "";
$tgl = "";

if (isset($_POST['cdaftar'])) {
  cek_csrf();
  $nik = preg_replace('/\D/', '', $_POST['nik'] ?? '');
  $tgl = trim($_POST['tgl'] ?? '');
  $pw  = $_POST['tpass'] ?? '';
  $pw2 = $_POST['tpass2'] ?? '';

  // batasi tebakan: maksimal 5 percobaan verifikasi gagal, lalu tunggu 60 detik
  if (($_SESSION['daftar_gagal'] ?? 0) >= 5 && time() < ($_SESSION['daftar_tunggu'] ?? 0)) {
    $err = "Terlalu banyak percobaan. Coba lagi dalam " . ($_SESSION['daftar_tunggu'] - time()) . " detik.";
  } elseif (!preg_match('/^\d{16}$/', $nik)) {
    $err = "NIK harus 16 digit angka.";
  } elseif (!pw_kuat($pw)) {
    $err = "Password minimal 8 karakter dan berisi huruf serta angka.";
  } elseif ($pw !== $pw2) {
    $err = "Konfirmasi password tidak sama.";
  } else {
    $w = $db->get("warga", ['nik' => $nik]);
    if (!$w || $w['tgl_lahir'] !== $tgl) {
      // pesan sengaja sama untuk "NIK tidak ada" dan "tanggal lahir salah"
      $_SESSION['daftar_gagal'] = ($_SESSION['daftar_gagal'] ?? 0) + 1;
      $_SESSION['daftar_tunggu'] = time() + 60;
      $err = "NIK atau tanggal lahir tidak cocok dengan data kependudukan desa. Jika belum terdata, datang ke balai desa.";
    } elseif ($w['user_id']) {
      $err = "NIK ini sudah memiliki akun. Silakan masuk.";
    } else {
      try {
        $db->mulai();                       // buat akun + tautkan ke data warga, harus sekaligus
        $ok1 = $db->insert("users", [
          'user' => $w['nik'], 'pass' => password_hash($pw, PASSWORD_DEFAULT),
          'role' => 'warga', 'nama' => $w['nama']
        ]);
        $uid = $db->lastId();
        $ok2 = $ok1 && $db->save("warga", ['user_id' => $uid], ['id' => $w['id']]);
        if (!$ok2) {
          throw new Exception("gagal");     // -> masuk catch, transaksi dibatalkan
        }
        $db->komit();
        unset($_SESSION['daftar_gagal'], $_SESSION['daftar_tunggu']);
        $ok = true;
      } catch (Exception $e) {
        $db->batal();
        $err = "Pembuatan akun gagal. Silakan coba lagi.";
      }
    }
  }
}
?>
<!doctype html>
<html lang="id">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Balai Desa - Daftar Warga</title>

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
      <h1 class="login-logo"><b>Aktivasi Akun</b></h1>
      <div class="card">
        <div class="card-body login-card-body">
          <?php if ($ok) { ?>
            <div class="alert alert-success">Akun aktif. Silakan masuk memakai NIK dan password yang kamu buat.</div>
            <a href="./" class="btn btn-primary w-100">Ke halaman masuk</a>
          <?php } else { ?>
            <p class="login-box-msg">Masukkan NIK dan tanggal lahir sesuai data kependudukan desa</p>
            <?php if ($err !== "") { ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php } ?>
            <form action="" method="post">
              <?= csrf_field() ?>
              <div class="mb-2"><label class="form-label mb-0" for="nik">NIK (16 digit)</label>
                <input id="nik" name="nik" class="form-control" inputmode="numeric" maxlength="16" value="<?= e($nik) ?>" required></div>
              <div class="mb-2"><label class="form-label mb-0" for="tgl">Tanggal lahir</label>
                <input id="tgl" name="tgl" type="date" class="form-control" value="<?= e($tgl) ?>" required></div>
              <div class="mb-2"><label class="form-label mb-0" for="tpass">Buat password</label>
                <input id="tpass" name="tpass" type="password" class="form-control" autocomplete="new-password" required>
                <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div></div>
              <div class="mb-3"><label class="form-label mb-0" for="tpass2">Ulangi password</label>
                <input id="tpass2" name="tpass2" type="password" class="form-control" autocomplete="new-password" required></div>
              <div class="d-grid"><input type="submit" name="cdaftar" value="Aktifkan akun" class="btn btn-primary"></div>
            </form>
            <p class="mb-0 mt-3"><a href="./">Sudah punya akun? Masuk</a></p>
          <?php } ?>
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
