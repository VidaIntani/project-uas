<?php
/* admin/form-pengumuman.php  -  satu form untuk TAMBAH (CREATE) dan EDIT (UPDATE).
   Kalau ada ?id=... berarti edit. */
$id = (int) ($_GET['id'] ?? 0);
$data = ['judul' => '', 'isipengumuman' => '', 'kategori' => 'Info'];
if ($id > 0) {
    $ada = $db->get("pengumuman", ['id' => $id]);
    if (!$ada) {
        flash("Pengumuman tidak ditemukan.", "danger");
        redirect('./?page=pengumuman');
    }
    $data = $ada;
}
$kategori = ['Info', 'Layanan', 'Kegiatan', 'Penting'];
$err = "";

if (isset($_POST['csimpan'])) {
    cek_csrf();
    $judul = trim($_POST['tjudul'] ?? '');
    $isi   = trim($_POST['tisi'] ?? '');
    $kat   = $_POST['tkategori'] ?? 'Info';
    $data  = ['judul' => $judul, 'isipengumuman' => $isi, 'kategori' => $kat];

    if ($judul === '' || mb_strlen($judul) > 100) {
        $err = "Judul wajib diisi (maksimal 100 karakter).";
    } elseif ($isi === '' || mb_strlen($isi) > 255) {
        $err = "Isi pengumuman wajib diisi (maksimal 255 karakter).";
    } elseif (!in_array($kat, $kategori, true)) {
        $err = "Kategori tidak valid.";
    } else {
        $waktu = date("Y-m-d H:i:s");
        if ($id == 0) {
            $db->insert("pengumuman", ['judul' => $judul, 'isipengumuman' => $isi, 'kategori' => $kat, 'waktu' => $waktu]);
            flash("Pengumuman berhasil ditambahkan.");
        } else {
            $db->save("pengumuman", ['judul' => $judul, 'isipengumuman' => $isi, 'kategori' => $kat, 'waktu' => $waktu], ['id' => $id]);
            flash("Pengumuman berhasil diperbarui.");
        }
        redirect('./?page=pengumuman');
    }
}

page_start($id ? "Edit Pengumuman" : "Tambah Pengumuman", $id ? "Edit Pengumuman" : "Tambah Pengumuman");
card_start("Form Pengumuman");
if ($err !== "") { echo '<div class="alert alert-danger py-2">' . e($err) . '</div>'; }
?>
<form method="post" action="">
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label" for="tjudul">Judul Pengumuman</label>
    <input type="text" id="tjudul" name="tjudul" class="form-control" maxlength="100" required value="<?= e($data['judul']) ?>">
  </div>
  <div class="mb-3">
    <label class="form-label" for="tkategori">Kategori</label>
    <select id="tkategori" name="tkategori" class="form-select">
      <?php foreach ($kategori as $k) { ?>
        <option value="<?= e($k) ?>" <?= $data['kategori'] === $k ? 'selected' : '' ?>><?= e($k) ?></option>
      <?php } ?>
    </select>
  </div>
  <div class="mb-3">
    <label class="form-label" for="tisi">Isi Pengumuman</label>
    <textarea id="tisi" name="tisi" class="form-control" rows="4" maxlength="255" required><?= e($data['isipengumuman']) ?></textarea>
  </div>
  <input type="submit" name="csimpan" value="Simpan" class="btn btn-success">
  <a href="./?page=pengumuman" class="btn btn-outline-secondary">Batal</a>
</form>
<?php card_end(); page_end(); ?>
