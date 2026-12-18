<?php
/* =====================================================================
   config.php  -  koneksi database + fungsi bantu (gaya SIAKAD)
   Dipanggil di semua halaman:  require_once 'config.php';  $db = new Database();
   ===================================================================== */
date_default_timezone_set("Asia/Jakarta");

/* ---------- identitas desa (dipakai di kop surat, login, footer) ----------
   Sumber: https://www.pangawaren.id  */
const NAMA_DESA     = "Pangawaren";
const KECAMATAN     = "Karangpucung";
const KABUPATEN     = "Cilacap";
const PROVINSI      = "Jawa Tengah";
const KEPALA_DESA   = "SUHUD";
const KODE_DESA     = "PGW";                              // dipakai di nomor surat: 001/PKT/PGW/XII/2026
const TELEPON_DESA  = "0851-1131-8412";
const EMAIL_DESA    = "pemdespangawaren@gmail.com";
const JAM_LAYANAN   = "Senin - Jumat, 08.00 - 16.00 WIB";
/* Alamat dasar untuk kode QR pada surat. Kosongkan ("") agar otomatis memakai alamat saat aplikasi dibuka.
   Setelah aplikasi online isi dengan alamat aslinya, misalnya "https://surat.pangawaren.id" */
const URL_PUBLIK    = "";

/* ---------- aturan keamanan ---------- */
const SESI_DETIK  = 1200;        // keluar otomatis setelah 20 menit tidak aktif
const MAKS_SALAH  = 5;           // salah password 5x -> akun dikunci
const KUNCI_DETIK = 60;          // lama akun dikunci (detik)
const PW_DEFAULT  = "Desa12345"; // password awal akun baru / hasil reset

/* ---------- kelompok surat (urutan = urutan di formulir) ---------- */
const KATEGORI_SURAT = [
    'Capil'      => 'Capil (Kependudukan dan Pencatatan Sipil)',
    'KUA'        => 'KUA (Urusan Agama)',
    'Dinsos'     => 'Dinas Sosial',
    'Perbankan'  => 'Perbankan',
    'Kepolisian' => 'Kepolisian',
    'Lainnya'    => 'Lainnya',
];

/* ---------- jenis surat yang bisa diajukan warga ----------
   nama / kode / kategori / estimasi : tampilan dan kode di nomor surat
   label + hint : tulisan di kolom "keperluan" pada formulir
   detail  : kolom isian tambahan (null = tidak ada)      ['label'=>..., 'wajib'=>true/false]
   tgl     : kolom tanggal tambahan (null = tidak ada)    ['label'=>..., 'mode'=>'depan'|'lalu'|'bebas', 'wajib'=>...]
             depan = dari hari ini s/d 1 tahun ke depan, lalu = tidak boleh di masa depan, bebas = +/- 1 tahun
   syarat  : aturan status penduduk  ''=tanpa syarat, 'nikah'=usia >= 19 th & belum berstatus Kawin,
             'kawin'=harus berstatus Kawin, 'cerai'=harus berstatus Cerai Hidup
   tujuan  : kunci tujuan surat (lihat fungsi tujuan_surat) */
