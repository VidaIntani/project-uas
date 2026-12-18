<?php
/* warga/ajukan-surat.php  -  formulir pengajuan surat.
   Warga memasukkan NIK orang yang diurus (dirinya sendiri atau anggota KK yang sama).
   Sistem memverifikasi NIK di tabel warga, lalu data diri diambil otomatis dari sana.
   Kolom tambahan (detail / tanggal) dan aturan status mengikuti konfigurasi JENIS_SURAT di config.php. */
$warga = warga_saya($db);
$err = "";
$jenis = $_POST['jenis'] ?? 'capil_ktp';
$nik = preg_replace('/\D/', '', $_POST['nik'] ?? ($warga['nik'] ?? ''));
$keperluan = trim($_POST['keperluan'] ?? '');
$detail = trim($_POST['detail'] ?? '');
$tglk = trim($_POST['tgl'] ?? '');

if (isset($_POST['cajukan'])) {
    cek_csrf();
    $subjek = false;

    /* langkah 1: validasi dasar + verifikasi NIK */
    if (!$warga) {
        $err = "Data penduduk akunmu tidak ditemukan. Hubungi perangkat desa.";
    } elseif (!isset(JENIS_SURAT[$jenis])) {
        $err = "Jenis surat tidak valid.";
    } elseif (!preg_match('/^\d{16}$/', $nik)) {
        $err = "NIK harus 16 digit angka.";
    } else {
        $r = $db->sql("SELECT * FROM warga WHERE nik = ? AND no_kk = ?", [$nik, $warga['no_kk']]);
        $subjek = $r ? $r[0] : false;
        if (!$subjek) {
            $err = "NIK tidak ditemukan dalam Kartu Keluarga kamu. Surat hanya bisa diajukan untuk anggota KK yang sama.";
        }
    }

    /* langkah 2: aturan status penduduk menurut jenis surat */
    if ($err === "") {
        $cfg = JENIS_SURAT[$jenis];
        if ($keperluan === '' || mb_strlen($keperluan) > 255) {
            $err = "Kolom \"" . $cfg['label'] . "\" wajib diisi (maksimal 255 karakter).";
        } elseif ($cfg['syarat'] === 'nikah' && umur($subjek['tgl_lahir']) < BATAS_USIA_NIKAH) {
            $err = $subjek['nama'] . " belum berusia " . BATAS_USIA_NIKAH . " tahun, belum memenuhi syarat usia menikah.";
        } elseif ($cfg['syarat'] === 'nikah' && $subjek['status_kawin'] === 'Kawin') {
            $err = $subjek['nama'] . " berstatus Kawin. Pengantar nikah untuk kasus ini harus diurus langsung di kantor desa.";
        } elseif ($cfg['syarat'] === 'kawin' && $subjek['status_kawin'] !== 'Kawin') {
            $err = $subjek['nama'] . " tidak berstatus Kawin pada data desa, sehingga pengantar ini tidak dapat diajukan.";
        } elseif ($cfg['syarat'] === 'cerai' && $subjek['status_kawin'] !== 'Cerai Hidup') {
            $err = $subjek['nama'] . " tidak berstatus Cerai Hidup pada data desa, sehingga pengantar rujuk tidak dapat diajukan.";
        }
    }

    /* langkah 3: kolom tambahan (detail dan tanggal) */
    if ($err === "") {
        if ($cfg['detail']) {
            if ($cfg['detail']['wajib'] && $detail === '') {
                $err = $cfg['detail']['label'] . " wajib diisi.";
            } elseif (mb_strlen($detail) > 150) {
                $err = $cfg['detail']['label'] . " maksimal 150 karakter.";
            }
        }
    }
    if ($err === "" && $cfg['tgl']) {
        $mode = $cfg['tgl']['mode'];
        $d = DateTime::createFromFormat('Y-m-d', $tglk);
        $hariIni = date('Y-m-d');
        if ($tglk === '') {
            $err = $cfg['tgl']['wajib'] ? $cfg['tgl']['label'] . " wajib diisi." : "";
        } elseif (!$d || $d->format('Y-m-d') !== $tglk) {
            $err = $cfg['tgl']['label'] . " tidak valid.";
        } elseif ($mode === 'depan' && ($tglk < $hariIni || $tglk > date('Y-m-d', strtotime('+1 year')))) {
            $err = $cfg['tgl']['label'] . " harus antara hari ini sampai 1 tahun ke depan.";
        } elseif ($mode === 'lalu' && ($tglk > $hariIni || $tglk < $subjek['tgl_lahir'])) {
            $err = $cfg['tgl']['label'] . " tidak boleh di masa depan dan tidak boleh sebelum tanggal lahir.";
        } elseif ($mode === 'bebas' && ($tglk < date('Y-m-d', strtotime('-1 year')) || $tglk > date('Y-m-d', strtotime('+1 year')))) {
            $err = $cfg['tgl']['label'] . " harus dalam rentang 1 tahun dari hari ini.";
        }
    }

    /* langkah 4: cegah pengajuan ganda */
    if ($err === "") {
        $dobel = $db->sql("SELECT COUNT(*) AS n FROM surat WHERE subjek_id = ? AND jenis = ? AND status IN ('Diajukan','Diproses')",
            [$subjek['id'], $jenis]);
        if ((int) $dobel[0]['n'] > 0) {
            $err = "Sudah ada pengajuan " . $cfg['nama'] . " untuk " . $subjek['nama'] . " yang belum selesai.";
        }
    }

    /* langkah 5: simpan */
    if ($err === "") {
        $ok = $db->insert('surat', [
            'pemohon_id' => $warga['id'], 'subjek_id' => $subjek['id'], 'jenis' => $jenis,
            'keperluan' => $keperluan,
            'detail' => ($cfg['detail'] && $detail !== '') ? $detail : null,
            'tgl_kejadian' => ($cfg['tgl'] && $tglk !== '') ? $tglk : null,
            'status' => 'Diajukan', 'dibuat' => date('Y-m-d H:i:s')
        ]);
        if ($ok) {
            flash("Pengajuan untuk " . $subjek['nama'] . " terkirim. Pantau statusnya di Riwayat Surat.");
            redirect('./?page=riwayat-surat');
        }
        $err = "Pengajuan gagal disimpan. Silakan coba lagi.";
    }
}

