# Sistem Pelayanan Surat Desa Pangawaren

Aplikasi web PHP + MySQL untuk **Pemerintah Desa Pangawaren, Kec. Karangpucung, Kab. Cilacap** (data identitas dari
https://www.pangawaren.id). Warga memasukkan **NIK** untuk mengajukan surat pengantar ke Capil, KUA, Dinas Sosial,
Perbankan, dan Kepolisian. Sistem mencocokkan NIK dengan data penduduk desa, mengisi data diri otomatis, lalu
meneruskan pengajuan ke perangkat desa. Surat yang selesai **masuk agenda desa**, bertanda tangan **barcode (QR)**,
dan bisa dicetak pemohon.

Strukturnya mengikuti contoh **SIAKAD**: class `Database` di `config.php`, login di `index.php`, satu folder per peran,
`route.php`, `form-xxx.php` dan `del-xxx.php`, template AdminLTE.

## Cara menjalankan

1. Salin folder `balaidesa` ke `htdocs` (XAMPP/MAMP) atau `www` (Laragon).
2. Buka phpMyAdmin, buat database kosong **`balaidesadb`**, lalu **Import** `Database/balaidesadb.sql`.
3. Buka `config.php`, sesuaikan `username` dan `password` di class `Database`
   (MAMP biasanya `root`/`root`, XAMPP biasanya `root`/kosong; port MAMP bisa 8889).
4. Buka `http://localhost/balaidesa/` (MAMP: `http://localhost:8888/balaidesa/`).

Tampilan memakai CDN (Bootstrap, ikon), jadi komputer perlu internet saat demo. Pustaka QR disimpan lokal.

## Identitas desa (`config.php`, bagian atas)

`NAMA_DESA`, `KECAMATAN`, `KABUPATEN`, `PROVINSI`, `KEPALA_DESA`, `KODE_DESA` (dipakai di nomor surat),
`TELEPON_DESA`, `EMAIL_DESA`, `JAM_LAYANAN`, `URL_PUBLIK`. Logo desa pada kop surat: taruh `assets/img/logo-desa.png`
(juga bisa `.jpg`, `.jpeg`, `.webp`); kalau tidak ada, kop tampil tanpa logo.

## Akun demo (semua data penduduk FIKTIF)

| Peran | Username | Password |
|---|---|---|
| Admin | `admin` | `admin12345` |
| Perangkat desa | `sekdes` atau `kaur` | `perangkat12345` |
| Warga: Siti Rahayu (status Kawin) | `3301015204750001` | `warga12345` |
| Warga lain | `3301010311800004` (Ahmad), `3301017001950006` (Rina, belum kawin), `3301010909700007` (Joko) | `warga12345` |

Penduduk tanpa akun (untuk mencoba **aktivasi akun** di `daftar.php`): Dimas Pratama `3301012008010002` (lahir 20-08-2001),
Wulan Sari `3301014112020008` (lahir 01-12-2002).

## Jenis surat (19 jenis)

| Kelompok | Surat | Isian tambahan | Syarat sistem |
|---|---|---|---|
| **Capil** | Pengantar Perekaman KTP-el | - | - |
| | Pengantar Perubahan KK | - | - |
| | Pengantar Mutasi Penduduk | daerah tujuan/asal, tanggal pindah | - |
| | Pengantar Akta Kematian | nama pelapor, tanggal meninggal | tanggal tidak di masa depan |
| | Pengantar Akta Kelahiran | - | - |
| **KUA** | Pengantar Nikah | calon pasangan, rencana akad | usia min. 19 th, belum berstatus Kawin |
| | Pengantar Andon Nikah | calon pasangan, rencana akad, KUA/tempat tujuan | sama seperti Pengantar Nikah |
| | Pengantar Perceraian | nama pasangan | harus berstatus Kawin |
| | Pengantar Rujuk | mantan pasangan, rencana rujuk | harus berstatus Cerai Hidup |
| **Dinsos** | SKTM | - | - |
| | Pengantar Pengajuan DTSEN | - | - |
| | Pengantar Pengajuan PBI JKN (BPJS) | No. BPJS (opsional) | - |
| | Pengantar Meteran Listrik Subsidi | ID pelanggan (opsional) | - |
| **Perbankan** | Surat Keterangan Usaha | - | - |
| | Keterangan Taksiran Harga Tanah | letak tanah | - |
| **Kepolisian** | Pengantar SKCK | - | - |
| | Pengantar Izin Keramaian | nama kegiatan, tanggal pelaksanaan | tanggal dari hari ini s/d 1 th ke depan |
| | Pengantar Kehilangan | barang/dokumen hilang, tanggal kehilangan | tanggal tidak di masa depan |
| **Lainnya** | Surat Keterangan Domisili | - | - |

Menambah jenis surat baru: satu entri di `JENIS_SURAT` (`config.php`) dan satu blok kalimat di `cetak.php`. Tidak perlu mengubah SQL.

## Alur utama

```
Warga login -> Ajukan Surat -> pilih jenis -> isi NIK yang diurus
  -> cek NIK di tabel warga (harus satu No. KK dengan pemohon)   [cek-nik.php, langsung saat mengetik]
  -> isian tambahan + syarat status sesuai jenis surat
  -> tersimpan "Diajukan"
Perangkat desa -> Proses -> Selesaikan   atau   Tolak (+ alasan)
  "Selesaikan" otomatis: nomor agenda urut + nomor surat (mis. 003/SKTM/PGW/XII/2026) + kode verifikasi barcode
  -> surat tercatat di Agenda Surat
Warga -> Riwayat Surat -> Cetak surat (ada QR tanda tangan Kepala Desa)
Siapa pun memindai QR -> verifikasi.php -> "SAH" atau "tidak ditemukan"
```

## Agenda desa dan barcode

- **Agenda Surat** (menu admin dan perangkat desa): buku agenda surat keluar per tahun, nomor urut otomatis,
  bisa dicari dan difilter tahun, ada tombol Cetak.
- **Barcode tanda tangan**: QR berisi alamat `verifikasi.php?k=<kode acak 16 karakter>`. Halaman itu publik (tanpa login),
  hanya menampilkan nomor surat, jenis, nama yang disamarkan, tanggal terbit, dan no. agenda. NIK tidak ditampilkan.
- **Catatan QR saat demo:** alamat di QR mengikuti alamat yang dipakai membuka aplikasi. Kalau dibuka lewat `localhost`,
  QR hanya bisa dibuka di laptop itu sendiri. Agar bisa dipindai dari HP, buka aplikasi lewat IP laptop
  (misalnya `http://192.168.1.10/balaidesa/`, HP dan laptop satu Wi-Fi), atau isi `URL_PUBLIK` di `config.php`
  setelah aplikasi online.

## Struktur folder

```
balaidesa/
├── config.php            class Database, identitas desa, JENIS_SURAT, fungsi bantu (terbitkan_surat, e, csrf, ...)
├── index.php             login semua peran
├── daftar.php            aktivasi akun warga (NIK + tanggal lahir)
├── verifikasi.php        halaman publik tujuan QR
├── cetak.php             surat siap cetak (kop, isi, QR)
├── logout.php  panduan.php
├── Database/balaidesadb.sql
├── assets/               css/js/img AdminLTE + js/qrcode.js (pustaka QR, MIT)
├── admin/                index.php route.php dashboard.php
│                         pengumuman.php form-pengumuman.php del-pengumuman.php
│                         warga.php form-warga.php del-warga.php
│                         perangkat.php form-perangkat.php del-perangkat.php
├── perangkat/            index.php route.php dashboard.php
├── warga/                index.php route.php dashboard.php
│                         ajukan-surat.php riwayat-surat.php batal-surat.php cek-nik.php
└── shared/               kelola-surat.php agenda-surat.php pengumuman-daftar.php akun.php
```

## Basis data (5 tabel)

- `users` : akun login semua peran (username warga = NIK, password bcrypt).
- `warga` : **data penduduk** (nik, no_kk, nama, jk, tempat/tgl lahir, agama, status kawin, pekerjaan, alamat, rt, rw, hp). `user_id` kosong bila belum punya akun.
- `surat` : `pemohon_id` (yang mengajukan) dan `subjek_id` (yang diurus, dicari lewat NIK), jenis, keperluan, `detail`, `tgl_kejadian`, status, nomor, `kode_verifikasi`, catatan, petugas.
- `agenda_surat` : buku agenda surat keluar (tahun, no_agenda, surat_id, tanggal).
- `pengumuman`.

## Keamanan

| Hal | SIAKAD | Proyek ini |
|---|---|---|
| Password | `md5` | `password_hash` / `password_verify` (bcrypt) |
| Query SQL | nilai disambung ke string | prepared statement |
| Tampilan data | langsung dicetak | lewat `e()` (cegah XSS) |
| Hapus data | link `GET` | form `POST` + token CSRF |
| Login | tidak dibatasi | salah 5x dikunci 60 detik, sesi baru tiap login |
| Data NIK orang lain | - | hanya NIK satu KK yang dikenali, aktivasi dibatasi 5 tebakan |
| Keaslian surat | - | QR + kode acak 16 karakter, halaman verifikasi menyamarkan nama |
| `getWhere` / `countWhere` | hanya syarat terakhir yang dipakai (bug `$a`) | semua syarat dipakai (`AND`) |

## Skenario uji (black box)

| No | Skenario | Hasil yang diharapkan |
|---|---|---|
| 1 | Login benar sebagai admin / perangkat / warga | Masuk ke dashboard sesuai peran |
| 2 | Salah password 5x | Akun dikunci 60 detik |
| 3 | Warga membuka `/admin/` lewat alamat | Dikembalikan ke halaman login |
| 4 | Siti mengajukan Pengantar KK dengan NIK sendiri | Status "Diajukan" |
| 5 | Siti memasukkan NIK Ahmad (KK berbeda) | Ditolak: NIK tidak ditemukan dalam KK kamu |
| 6 | Siti mengajukan Pengantar Akta Kelahiran untuk Aisyah | Ditolak: sudah ada pengajuan yang belum selesai (data demo) |
| 7 | Pengantar Nikah untuk NIK Aisyah (bayi) | Ditolak: belum berusia 19 tahun |
| 8 | Pengantar Nikah untuk NIK Siti (status Kawin) | Ditolak: berstatus Kawin |
| 9 | Pengantar Perceraian untuk Dimas (belum kawin) | Ditolak: tidak berstatus Kawin |
| 10 | Pengantar Perceraian untuk Siti dengan nama pasangan | Berhasil, status "Diajukan" |
| 11 | Pengantar Rujuk untuk Siti (status Kawin) | Ditolak: harus berstatus Cerai Hidup |
| 12 | Pengantar Akta Kematian dengan tanggal meninggal besok | Ditolak: tanggal tidak boleh di masa depan |
| 13 | Pengantar Izin Keramaian dengan tanggal kemarin | Ditolak: harus dari hari ini |
| 14 | Perangkat: Proses lalu Selesaikan | Status Selesai, nomor surat terbentuk, muncul di Agenda Surat dengan nomor agenda berikutnya |
| 15 | Perangkat: Tolak tanpa alasan | Ditolak sistem, alasan wajib |
| 16 | Warga mencetak surat Selesai miliknya | Surat tampil sesuai jenis, ada kop, QR, dan kode |
| 17 | Pindai QR di surat (lewat IP laptop) | Halaman verifikasi: "SAH" dengan nama disamarkan |
| 18 | Ubah satu karakter pada kode di alamat verifikasi | "Surat tidak ditemukan" |
| 19 | Warga mencetak surat milik warga lain (ubah `id` di URL) | Ditolak (403) |
| 20 | Warga membatalkan surat yang sudah "Diproses" | Ditolak sistem |
| 21 | Mengetik `<script>` di kolom keperluan | Tampil sebagai teks, tidak dijalankan |
| 22 | Aktivasi akun Dimas dengan NIK + tanggal lahir benar | Akun aktif, bisa masuk |
| 23 | Aktivasi dengan tanggal lahir salah 6x | Diblokir sementara |

## Bahan tanya jawab

- **Bagaimana NIK diverifikasi?** Dicari di tabel `warga` dengan syarat NIK sama dan `no_kk` sama dengan pemohon, lewat query berparameter. Hasilnya juga ditampilkan langsung lewat `cek-nik.php` (JSON) saat 16 digit terisi.
- **Kenapa `pemohon_id` dan `subjek_id` dipisah?** Orang tua bisa mengurus surat anaknya. Akun yang mengajukan belum tentu orang yang disurati.
- **Bagaimana barcode tanda tangan bekerja?** Saat surat diselesaikan, sistem membuat kode acak 16 karakter dan menyimpannya di `surat.kode_verifikasi`. QR di surat berisi alamat `verifikasi.php?k=<kode>`. Halaman itu mencari kode di database; kalau cocok, surat dinyatakan sah.
- **Apa itu agenda desa?** Buku catatan surat keluar. Tabel `agenda_surat` terisi otomatis bersama nomor surat dalam satu transaksi, nomor urut naik per tahun.
- **Kenapa aturan tiap jenis surat ada di `JENIS_SURAT`?** Supaya menambah jenis surat cukup mengubah data konfigurasi, bukan menulis ulang formulir.
- **Apa itu CSRF dan token di form?** Serangan yang membuat browser korban mengirim permintaan tanpa sadar. Token acak di sesi dicocokkan saat form dikirim.
- **Kelemahan dan pengembangan:** belum ada notifikasi WhatsApp/email, belum ada upload lampiran (KTP/KK), data penduduk belum terhubung ke Dukcapil sungguhan, tanda tangan elektronik berupa QR verifikasi (bukan sertifikat elektronik tersertifikasi), cetak memakai fitur print browser.