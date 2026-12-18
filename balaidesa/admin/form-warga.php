<?php
/* admin/form-warga.php  -  tambah / edit DATA PENDUDUK (tabel warga).
   Akun login boleh dibuatkan sekalian (tabel users), atau warga mengaktifkan sendiri
   lewat daftar.php memakai NIK + tanggal lahir. */
$id = (int) ($_GET['id'] ?? 0);
$AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
$KAWIN = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
$data = [
    'user_id' => null, 'nik' => '', 'no_kk' => '', 'nama' => '', 'jk' => 'L', 'tempat_lahir' => '',
    'tgl_lahir' => '', 'agama' => 'Islam', 'status_kawin' => 'Belum Kawin', 'pekerjaan' => '',
    'alamat' => '', 'rt' => '', 'rw' => '', 'hp' => ''
];
if ($id > 0) {
    $ada = $db->get("warga", ['id' => $id]);
    if (!$ada) {
        flash("Data penduduk tidak ditemukan.", "danger");
        redirect('./?page=warga');
    }
    $data = $ada;
}
$err = "";

/* reset password akun warga (hanya kalau sudah punya akun) */
if ($id > 0 && $data['user_id'] && isset($_POST['creset'])) {
    cek_csrf();
    $db->save("users", ['pass' => password_hash(PW_DEFAULT, PASSWORD_DEFAULT), 'gagal' => 0, 'kunci_sampai' => null], ['id' => $data['user_id']]);
    flash("Password direset menjadi " . PW_DEFAULT . ". Minta warga menggantinya setelah masuk.");
    redirect('./?page=edit-warga&id=' . $id);
}

if (isset($_POST['csimpan'])) {
    cek_csrf();
    foreach (['no_kk', 'nama', 'jk', 'tempat_lahir', 'tgl_lahir', 'agama', 'status_kawin', 'pekerjaan', 'alamat', 'rt', 'rw', 'hp'] as $k) {
        $data[$k] = trim($_POST[$k] ?? '');
    }
    if ($id == 0) {
        $data['nik'] = preg_replace('/\D/', '', $_POST['nik'] ?? '');
    }
    $buat_akun = !empty($_POST['buat_akun']) && !$data['user_id'];
    $tgl = DateTime::createFromFormat('Y-m-d', $data['tgl_lahir']);

    if ($id == 0 && !preg_match('/^\d{16}$/', $data['nik'])) {
        $err = "NIK harus 16 digit angka.";
    } elseif (!preg_match('/^\d{16}$/', $data['no_kk'])) {
        $err = "No. KK harus 16 digit angka.";
    } elseif ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
        $err = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif (!in_array($data['jk'], ['L', 'P'], true)) {
        $err = "Jenis kelamin tidak valid.";
    } elseif ($data['tempat_lahir'] === '' || mb_strlen($data['tempat_lahir']) > 60) {
        $err = "Tempat lahir wajib diisi (maksimal 60 karakter).";
    } elseif (!$tgl || $tgl->format('Y-m-d') !== $data['tgl_lahir'] || $data['tgl_lahir'] > date('Y-m-d')) {
        $err = "Tanggal lahir tidak valid.";
    } elseif (!in_array($data['agama'], $AGAMA, true) || !in_array($data['status_kawin'], $KAWIN, true)) {
        $err = "Agama atau status perkawinan tidak valid.";
    } elseif ($data['alamat'] === '' || mb_strlen($data['alamat']) > 150) {
        $err = "Alamat wajib diisi (maksimal 150 karakter).";
    } elseif (!preg_match('/^\d{1,3}$/', $data['rt']) || !preg_match('/^\d{1,3}$/', $data['rw'])) {
        $err = "RT dan RW harus berupa angka.";
    } elseif ($data['hp'] !== '' && !preg_match('/^[0-9+]{8,15}$/', $data['hp'])) {
        $err = "Nomor HP tidak valid.";
    } elseif ($id == 0 && $db->countWhere("warga", ['nik' => $data['nik']]) > 0) {
        $err = "NIK sudah terdata.";
    } elseif ($buat_akun && $db->countWhere("users", ['user' => $data['nik']]) > 0) {
        $err = "NIK ini sudah dipakai sebagai username akun lain.";
    } else {
        $isi = [
            'no_kk' => $data['no_kk'], 'nama' => $data['nama'], 'jk' => $data['jk'],
            'tempat_lahir' => $data['tempat_lahir'], 'tgl_lahir' => $data['tgl_lahir'],
            'agama' => $data['agama'], 'status_kawin' => $data['status_kawin'],
            'pekerjaan' => $data['pekerjaan'], 'alamat' => $data['alamat'],
            'rt' => $data['rt'], 'rw' => $data['rw'], 'hp' => $data['hp']
        ];
        try {
            $db->mulai();                         // beberapa tabel harus tersimpan bersamaan
            if ($id == 0) {
                $ok = $db->insert("warga", array_merge(['nik' => $data['nik']], $isi));
                $wid = $db->lastId();
                if (!$ok) { throw new Exception("insert warga gagal"); }
            } else {
                $wid = $id;
                $db->save("warga", $isi, ['id' => $id]);
                if ($data['user_id']) {            // nama di akun ikut disamakan
                    $db->save("users", ['nama' => $data['nama']], ['id' => $data['user_id']]);
                }
            }
            if ($buat_akun) {
                $ok1 = $db->insert("users", [
                    'user' => $data['nik'], 'pass' => password_hash(PW_DEFAULT, PASSWORD_DEFAULT),
                    'role' => 'warga', 'nama' => $data['nama']
                ]);
                $uid = $db->lastId();
                if (!$ok1 || !$db->save("warga", ['user_id' => $uid], ['id' => $wid])) {
                    throw new Exception("buat akun gagal");
                }
            }
            $db->komit();
            flash($id == 0 ? "Data penduduk ditambahkan." . ($buat_akun ? " Password awal akun: " . PW_DEFAULT : "") : "Data penduduk diperbarui.");
            redirect('./?page=warga');
        } catch (Exception $ex) {
            $db->batal();
            $err = "Gagal menyimpan data. Silakan coba lagi.";
        }
    }
}