$keluarga = $warga ? $db->sql("SELECT nik, nama FROM warga WHERE no_kk = ? ORDER BY tgl_lahir", [$warga['no_kk']]) : [];

page_start("Ajukan Surat", "Ajukan Surat");
?>
<div class="row">
  <div class="col-lg-7">
    <?php card_start("Formulir pengajuan");
    if ($err !== "") { echo '<div class="alert alert-danger py-2">' . e($err) . '</div>'; } ?>
      <form method="post" action="">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label" for="jenis">Jenis surat</label>
          <select id="jenis" name="jenis" class="form-select">
            <?php foreach (KATEGORI_SURAT as $kat => $label) { ?>
              <optgroup label="<?= e($label) ?>">
                <?php foreach (JENIS_SURAT as $k => $j) { if ($j['kategori'] !== $kat) { continue; } ?>
                  <option value="<?= e($k) ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= e($j['nama']) ?></option>
                <?php } ?>
              </optgroup>
            <?php } ?>
          </select>
          <div class="form-text" id="estimasi"></div>
          <div class="form-text text-warning-emphasis" id="syarat"></div>
        </div>

        <div class="mb-3">
          <label class="form-label" for="nik">NIK yang diurus</label>
          <input type="text" id="nik" name="nik" class="form-control" maxlength="16" inputmode="numeric" required value="<?= e($nik) ?>">
          <div class="form-text" id="infoNik">Isi NIK sendiri atau anggota keluarga dalam KK yang sama.</div>
          <?php if (count($keluarga) > 1) { ?>
            <div class="mt-1"><small class="text-secondary">Anggota KK kamu:</small>
              <?php foreach ($keluarga as $a) { ?>
                <a href="#" class="badge text-bg-light border text-decoration-none pakai-nik" data-nik="<?= e($a['nik']) ?>"><?= e($a['nama']) ?></a>
              <?php } ?>
            </div>
          <?php } ?>
        </div>

        <div class="mb-3" id="wrapDetail" style="display:none">
          <label class="form-label" for="detail" id="lblDetail">Detail</label>
          <input type="text" id="detail" name="detail" class="form-control" maxlength="150" value="<?= e($detail) ?>">
        </div>
        <div class="mb-3" id="wrapTgl" style="display:none">
          <label class="form-label" for="tgl" id="lblTgl">Tanggal</label>
          <input type="date" id="tgl" name="tgl" class="form-control" value="<?= e($tglk) ?>">
        </div>

        <div class="mb-3">
          <label class="form-label" for="keperluan" id="lblKeperluan">Keperluan</label>
          <textarea id="keperluan" name="keperluan" class="form-control" rows="3" maxlength="255" required><?= e($keperluan) ?></textarea>
        </div>

        <button type="submit" name="cajukan" value="1" class="btn btn-primary">Kirim pengajuan</button>
        <a href="./" class="btn btn-outline-secondary">Batal</a>
      </form>
    <?php card_end(); ?>
  </div>
  <div class="col-lg-5">
    <?php card_start("Jenis surat dan estimasi"); ?>
      <?php foreach (KATEGORI_SURAT as $kat => $label) { ?>
        <p class="mb-1 mt-2"><b><?= e($kat) ?></b></p>
        <ul class="list-unstyled mb-0">
          <?php foreach (JENIS_SURAT as $j) { if ($j['kategori'] !== $kat) { continue; } ?>
            <li><?= e($j['nama']) ?> <small class="text-secondary">&middot; <?= e($j['estimasi']) ?></small></li>
          <?php } ?>
        </ul>
      <?php } ?>
      <hr><small class="text-secondary">Pelayanan: <?= e(JAM_LAYANAN) ?></small>
    <?php card_end(); ?>
  </div>