const JENIS_SURAT = [
    /* ---- Capil ---- */
    'capil_ktp' => ['nama' => 'Pengantar Perekaman KTP-el', 'kode' => 'PKT', 'kategori' => 'Capil', 'estimasi' => '1 hari kerja',
        'label' => 'Keperluan', 'hint' => 'contoh: perekaman KTP-el pertama kali / KTP-el rusak',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'dukcapil'],
    'capil_kk' => ['nama' => 'Pengantar Perubahan Kartu Keluarga', 'kode' => 'PKK', 'kategori' => 'Capil', 'estimasi' => '1 hari kerja',
        'label' => 'Keperluan', 'hint' => 'contoh: penambahan anggota keluarga / perubahan data KK',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'dukcapil'],
    'capil_mutasi' => ['nama' => 'Pengantar Mutasi Penduduk', 'kode' => 'PMP', 'kategori' => 'Capil', 'estimasi' => '1 hari kerja',
        'label' => 'Keperluan', 'hint' => 'contoh: pindah domisili ke luar desa / datang dari luar desa',
        'detail' => ['label' => 'Daerah tujuan / asal pindah', 'wajib' => true],
        'tgl' => ['label' => 'Tanggal pindah', 'mode' => 'bebas', 'wajib' => true], 'syarat' => '', 'tujuan' => 'dukcapil'],
    'capil_akta_mati' => ['nama' => 'Pengantar Akta Kematian', 'kode' => 'PAM', 'kategori' => 'Capil', 'estimasi' => '1 hari kerja',
        'label' => 'Tempat dan sebab meninggal', 'hint' => 'contoh: meninggal di rumah, sakit',
        'detail' => ['label' => 'Nama pelapor (ahli waris)', 'wajib' => true],
        'tgl' => ['label' => 'Tanggal meninggal', 'mode' => 'lalu', 'wajib' => true], 'syarat' => '', 'tujuan' => 'dukcapil'],
    'capil_akta_lahir' => ['nama' => 'Pengantar Akta Kelahiran', 'kode' => 'PAL', 'kategori' => 'Capil', 'estimasi' => '1 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: akta bayi, lahir 14 Februari 2024',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'dukcapil'],

    /* ---- KUA ---- */
    'kua_nikah' => ['nama' => 'Pengantar Nikah', 'kode' => 'PNK', 'kategori' => 'KUA', 'estimasi' => '2 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: pengantar nikah model N1',
        'detail' => ['label' => 'Nama calon pasangan', 'wajib' => true],
        'tgl' => ['label' => 'Rencana tanggal akad nikah', 'mode' => 'depan', 'wajib' => true], 'syarat' => 'nikah', 'tujuan' => 'kua'],
    'kua_andon' => ['nama' => 'Pengantar Andon Nikah', 'kode' => 'PAN', 'kategori' => 'KUA', 'estimasi' => '2 hari kerja',
        'label' => 'KUA / tempat nikah tujuan', 'hint' => 'contoh: KUA Kec. Wanareja, Kab. Cilacap',
        'detail' => ['label' => 'Nama calon pasangan', 'wajib' => true],
        'tgl' => ['label' => 'Rencana tanggal akad nikah', 'mode' => 'depan', 'wajib' => true], 'syarat' => 'nikah', 'tujuan' => 'kua'],
    'kua_cerai' => ['nama' => 'Pengantar Perceraian', 'kode' => 'PCR', 'kategori' => 'KUA', 'estimasi' => '2 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: pengantar pengurusan perceraian ke KUA / Pengadilan Agama',
        'detail' => ['label' => 'Nama pasangan (suami/istri)', 'wajib' => true],
        'tgl' => null, 'syarat' => 'kawin', 'tujuan' => 'kua'],
    'kua_rujuk' => ['nama' => 'Pengantar Rujuk', 'kode' => 'PRJ', 'kategori' => 'KUA', 'estimasi' => '2 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: rujuk dalam masa iddah',
        'detail' => ['label' => 'Nama mantan pasangan', 'wajib' => true],
        'tgl' => ['label' => 'Rencana tanggal rujuk', 'mode' => 'depan', 'wajib' => true], 'syarat' => 'cerai', 'tujuan' => 'kua'],

    /* ---- Dinas Sosial ---- */
    'dinsos_sktm' => ['nama' => 'Surat Keterangan Tidak Mampu (SKTM)', 'kode' => 'SKTM', 'kategori' => 'Dinsos', 'estimasi' => '2 hari kerja',
        'label' => 'Keperluan', 'hint' => 'contoh: keringanan biaya berobat / beasiswa anak',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'dinsos'],
    'dinsos_dtsen' => ['nama' => 'Pengantar Pengajuan DTSEN', 'kode' => 'DTS', 'kategori' => 'Dinsos', 'estimasi' => '2 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: pendaftaran / pemutakhiran Data Tunggal Sosial dan Ekonomi Nasional',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'dinsos'],
    'dinsos_pbi' => ['nama' => 'Pengantar Pengajuan PBI JKN (BPJS)', 'kode' => 'PBI', 'kategori' => 'Dinsos', 'estimasi' => '2 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: pengajuan peserta PBI JKN karena belum memiliki BPJS',
        'detail' => ['label' => 'No. BPJS (jika sudah ada)', 'wajib' => false],
        'tgl' => null, 'syarat' => '', 'tujuan' => 'dinsos'],
    'dinsos_listrik' => ['nama' => 'Pengantar Meteran Listrik Subsidi', 'kode' => 'PLS', 'kategori' => 'Dinsos', 'estimasi' => '2 hari kerja',
        'label' => 'Keterangan', 'hint' => 'contoh: pemasangan baru listrik 450 VA bersubsidi',
        'detail' => ['label' => 'ID pelanggan / No. meter PLN (jika ada)', 'wajib' => false],
        'tgl' => null, 'syarat' => '', 'tujuan' => 'pln'],

    /* ---- Perbankan ---- */
    'bank_usaha' => ['nama' => 'Surat Keterangan Usaha', 'kode' => 'SKU', 'kategori' => 'Perbankan', 'estimasi' => '2 hari kerja',
        'label' => 'Nama dan jenis usaha', 'hint' => 'contoh: Warung Makan Bu Siti (kuliner), berdiri sejak 2020',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'bank'],
    'bank_tanah' => ['nama' => 'Keterangan Taksiran Harga Tanah', 'kode' => 'STH', 'kategori' => 'Perbankan', 'estimasi' => '3 hari kerja',
        'label' => 'Luas tanah dan keperluan', 'hint' => 'contoh: luas 200 m2, taksiran Rp 150.000.000, untuk agunan kredit',
        'detail' => ['label' => 'Letak tanah (dusun / blok / persil)', 'wajib' => true],
        'tgl' => null, 'syarat' => '', 'tujuan' => 'bank'],

    /* ---- Kepolisian ---- */
    'polisi_skck' => ['nama' => 'Pengantar SKCK', 'kode' => 'SKC', 'kategori' => 'Kepolisian', 'estimasi' => '1 hari kerja',
        'label' => 'Keperluan', 'hint' => 'contoh: melamar pekerjaan',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => 'polsek'],
    'polisi_keramaian' => ['nama' => 'Pengantar Izin Keramaian', 'kode' => 'PIK', 'kategori' => 'Kepolisian', 'estimasi' => '2 hari kerja',
        'label' => 'Lokasi dan perkiraan jumlah tamu', 'hint' => 'contoh: halaman rumah, sekitar 300 tamu undangan',
        'detail' => ['label' => 'Nama kegiatan / acara', 'wajib' => true],
        'tgl' => ['label' => 'Tanggal pelaksanaan', 'mode' => 'depan', 'wajib' => true], 'syarat' => '', 'tujuan' => 'polsek'],
    'polisi_kehilangan' => ['nama' => 'Pengantar Kehilangan', 'kode' => 'PKH', 'kategori' => 'Kepolisian', 'estimasi' => '1 hari kerja',
        'label' => 'Kronologi singkat', 'hint' => 'contoh: hilang saat di pasar, tidak diketahui jatuh di mana',
        'detail' => ['label' => 'Barang / dokumen yang hilang', 'wajib' => true],
        'tgl' => ['label' => 'Tanggal kehilangan', 'mode' => 'lalu', 'wajib' => true], 'syarat' => '', 'tujuan' => 'polsek'],

    /* ---- Lainnya ---- */
    'lain_domisili' => ['nama' => 'Surat Keterangan Domisili', 'kode' => 'SKD', 'kategori' => 'Lainnya', 'estimasi' => '1 hari kerja',
        'label' => 'Keperluan', 'hint' => 'contoh: melamar pekerjaan / syarat pembukaan rekening',
        'detail' => null, 'tgl' => null, 'syarat' => '', 'tujuan' => ''],
];