page_start($id ? "Edit Penduduk" : "Tambah Penduduk", $id ? "Edit Penduduk" : "Tambah Penduduk");
card_start("Form Data Penduduk");
if ($err !== "") { echo '<div class="alert alert-danger py-2">' . e($err) . '</div>'; }
?>
<form method="post" action="">
  <?= csrf_field() ?>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label" for="nik">NIK (16 digit)</label>
      <input type="text" id="nik" name="nik" class="form-control" maxlength="16" inputmode="numeric"
             value="<?= e($data['nik']) ?>" <?= $id ? 'readonly' : 'required' ?>>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label" for="no_kk">No. Kartu Keluarga (16 digit)</label>
      <input type="text" id="no_kk" name="no_kk" class="form-control" maxlength="16" inputmode="numeric" required value="<?= e($data['no_kk']) ?>">
    </div>
    <div class="col-md-8 mb-3">
      <label class="form-label" for="nama">Nama lengkap</label>
      <input type="text" id="nama" name="nama" class="form-control" maxlength="100" required value="<?= e($data['nama']) ?>">
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="jk">Jenis kelamin</label>
      <select id="jk" name="jk" class="form-select">
        <option value="L" <?= $data['jk'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
        <option value="P" <?= $data['jk'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
      </select>
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="tempat_lahir">Tempat lahir</label>
      <input type="text" id="tempat_lahir" name="tempat_lahir" class="form-control" maxlength="60" required value="<?= e($data['tempat_lahir']) ?>">
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="tgl_lahir">Tanggal lahir</label>
      <input type="date" id="tgl_lahir" name="tgl_lahir" class="form-control" required value="<?= e($data['tgl_lahir']) ?>">
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="agama">Agama</label>
      <select id="agama" name="agama" class="form-select">
        <?php foreach ($AGAMA as $a) { ?><option <?= $data['agama'] === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php } ?>
      </select>
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="status_kawin">Status perkawinan</label>
      <select id="status_kawin" name="status_kawin" class="form-select">
        <?php foreach ($KAWIN as $a) { ?><option <?= $data['status_kawin'] === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php } ?>
      </select>
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="pekerjaan">Pekerjaan</label>
      <input type="text" id="pekerjaan" name="pekerjaan" class="form-control" maxlength="60" value="<?= e($data['pekerjaan']) ?>">
    </div>
    <div class="col-md-12 mb-3">
      <label class="form-label" for="alamat">Alamat</label>
      <input type="text" id="alamat" name="alamat" class="form-control" maxlength="150" required value="<?= e($data['alamat']) ?>">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label" for="rt">RT</label>
      <input type="text" id="rt" name="rt" class="form-control" maxlength="3" required value="<?= e($data['rt']) ?>">
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label" for="rw">RW</label>
      <input type="text" id="rw" name="rw" class="form-control" maxlength="3" required value="<?= e($data['rw']) ?>">
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label" for="hp">No. HP</label>
      <input type="text" id="hp" name="hp" class="form-control" maxlength="15" value="<?= e($data['hp']) ?>">
    </div>
  </div>

  <?php if (!$data['user_id']) { ?>
    <div class="form-check mb-3">
      <input class="form-check-input" type="checkbox" name="buat_akun" value="1" id="buat_akun">
      <label class="form-check-label" for="buat_akun">Buatkan akun login sekarang (username = NIK, password awal <b><?= e(PW_DEFAULT) ?></b>)</label>
      <div class="form-text">Kalau tidak dicentang, warga bisa mengaktifkan akun sendiri lewat halaman Aktivasi (NIK + tanggal lahir).</div>
    </div>
  <?php } else { ?>
    <p class="text-success">Warga ini sudah memiliki akun login.</p>
  <?php } ?>

  <input type="submit" name="csimpan" value="Simpan" class="btn btn-success">
  <a href="./?page=warga" class="btn btn-outline-secondary">Batal</a>
</form>

<?php if ($id > 0 && $data['user_id']) { ?>
  <hr>
  <form method="post" action="" onsubmit="return confirm('Reset password warga ini?')">
    <?= csrf_field() ?>
    <button type="submit" name="creset" value="1" class="btn btn-outline-danger btn-sm">Reset password ke <?= e(PW_DEFAULT) ?></button>
  </form>
<?php } ?>
<?php card_end(); page_end(); ?>