</div>

<script>
/* 1) label, contoh isian, dan kolom tambahan berubah sesuai jenis surat yang dipilih */
const JENIS = <?= json_encode(JENIS_SURAT, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
const SYARAT = {
  nikah: 'Syarat: usia minimal <?= (int) BATAS_USIA_NIKAH ?> tahun dan belum berstatus Kawin.',
  kawin: 'Syarat: berstatus Kawin pada data desa.',
  cerai: 'Syarat: berstatus Cerai Hidup pada data desa.'
};
const selJenis = document.getElementById('jenis');
function gantiJenis() {
  const j = JENIS[selJenis.value];
  document.getElementById('lblKeperluan').textContent = j.label;
  document.getElementById('keperluan').placeholder = j.hint;
  document.getElementById('estimasi').textContent = 'Estimasi selesai: ' + j.estimasi;
  document.getElementById('syarat').textContent = SYARAT[j.syarat] || '';

  const wd = document.getElementById('wrapDetail'), inD = document.getElementById('detail');
  wd.style.display = j.detail ? 'block' : 'none';
  if (j.detail) {
    document.getElementById('lblDetail').textContent = j.detail.label + (j.detail.wajib ? '' : ' (opsional)');
    inD.required = !!j.detail.wajib;
  } else { inD.required = false; inD.value = ''; }

  const wt = document.getElementById('wrapTgl'), inT = document.getElementById('tgl');
  wt.style.display = j.tgl ? 'block' : 'none';
  if (j.tgl) {
    document.getElementById('lblTgl').textContent = j.tgl.label;
    inT.required = !!j.tgl.wajib;
  } else { inT.required = false; inT.value = ''; }
}
selJenis.addEventListener('change', gantiJenis);
gantiJenis();

/* 2) verifikasi NIK langsung ke server begitu 16 digit terisi */
const inNik = document.getElementById('nik');
const infoNik = document.getElementById('infoNik');
function cekNik() {
  inNik.value = inNik.value.replace(/\D/g, '');
  if (inNik.value.length !== 16) { infoNik.className = 'form-text'; infoNik.textContent = 'Isi NIK sendiri atau anggota keluarga dalam KK yang sama.'; return; }
  fetch('cek-nik.php?nik=' + inNik.value)
    .then(r => r.json())
    .then(d => { infoNik.className = 'form-text ' + (d.ok ? 'text-success' : 'text-danger'); infoNik.textContent = d.pesan; })
    .catch(() => {});
}
inNik.addEventListener('input', cekNik);
document.querySelectorAll('.pakai-nik').forEach(a => a.addEventListener('click', ev => {
  ev.preventDefault(); inNik.value = a.dataset.nik; cekNik();
}));
cekNik();
</script>
<?php page_end(); ?>