/* tujuan surat ("Kepada Yth. ...") menurut kunci 'tujuan' di atas */
function tujuan_surat($kunci)
{
    switch ($kunci) {
        case 'dukcapil': return "Kepala Dinas Kependudukan dan Pencatatan Sipil Kabupaten " . KABUPATEN;
        case 'kua':      return "Kepala Kantor Urusan Agama Kecamatan " . KECAMATAN;
        case 'dinsos':   return "Kepala Dinas Sosial Kabupaten " . KABUPATEN;
        case 'pln':      return "Manajer PT PLN (Persero) Unit Layanan Pelanggan setempat";
        case 'bank':     return "Pimpinan Bank / Lembaga Keuangan yang bersangkutan";
        case 'polsek':   return "Kepala Kepolisian Sektor " . KECAMATAN;
        default:         return "";
    }
}

const BATAS_USIA_NIKAH = 19;     // usia minimal menikah (UU No. 16 Tahun 2019)

/* =====================================================================
   class Database  -  nama method SAMA dengan SIAKAD, tetapi memakai
   prepared statement (nilai dikirim terpisah dari perintah SQL) sehingga
   aman dari SQL Injection.
   ===================================================================== */
class Database
{
    private $db = "";
    private $servername = "localhost";
    private $username = "root";
    private $password = "";
    private $dbname = "balaidesadb";
    private $port = "3307";

