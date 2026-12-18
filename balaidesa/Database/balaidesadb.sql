-- =====================================================================
-- Database balaidesadb  -  Sistem Pelayanan Surat Desa Pangawaren
-- Cara pakai (phpMyAdmin): buat database kosong bernama  balaidesadb
--   (collation utf8mb4_general_ci), pilih database itu, lalu Import file ini.
-- Akun demo:
--   admin            / admin12345
--   sekdes           / perangkat12345   (perangkat desa)
--   3301015204750001 / warga12345       (warga: Siti Rahayu, login pakai NIK)
-- Seluruh data penduduk di bawah ini FIKTIF (hanya contoh).
-- =====================================================================
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS agenda_surat, surat, pengumuman, warga, users;

CREATE TABLE users (                                -- akun login semua peran
  id int NOT NULL AUTO_INCREMENT,
  `user` varchar(20) NOT NULL,                      -- username (warga: NIK)
  pass varchar(255) NOT NULL,                       -- hash bcrypt (password_hash)
  role enum('admin','perangkat','warga') NOT NULL,
  nama varchar(100) NOT NULL,
  gagal int NOT NULL DEFAULT 0,                     -- hitungan salah password
  kunci_sampai datetime DEFAULT NULL,               -- akun dikunci sampai waktu ini
  PRIMARY KEY (id),
  UNIQUE KEY uq_user (`user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE warga (                                -- DATA PENDUDUK desa (dicari lewat NIK)
  id int NOT NULL AUTO_INCREMENT,
  user_id int DEFAULT NULL,                         -- akun login (NULL = belum punya akun)
  nik char(16) NOT NULL,
  no_kk char(16) NOT NULL,                          -- anggota KK yang sama bisa saling mengurus surat
  nama varchar(100) NOT NULL,
  jk enum('L','P') NOT NULL,
  tempat_lahir varchar(60) NOT NULL,
  tgl_lahir date NOT NULL,
  agama varchar(20) NOT NULL DEFAULT 'Islam',
  status_kawin enum('Belum Kawin','Kawin','Cerai Hidup','Cerai Mati') NOT NULL DEFAULT 'Belum Kawin',
  pekerjaan varchar(60) DEFAULT NULL,
  alamat varchar(150) NOT NULL,
  rt char(3) NOT NULL,
  rw char(3) NOT NULL,
  hp varchar(20) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nik (nik),
  UNIQUE KEY uq_user_id (user_id),
  KEY idx_kk (no_kk),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE surat (
  id int NOT NULL AUTO_INCREMENT,
  pemohon_id int NOT NULL,                          -- warga yang mengajukan (pemilik akun)
  subjek_id int NOT NULL,                           -- warga yang diurus suratnya (dicari lewat NIK)
  jenis varchar(30) NOT NULL,                       -- kunci di JENIS_SURAT (config.php), mis. 'kua_nikah'
  keperluan varchar(255) NOT NULL,
  detail varchar(150) DEFAULT NULL,                 -- isian tambahan sesuai jenis (calon pasangan, lokasi tanah, dll.)
  tgl_kejadian date DEFAULT NULL,                   -- tanggal tambahan (rencana nikah, tanggal meninggal, dll.)
  status enum('Diajukan','Diproses','Selesai','Ditolak') NOT NULL DEFAULT 'Diajukan',
  nomor varchar(40) DEFAULT NULL,                   -- terisi saat surat diterbitkan
  kode_verifikasi char(16) DEFAULT NULL,            -- isi barcode (QR) tanda tangan
  catatan varchar(255) DEFAULT NULL,                -- alasan penolakan
  dibuat datetime NOT NULL,
  selesai_pada datetime DEFAULT NULL,
  petugas_id int DEFAULT NULL,                      -- perangkat yang memproses
  PRIMARY KEY (id),
  UNIQUE KEY uq_kode (kode_verifikasi),
  FOREIGN KEY (pemohon_id) REFERENCES warga(id) ON DELETE CASCADE,
  FOREIGN KEY (subjek_id) REFERENCES warga(id) ON DELETE CASCADE,
  FOREIGN KEY (petugas_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE agenda_surat (                         -- buku agenda surat keluar desa (terisi otomatis saat surat selesai)
  id int NOT NULL AUTO_INCREMENT,
  tahun smallint NOT NULL,
  no_agenda int NOT NULL,                           -- nomor urut per tahun
  surat_id int NOT NULL,
  tanggal date NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_agenda (tahun, no_agenda),
  UNIQUE KEY uq_surat (surat_id),
  FOREIGN KEY (surat_id) REFERENCES surat(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengumuman (
  id int NOT NULL AUTO_INCREMENT,
  judul varchar(100) NOT NULL,
  isipengumuman varchar(255) NOT NULL,
  waktu datetime NOT NULL,
  kategori varchar(30) NOT NULL DEFAULT 'Info',
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================ DATA AWAL ============================

INSERT INTO users (id,`user`,pass,role,nama) VALUES
(1,'admin','$2y$10$z/Y04snp7teXebCxU7m6R.m63SeakcMFDbenFiTIijW8.SQwTkqeW','admin','Administrator Desa'),
(2,'sekdes','$2y$10$bAIxlVWKTCgh4njn2T97o.xleeQV/KOUQTGUja75JLnyJFZJhlYYu','perangkat','Sekretaris Desa Pangawaren'),
(3,'kaur','$2y$10$dzzoNfQpXj32lH88YpbCf.vozy37JMjLU86ccvLKvcnAyzwSt/AgS','perangkat','Kaur Pelayanan Desa Pangawaren'),
(4,'3301015204750001','$2y$10$8hMuMezsQGeBnNI6l7pIPe1Q27GgHgPTwTPjPARiHhATFBZvCIX2u','warga','Siti Rahayu'),
(5,'3301010311800004','$2y$10$KsL9VZ.1WkCHfOlMV33/DO1Ejwi6U2rzUos.Mj6Oon6Kogdn5LSiq','warga','Ahmad Fauzi'),
(6,'3301017001950006','$2y$10$ovIDUetAQVfsFuCsKpH4d.zPCorb/WyjKzv.invIFu/yAE56ZOQWi','warga','Rina Marlina'),
(7,'3301010909700007','$2y$10$/vmRmtZoT6ZcgOacabiopePQ.4LIYKTeYrtIgQh5WWb67Rw8Mrify','warga','Joko Prasetyo');

INSERT INTO warga (id,user_id,nik,no_kk,nama,jk,tempat_lahir,tgl_lahir,agama,status_kawin,pekerjaan,alamat,rt,rw,hp) VALUES
(1,4,'3301015204750001','3301011010100001','Siti Rahayu','P','Cilacap','1975-04-12','Islam','Kawin','Ibu rumah tangga','Dusun 1','01','01','081200000001'),
(2,NULL,'3301012008010002','3301011010100001','Dimas Pratama','L','Cilacap','2001-08-20','Islam','Belum Kawin','Mahasiswa','Dusun 1','01','01','081200000011'),
(3,NULL,'3301015402240003','3301011010100001','Aisyah Putri','P','Cilacap','2024-02-14','Islam','Belum Kawin','-','Dusun 1','01','01',NULL),
(4,5,'3301010311800004','3301011010100002','Ahmad Fauzi','L','Cilacap','1980-11-03','Islam','Kawin','Wiraswasta','Dusun 2','02','01','081200000002'),
(5,NULL,'3301016506830005','3301011010100002','Nur Aini','P','Banyumas','1983-06-25','Islam','Kawin','Penjahit','Dusun 2','02','01','081200000012'),
(6,6,'3301017001950006','3301011010100003','Rina Marlina','P','Cilacap','1995-01-30','Islam','Belum Kawin','Guru honorer','Dusun 3','03','02','081200000003'),
(7,7,'3301010909700007','3301011010100004','Joko Prasetyo','L','Purwokerto','1970-09-09','Islam','Kawin','Petani','Dusun 3','04','02','081200000004'),
(8,NULL,'3301014112020008','3301011010100004','Wulan Sari','P','Cilacap','2002-12-01','Islam','Belum Kawin','Mahasiswa','Dusun 3','04','02',NULL);

INSERT INTO surat (id,pemohon_id,subjek_id,jenis,keperluan,detail,tgl_kejadian,status,nomor,kode_verifikasi,catatan,dibuat,selesai_pada,petugas_id) VALUES
(1,1,1,'capil_ktp','KTP-el rusak, perlu perekaman ulang',NULL,NULL,'Selesai','001/PKT/PGW/XII/2026','a1b2c3d4e5f60718',NULL,DATE_SUB(NOW(),INTERVAL 5 DAY),DATE_SUB(NOW(),INTERVAL 4 DAY),2),
(2,1,3,'capil_akta_lahir','Akta bayi, lahir 14 Februari 2024',NULL,NULL,'Diproses',NULL,NULL,NULL,DATE_SUB(NOW(),INTERVAL 1 DAY),NULL,2),
(3,1,2,'kua_nikah','Pengantar nikah model N1','Putri Maharani',DATE_ADD(CURDATE(),INTERVAL 60 DAY),'Diajukan',NULL,NULL,NULL,DATE_SUB(NOW(),INTERVAL 3 HOUR),NULL,NULL),
(4,6,6,'dinsos_pbi','Pengajuan peserta PBI JKN karena belum memiliki BPJS',NULL,NULL,'Diajukan',NULL,NULL,NULL,DATE_SUB(NOW(),INTERVAL 1 HOUR),NULL,NULL),
(5,7,7,'capil_kk','Penambahan anggota keluarga',NULL,NULL,'Ditolak',NULL,NULL,'Dokumen pendukung belum lengkap. Mohon bawa buku nikah dan KK asli ke balai desa.',DATE_SUB(NOW(),INTERVAL 2 DAY),DATE_SUB(NOW(),INTERVAL 2 DAY),3),
(6,4,4,'bank_usaha','Warung Makan Sederhana (kuliner), berdiri sejak 2020',NULL,NULL,'Diajukan',NULL,NULL,NULL,DATE_SUB(NOW(),INTERVAL 5 HOUR),NULL,NULL),
(7,4,5,'polisi_skck','Melamar pekerjaan',NULL,NULL,'Diproses',NULL,NULL,NULL,DATE_SUB(NOW(),INTERVAL 20 HOUR),NULL,2),
(8,1,1,'polisi_kehilangan','Hilang saat berbelanja di pasar, tidak diketahui jatuh di mana','KTP-el dan kartu ATM',DATE_SUB(CURDATE(),INTERVAL 6 DAY),'Selesai','002/PKH/PGW/XII/2026','0f9e8d7c6b5a4321',NULL,DATE_SUB(NOW(),INTERVAL 3 DAY),DATE_SUB(NOW(),INTERVAL 3 DAY),2);

-- surat yang SELESAI otomatis masuk buku agenda desa
INSERT INTO agenda_surat (tahun,no_agenda,surat_id,tanggal) VALUES
(YEAR(CURDATE()),1,1,DATE(DATE_SUB(NOW(),INTERVAL 4 DAY))),
(YEAR(CURDATE()),2,8,DATE(DATE_SUB(NOW(),INTERVAL 3 DAY)));

INSERT INTO pengumuman (judul,isipengumuman,waktu,kategori) VALUES
('Jam pelayanan kantor desa','Senin sampai Jumat pukul 08.00 sampai 16.00 WIB. Sabtu dan Minggu tutup.',NOW(),'Layanan'),
('Syarat pengantar nikah (KUA)','Bawa KTP, KK, pas foto 2x3 dan akta cerai bagi yang pernah menikah. Pengajuan awal bisa lewat aplikasi ini.',DATE_SUB(NOW(),INTERVAL 1 DAY),'Layanan'),
('Surat resmi kini memakai barcode','Surat yang sudah selesai memuat kode QR tanda tangan. Scan kode untuk memeriksa keaslian surat.',DATE_SUB(NOW(),INTERVAL 2 DAY),'Info'),
('Kerja bakti bersih desa','Minggu pagi pukul 06.30, seluruh warga diharapkan hadir membawa peralatan kebersihan.',DATE_SUB(NOW(),INTERVAL 3 DAY),'Kegiatan');

SET FOREIGN_KEY_CHECKS = 1;
