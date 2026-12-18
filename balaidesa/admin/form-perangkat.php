<?php
/* admin/form-perangkat.php  -  tambah / edit akun perangkat desa */
$id = (int) ($_GET['id'] ?? 0);
$data = ['user' => '', 'nama' => ''];
if ($id > 0) {
    $ada = $db->get("users", ['id' => $id, 'role' => 'perangkat']);
    if (!$ada) {
        flash("Data tidak ditemukan.", "danger");
        redirect('./?page=perangkat');
    }
    $data = $ada;
}
$err = "";

if ($id > 0 && isset($_POST['creset'])) {
    cek_csrf();
    $db->save("users", ['pass' => password_hash(PW_DEFAULT, PASSWORD_DEFAULT), 'gagal' => 0, 'kunci_sampai' => null], ['id' => $id]);
    flash("Password direset menjadi " . PW_DEFAULT . ".");
    redirect('./?page=edit-perangkat&id=' . $id);
}

if (isset($_POST['csimpan'])) {
    cek_csrf();
    $nama = trim($_POST['nama'] ?? '');
    if ($id == 0) {
        $data['user'] = trim($_POST['user'] ?? '');
    }
    $data['nama'] = $nama;

    if ($id == 0 && !preg_match('/^[a-z0-9._]{3,20}$/', $data['user'])) {
        $err = "Username 3-20 karakter: huruf kecil, angka, titik, atau garis bawah.";
    } elseif ($nama === '' || mb_strlen($nama) > 100) {
        $err = "Nama wajib diisi (maksimal 100 karakter).";
    } elseif ($id == 0 && $db->countWhere("users", ['user' => $data['user']]) > 0) {
        $err = "Username sudah dipakai.";
    } else {
        if ($id == 0) {
            $db->insert("users", [
                'user' => $data['user'], 'pass' => password_hash(PW_DEFAULT, PASSWORD_DEFAULT),
                'role' => 'perangkat', 'nama' => $nama
            ]);
            flash("Perangkat desa ditambahkan. Password awal: " . PW_DEFAULT);
        } else {
            $db->save("users", ['nama' => $nama], ['id' => $id]);
            flash("Data perangkat diperbarui.");
        }
        redirect('./?page=perangkat');
    }
}

page_start($id ? "Edit Perangkat" : "Tambah Perangkat", $id ? "Edit Perangkat" : "Tambah Perangkat");
card_start("Form Perangkat Desa");
if ($err !== "") { echo '<div class="alert alert-danger py-2">' . e($err) . '</div>'; }
?>
<form method="post" action="">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label" for="user">Username</label>
    <input type="text" id="user" name="user" class="form-control" maxlength="20" value="<?= e($data['user']) ?>" <?= $id ? 'readonly' : 'required' ?>>
  </div>
  <div class="mb-3">
    <label class="form-label" for="nama">Nama dan jabatan</label>
    <input type="text" id="nama" name="nama" class="form-control" maxlength="100" required value="<?= e($data['nama']) ?>">
  </div>
  <?php if ($id == 0) { ?><p class="text-secondary">Password awal: <b><?= e(PW_DEFAULT) ?></b></p><?php } ?>
  <input type="submit" name="csimpan" value="Simpan" class="btn btn-success">
  <a href="./?page=perangkat" class="btn btn-outline-secondary">Batal</a>
</form>
<?php if ($id > 0) { ?>
  <hr>
  <form method="post" action="" onsubmit="return confirm('Reset password akun ini?')">
    <?= csrf_field() ?>
    <button type="submit" name="creset" value="1" class="btn btn-outline-danger btn-sm">Reset password ke <?= e(PW_DEFAULT) ?></button>
  </form>
<?php } ?>
<?php card_end(); page_end(); ?>