    public function __construct()
    {
        try {
            $this->db = new PDO(
                "mysql:host=$this->servername;port=$this->port;dbname=$this->dbname;charset=utf8mb4",
                $this->username,
                $this->password
            );
            $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (Exception $e) {
            die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
        }
    }

    /* nama tabel/kolom hanya boleh huruf, angka, garis bawah */
    private function nama($n)
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $n)) {
            throw new InvalidArgumentException("Nama tabel/kolom tidak valid: $n");
        }
        return "`$n`";
    }

    /* ['a'=>1,'b'=>2]  ->  "`a` = ? AND `b` = ?"  + isi $params */
    private function susunWhere($where, &$params)
    {
        $kondisi = [];
        foreach ($where as $kolom => $nilai) {
            $kondisi[] = $this->nama($kolom) . " = ?";
            $params[] = $nilai;
        }
        return implode(" AND ", $kondisi);
    }

    /* " WHERE a = ? AND b = ?"  atau string kosong kalau tidak ada kondisi */
    private function klausa($where, &$params)
    {
        if (empty($where)) {
            return "";
        }
        return " WHERE " . $this->susunWhere($where, $params);
    }

    public function show($tabel)
    {
        $query = $this->db->prepare("SELECT * FROM " . $this->nama($tabel));
        $query->execute();
        return $query->fetchAll();
    }

    public function getWhere($tabel, $where)
    {
        $params = [];
        $s = "SELECT * FROM " . $this->nama($tabel) . $this->klausa($where, $params);
        $query = $this->db->prepare($s);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function get($tabel, $where)
    {
        $params = [];
        $s = "SELECT * FROM " . $this->nama($tabel) . $this->klausa($where, $params) . " LIMIT 1";
        $query = $this->db->prepare($s);
        $query->execute($params);
        return $query->fetch();          // false kalau tidak ada
    }

    public function countWhere($tabel, $where)
    {
        $params = [];
        $s = "SELECT COUNT(*) FROM " . $this->nama($tabel) . $this->klausa($where, $params);
        $query = $this->db->prepare($s);
        $query->execute($params);
        return (int) $query->fetchColumn();
    }

    public function del($tabel, $where)
    {
        if (empty($where)) {
            throw new InvalidArgumentException("del() wajib memakai kondisi agar tidak menghapus seluruh tabel.");
        }
        $params = [];
        $s = "DELETE FROM " . $this->nama($tabel) . $this->klausa($where, $params);
        $query = $this->db->prepare($s);
        $query->execute($params);
        return $query->rowCount();
    }

    public function insert($table, $data = [])
    {
        try {
            $kolom = array_map([$this, 'nama'], array_keys($data));
            $tanda = rtrim(str_repeat('?,', count($data)), ',');
            $query = "INSERT INTO " . $this->nama($table) . " (" . implode(',', $kolom) . ") VALUES ($tanda)";
            $statement = $this->db->prepare($query);
            $statement->execute(array_values($data));
            return 1;
        } catch (PDOException $e) {
            return 0;
        }
    }

    public function save($tabel, $setvals = [], $condition = [])
    {
        try {
            $params = [];
            $set = [];
            foreach ($setvals as $kolom => $nilai) {
                $set[] = $this->nama($kolom) . " = ?";
                $params[] = $nilai;
            }
            if (empty($condition)) {
                return 0;               // UPDATE tanpa kondisi ditolak
            }
            $where = $this->susunWhere($condition, $params);
            $stmt = $this->db->prepare("UPDATE " . $this->nama($tabel) . " SET " . implode(", ", $set) . " WHERE " . $where);
            $stmt->execute($params);
            return 1;
        } catch (Exception $e) {
            return 0;
        }
    }

    /* SELECT bebas.  Nilai dari pengguna WAJIB lewat tanda ?  :
       $db->sql("SELECT * FROM surat WHERE status = ?", ['Diajukan']);   */
    public function sql($sql, $params = [])
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    /* UPDATE/DELETE/INSERT bebas, mengembalikan jumlah baris terpengaruh */
    public function jalankan($sql, $params = [])
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query->rowCount();
    }

    public function lastId()  { return (int) $this->db->lastInsertId(); }
    public function mulai()   { $this->db->beginTransaction(); }
    public function komit()   { $this->db->commit(); }
    public function batal()   { if ($this->db->inTransaction()) { $this->db->rollBack(); } }
}

