<?php
/* shared/akun.php  -  profil + ganti password (semua peran).
   Warga juga bisa memperbarui alamat, RT/RW, HP, dan pekerjaan. */
$u = $db->get('users', ['id' => $_SESSION['uid']]);
$w = ($_SESSION['role'] === 'warga') ? warga_saya($db) : false;
$errPw = "";
$errProfil = "";

/* ---- ganti password ---- */
if (isset($_POST['cganti'])) {
    cek_csrf();
    $lama = $_POST['lama'] ?? '';
    $baru = $_POST['baru'] ?? '';
    $ulang = $_POST['ulang'] ?? '';
    if (!password_verify($lama, $u['pass'])) {
        $errPw = "Password lama salah.";
    } elseif (!pw_kuat($baru)) {
        $errPw = "Password baru minimal 8 karakter dan berisi huruf serta angka.";
    } elseif ($baru !== $ulang) {
        $errPw = "Konfirmasi password baru tidak sama.";
    } elseif ($baru === $lama) {
        $errPw = "Password baru harus berbeda dari yang lama.";
    } else {
        $db->save('users', ['pass' => password_hash($baru, PASSWORD_DEFAULT)], ['id' => $u['id']]);
        flash("Password berhasil diganti.");
        redirect('./?page=akun');
    }
}

/* ---- ubah profil warga ---- */
if ($w && isset($_POST['cprofil'])) {
    cek_csrf();
    $alamat = trim($_POST['alamat'] ?? '');
    $rt = trim($_POST['rt'] ?? '');
    $rw = trim($_POST['rw'] ?? '');
    $hp = trim($_POST['hp'] ?? '');
    $pek = trim($_POST['pekerjaan'] ?? '');
    if ($alamat === '' || mb_strlen($alamat) > 150) {
        $errProfil = "Alamat wajib diisi (maksimal 150 karakter).";
    } elseif (!preg_match('/^\d{1,3}$/', $rt) || !preg_match('/^\d{1,3}$/', $rw)) {
        $errProfil = "RT dan RW harus berupa angka.";
    } elseif ($hp !== '' && !preg_match('/^[0-9+]{8,15}$/', $hp)) {
        $errProfil = "Nomor HP tidak valid.";
    } else {
        $db->save('warga', ['alamat' => $alamat, 'rt' => $rt, 'rw' => $rw, 'hp' => $hp, 'pekerjaan' => $pek], ['id' => $w['id']]);
        flash("Profil diperbarui.");
        redirect('./?page=akun');
    }
}

page_start($_SESSION['role'] === 'warga' ? "Profil & Password" : "Akun Saya", "Akun");
?>
<div class="row">
  <div class="col-lg-6">
    <?php card_start("Data akun"); ?>
      <table class="table table-borderless mb-0">
        <tr><th style="width:140px">Nama</th><td><?= e($u['nama']) ?></td></tr>
        <tr><th><?= $_SESSION['role'] === 'warga' ? 'NIK' : 'Username' ?></th><td><?= e($u['user']) ?></td></tr>
        <tr><th>Peran</th><td><?= e(ucfirst($u['role'])) ?></td></tr>
      </table>
    <?php card_end(); ?>

    <?php if ($w) {
        card_start("Ubah data diri");
        if ($errProfil !== "") { echo '<div class="alert alert-danger py-2">' . e($errProfil) . '</div>'; } ?>
      <form method="post" action="">
        <?= csrf_field() ?>
        <div class="mb-2"><label class="form-label mb-0" for="alamat">Alamat</label>
          <input id="alamat" name="alamat" class="form-control" maxlength="150" required value="<?= e($w['alamat']) ?>"></div>
        <div class="row mb-2">
          <div class="col-6"><label class="form-label mb-0" for="rt">RT</label>
            <input id="rt" name="rt" class="form-control" maxlength="3" required value="<?= e($w['rt']) ?>"></div>
          <div class="col-6"><label class="form-label mb-0" for="rw">RW</label>
            <input id="rw" name="rw" class="form-control" maxlength="3" required value="<?= e($w['rw']) ?>"></div>
        </div>
        <div class="mb-2"><label class="form-label mb-0" for="hp">No. HP</label>
          <input id="hp" name="hp" class="form-control" maxlength="15" value="<?= e($w['hp']) ?>"></div>
        <div class="mb-3"><label class="form-label mb-0" for="pekerjaan">Pekerjaan</label>
          <input id="pekerjaan" name="pekerjaan" class="form-control" maxlength="60" value="<?= e($w['pekerjaan']) ?>"></div>
        <button type="submit" name="cprofil" value="1" class="btn btn-success">Simpan</button>
      </form>
    <?php card_end(); } ?>
  </div>

  <div class="col-lg-6">
    <?php card_start("Ganti password");
    if ($errPw !== "") { echo '<div class="alert alert-danger py-2">' . e($errPw) . '</div>'; } ?>
      <form method="post" action="">
        <?= csrf_field() ?>
        <div class="mb-2"><label class="form-label mb-0" for="lama">Password lama</label>
          <input id="lama" name="lama" type="password" class="form-control" autocomplete="current-password" required></div>
        <div class="mb-2"><label class="form-label mb-0" for="baru">Password baru</label>
          <input id="baru" name="baru" type="password" class="form-control" autocomplete="new-password" required>
          <div class="form-text">Minimal 8 karakter, berisi huruf dan angka.</div></div>
        <div class="mb-3"><label class="form-label mb-0" for="ulang">Ulangi password baru</label>
          <input id="ulang" name="ulang" type="password" class="form-control" autocomplete="new-password" required></div>
        <button type="submit" name="cganti" value="1" class="btn btn-primary">Ganti password</button>
      </form>
    <?php card_end(); ?>
  </div>
</div>
<?php page_end(); ?>