/* =====================================================================
   FUNGSI BANTU
   ===================================================================== */

/* e(): pencegah XSS. Semua teks dari database / pengguna yang dicetak ke
   HTML WAJIB lewat e().  "<script>" tampil sebagai tulisan, bukan dijalankan. */
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function mulai_sesi()
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/* pindah halaman lewat JavaScript (sama seperti SIAKAD, karena HTML sudah tercetak) */
function redirect($url)
{
    echo "<script>window.location.assign(" . json_encode($url) . ");</script>";
    exit;
}

/* Pagar halaman per peran. Dipanggil paling atas di admin/index.php,
   perangkat/index.php, dan warga/index.php. */
function wajib_login($role)
{
    mulai_sesi();
    if (empty($_SESSION['login']) || ($_SESSION['role'] ?? '') !== $role) {
        header("location: ../");
        exit;
    }
    if (time() - ($_SESSION['aktif'] ?? 0) > SESI_DETIK) {
        session_destroy();
        header("location: ../?msg=timeout");
        exit;
    }
    $_SESSION['aktif'] = time();
}

/* ---------- pesan sekali tampil (flash) ---------- */
function flash($pesan, $jenis = 'success')
{
    $_SESSION['flash'] = ['p' => $pesan, 'j' => $jenis];
}

function tampil_flash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['j']) . ' alert-dismissible fade show" role="alert">'
            . e($f['p'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>';
    }
}

/* ---------- CSRF: token rahasia di setiap formulir POST ---------- */
function csrf_token()
{
    mulai_sesi();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function cek_csrf()
{
    $kirim = $_POST['csrf'] ?? '';
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $kirim)) {
        http_response_code(403);
        die("Permintaan ditolak (token keamanan tidak cocok). Muat ulang halaman lalu coba lagi.");
    }
}

/* ---------- kerangka halaman (header judul + breadcrumb) ---------- */
function page_start($judul, $crumb = "")
{
    $crumb = $crumb === "" ? $judul : $crumb;
    echo '<main class="app-main">
        <div class="app-content-header">
          <div class="container-fluid">
            <div class="row">
              <div class="col-sm-6"><h1 class="mb-0 fs-3">' . e($judul) . '</h1></div>
              <div class="col-sm-6">
                <nav aria-label="breadcrumb">
                  <ol class="breadcrumb float-sm-end">
                    <li class="breadcrumb-item"><a href="./">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">' . e($crumb) . '</li>
                  </ol>
                </nav>
              </div>
            </div>
          </div>
        </div>
        <div class="app-content">
          <div class="container-fluid">';
    tampil_flash();
}

function page_end()
{
    echo '</div></div></main>';
}

function card_start($judul)
{
    echo '<div class="card mb-3"><div class="card-header"><h3 class="card-title">' . e($judul) . '</h3></div><div class="card-body">';
}

function card_end()
{
    echo '</div></div>';
}

/* ---------- format tampilan ---------- */
function tgl_id($dt, $dengan_jam = true)
{
    if (empty($dt)) {
        return "-";
    }
    $bln = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($dt);
    $s = date('j', $t) . ' ' . $bln[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    return $dengan_jam ? $s . ', ' . date('H:i', $t) : $s;
}

function tgl_panjang($dt)
{
    $bln = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($dt);
    return date('j', $t) . ' ' . $bln[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}

function badge_status($s)
{
    $warna = ['Diajukan' => 'warning', 'Diproses' => 'info', 'Selesai' => 'success', 'Ditolak' => 'danger'];
    return '<span class="badge text-bg-' . ($warna[$s] ?? 'secondary') . '">' . e($s) . '</span>';
}

function pw_kuat($p)
{
    return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p);
}

/* Menerbitkan surat yang selesai diproses, sekaligus:
   (1) membuat nomor agenda urut per tahun (tabel agenda_surat = buku agenda surat keluar desa),
   (2) membuat nomor surat, mis. 003/SKTM/PGW/XII/2026,
   (3) membuat kode verifikasi acak untuk barcode (QR) tanda tangan.
   Ketiganya disimpan dalam satu transaksi. Mengembalikan nomor surat, atau false kalau gagal. */
function terbitkan_surat($db, $s, $petugas_id)
{
    $tahun = (int) date('Y');
    $romawi = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
    try {
        $db->mulai();
        $r = $db->sql("SELECT COALESCE(MAX(no_agenda), 0) + 1 AS n FROM agenda_surat WHERE tahun = ? FOR UPDATE", [$tahun]);
        $urut = (int) $r[0]['n'];
        $nomor = sprintf('%03d/%s/%s/%s/%d', $urut, JENIS_SURAT[$s['jenis']]['kode'], KODE_DESA, $romawi[(int) date('n') - 1], $tahun);
        $kode = bin2hex(random_bytes(8));          // 16 karakter heksadesimal, tidak bisa ditebak

        $ok1 = $db->save('surat', [
            'status' => 'Selesai', 'nomor' => $nomor, 'kode_verifikasi' => $kode,
            'selesai_pada' => date('Y-m-d H:i:s'), 'petugas_id' => $petugas_id
        ], ['id' => $s['id']]);
        $ok2 = $db->insert('agenda_surat', [
            'tahun' => $tahun, 'no_agenda' => $urut, 'surat_id' => $s['id'], 'tanggal' => date('Y-m-d')
        ]);
        if (!$ok1 || !$ok2) {
            throw new Exception("gagal menyimpan");
        }
        $db->komit();
        return $nomor;
    } catch (Exception $e) {
        $db->batal();
        return false;
    }
}

/* ringkasan isian tambahan sebuah surat, mis. "Nama calon pasangan: X · Rencana tanggal akad nikah: 3 Feb 2027" */
function tambahan_teks($s)
{
    $j = JENIS_SURAT[$s['jenis']];
    $o = [];
    if (!empty($j['detail']) && isset($s['detail']) && $s['detail'] !== '' && $s['detail'] !== null) {
        $o[] = $j['detail']['label'] . ': ' . $s['detail'];
    }
    if (!empty($j['tgl']) && !empty($s['tgl_kejadian'])) {
        $o[] = $j['tgl']['label'] . ': ' . tgl_id($s['tgl_kejadian'], false);
    }
    return implode(' · ', $o);
}

/* nama disamarkan untuk halaman verifikasi publik: "Siti Rahayu" -> "S*** R*****" */
function samarkan_nama($nama)
{
    $hasil = [];
    foreach (preg_split('/\s+/', trim($nama)) as $kata) {
        $hasil[] = mb_substr($kata, 0, 1) . str_repeat('*', max(mb_strlen($kata) - 1, 0));
    }
    return implode(' ', $hasil);
}

/* alamat dasar aplikasi, dipakai membentuk alamat verifikasi di kode QR */
function url_dasar()
{
    if (URL_PUBLIK !== "") {
        return rtrim(URL_PUBLIK, '/');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

/* data penduduk milik akun yang sedang login (satu baris tabel warga) */
function warga_saya($db)
{
    $r = $db->sql("SELECT * FROM warga WHERE user_id = ?", [$_SESSION['uid'] ?? 0]);
    return $r ? $r[0] : false;
}

/* umur (tahun penuh) dari tanggal lahir */
function umur($tgl)
{
    return (new DateTime($tgl))->diff(new DateTime('today'))->y;
}

function jk_teks($jk)
{
    return $jk === 'L' ? 'Laki-laki' : 'Perempuan';
}

/* tempat, tanggal lahir:  "Banyumas, 12 April 1975" */
function ttl($w)
{
    return $w['tempat_lahir'] . ', ' . tgl_panjang($w['tgl_lahir']);
}
