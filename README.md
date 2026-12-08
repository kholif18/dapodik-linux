# Dapodik 2027 di GNU/Linux / Docker

Installer resmi `Dapodik_2027.exe` hanya tersedia untuk Windows dan menghasilkan
aplikasi **berbasis web**. Berkas installer telah dibongkar menjadi folder
`app/` (300 MB) lalu dijalankan di Linux memakai Docker, tanpa perlu Windows
maupun Wine.

Hasilnya: aplikasi web Dapodik 2027 berjalan penuh di server Linux.

---

## Cara Pakai

### 1. Instalasi pertama kali

```bash
cd dapodik        # folder tempat repo ini berada
./install.sh
```

Skrip akan:

1. Membangun image Docker (PHP 7.2 + Apache + ionCube Loader Linux).
2. Menjalankan container PostgreSQL dan web.
3. Menunggu PostgreSQL siap menerima koneksi.
4. Menyelaraskan `app/dataweb/apps/tmp/install.ini`.
5. Membuat database `dapodik_app` (bila belum ada) dan mengatur
   `search_path` PostgreSQL.

Impor database `pendataan` (±50 MB, 271 tabel) berjalan otomatis saat
container database pertama kali dinyalakan, lewat skrip di
`/docker-entrypoint-initdb.d`.

### 2. Mengakses aplikasi

Buka peramban: **<http://localhost:5774>**

### 3. Menjalankan / menghentikan

```bash
./start.sh    # nyalakan
./stop.sh     # matikan (data tetap tersimpan di named volume)
```

### 4. Instalasi ulang dari nol (menghapus semua data)

```bash
docker-compose down -v
./install.sh
```

---

## Arsitektur

| Komponen | Image | Keterangan |
|---|---|---|
| `dapodik_web` | `dapodik-web` (build dari `Dockerfile`) | `php:7.2-apache` + ionCube Loader 7.2 Linux |
| `dapodik_db` | `postgres:11-alpine` | Menampung `pendataan` dan `dapodik_app` |

| Port host | Tujuan |
|---|---|
| **5774**, 5775 | Aplikasi web |
| **5432** | PostgreSQL (untuk admin: pgAdmin/dbeaver) |

Aplikasi di dalam container tidak bicara langsung ke service `db`. Container
web menjalankan **socat** yang meneruskan `127.0.0.1:5432`, `:5433`, dan
`:54532` ke `db:5432`. Lihat `docker-entrypoint.sh`.

### Dua database

| Database | Isi |
|---|---|
| `pendataan` | 271 tabel data utama (sekolah, PTK, peserta didik, ...) |
| `dapodik_app` | 10 tabel metadata aplikasi (`pengaturan`, `ws_*`, `bitter_table`, ...) |

---

## Penyesuaian yang diperlukan agar jalan di Linux

Bagian-bagian berikut hanya bisa diketahui dengan membongkar installer.
Semuanya sudah dikerjakan di repo ini:

1. **ionCube Loader Linux** — seluruh file PHP aplikasi diproteksi ionCube,
   sehingga loader versi Linux untuk PHP 7.2 wajib dipasang (`Dockerfile`).
2. **Apache & PHP Linux** — binary bawaan installer (`app/webserver`,
   `app/php`) adalah versi Windows dan tidak dipakai. Container memakai
   `php:7.2-apache` dengan `DocumentRoot` di `app/dataweb/apps/web`.
3. **Port 54532** — kode aplikasi meng-hardcode port database Windows lama
   (`$defDbPort` di `app/config/checkport.php`). Diteruskan lewat socat.
4. **`app/config/install.ini`** — masih berisi placeholder `%dbPort%`,
   `%webPort%`, `%appRp%` karena installer Windows tidak pernah dijalankan.
   Sudah diisi dengan nilai sebenarnya.
5. **`app/dataweb/apps/tmp/install.ini`** — dibuat otomatis oleh `install.sh`
   dari `install.ini` di atas; dibaca aplikasi pada setiap request. Tanpa
   berkas ini aplikasi melaporkan `this is not config file`.
6. **Konfigurasi Propel** — `app/dataweb/apps/app/config/conf/pendataan-conf.php`
   di-hardcode menunjuk `host.docker.internal` dan `dbname=pendataan_54`
   (tidak ada di Linux). Berkas itu diganti wrapper yang membaca file asli
   (disimpan utuh sebagai `pendataan-conf.orig.php`) lalu menyesuaikan
   host/port/nama database.
7. **Role `dapodik_user`** — dump `pendataan.sql` diakhiri ratusan pernyataan
   `GRANT ... TO dapodik_user`. Tanpa peran ini impor berhenti di tengah.
   Dibuat oleh `app/temp/00-create-dapodik-user.sql` sebelum dump diimpor.

---

## Perilaku yang diketahui (bukan bug porting)

- Setiap request menampilkan **8 pesan ERROR** di log PostgreSQL
  (`CREATE SCHEMA ref`, `CREATE TABLE public.pesan`, dst. sudah ada).
  Ini routine "pastikan skema ada" milik aplikasi yang dijalankan tanpa
  syarat pada setiap request — perilaku yang sama juga terjadi di Windows.
  Tidak memengaruhi fungsi aplikasi.
- Aplikasi menjalankan `ALTER USER postgres WITH PASSWORD ...` pada setiap
  request. Tidak berpengaruh karena container memakai autentikasi `trust`
  (`POSTGRES_HOST_AUTH_METHOD`).

### Temuan keamanan: SQL injection pada `customrest/ceksekolah`

Saat pengujian ditemukan bahwa endpoint `customrest/ceksekolah` menyisipkan
nilai `username` ke dalam SQL **tanpa escaping**:

```sql
... and lower(pengguna.username) = lower('<username>')
```

Akibatnya input yang memuat tanda kutip (mis. `username='`) menghasilkan
`PDOException: unterminated quoted string` yang tidak tertangkap, sehingga
muncul **HTTP 500**.

Status penanganan:

- **Bukan akibat porting Linux.** Query dibangun oleh kode aplikasi yang
  ter-encode ionCube; perilakunya identik di Windows.
- **Aplikasi tidak crash.** Silex menangkap exception dan menghasilkan
  halaman error 500; request berikutnya berjalan normal (terverifikasi
  lewat `tests/test_stabilitas.sh`).
- **Tidak ada data yang bocor dalam pengujian** karena dump bawaan berisi
  0 baris pada tabel `pengguna`.
- Perbaikan permanen memerlukan perubahan pada kode ter-encode, sehingga
  tidak dilakukan di repo ini. Jika diperlukan, mitigasi terbaik adalah
  membatasi endpoint ini di lapisan proxy.

---

## Pengujian

Dua skrip uji tersedia dan bisa dijalankan ulang kapan pun:

```bash
./tests/test_fungsional.sh    # 112 pemeriksaan: halaman, aset, API, sinkronisasi, error handling
./tests/test_stabilitas.sh    # beban: 300 sekuensial, 300 bersamaan, 190 API bersamaan
```

Keduanya membaca daftar endpoint dari sumber aplikasi, sehingga otomatis
mengikuti perubahan kode. Target bisa diubah lewat variabel `BASE`.

Hasil terakhir (8 Desember 2026):

| Uji | Hasil |
|---|---|
| Fungsional | **112 lulus, 0 gagal** |
| 300 request sekuensial | 0 gagal |
| 20 koneksi × 15 request bersamaan | 300/300 HTTP 200 |
| 100 request aset statis | 0 gagal |
| 38 endpoint API × 5 bersamaan | 190/190 sesuai harapan |
| Input berbahaya (35 kombinasi) | 0 crash |
| Pemeriksaan pasca-beban | HTTP 200 |

Kesehatan resource setelah pengujian beban: `dapodik_web` ±103 MB memori,
`dapodik_db` ±22 MB, tidak ada kebocoran proses Apache.

---

## Struktur folder

Isi repositori sesuai yang ter-commit di GitHub (7.753 berkas, 80 MB):

```
dapodik/
├── Dockerfile                    # php:7.2-apache + ionCube Loader Linux 7.2
├── docker-compose.yml            # layanan db (postgres:11) + web; port 5432, 5774, 5775
├── docker-entrypoint.sh          # socat 5432/5433/54532 -> db:5432
├── install.sh                    # build + jalankan + konfigurasi database (idempoten)
├── start.sh                      # nyalakan
├── stop.sh                       # hentikan
├── .dockerignore                 # kecualikan binary Windows dari build context
├── .gitignore                    # kecualikan installer & binary Windows dari git
├── README.md                     # dokumentasi lengkap (ini)
├── dapodik_linux_container_guide.md  # panduan singkat
├── tests/
│   ├── test_fungsional.sh        # 112 pemeriksaan fungsional
│   └── test_stabilitas.sh        # uji beban & ketahanan (725 request)
└── app/                          # hasil pembongkaran installer
    ├── config/                   # 8 berkas, 140 KB: install.ini, path.ini,
    │                             #   config.php, checkport.php, php.ini,
    │                             #   httpd.conf, postgresql.conf,
    │                             #   pendataan-conf.php
    ├── dataweb/                  # 7.726 berkas, 30 MB — inti aplikasi
    │   ├── apps/
    │   │   ├── web/              #   819 berkas — DocumentRoot (index.php,
    │   │   │                     #   main.html, aset CSS/JS/gambar)
    │   │   ├── src/              #   2.978 berkas — DataDikdas (Auth, Model, ...)
    │   │   ├── vendor/           #   3.621 berkas — Silex, Symfony, Propel, PHPExcel
    │   │   ├── app/              #   konfigurasi Propel (pendataan-conf.php
    │   │   │                     #   + berkas asli .orig.php)
    │   │   └── tmp/              #   install.ini — dibuat install.sh
    │   └── synch_dikdas/         # 300 berkas — modul sinkronisasi & prefill
    ├── temp/                     # 4 berkas, 50 MB
    │   ├── pendataan.sql         #   dump 271 tabel; diimpor otomatis saat
    │   │                         #   container db pertama dinyalakan
    │   ├── 00-create-dapodik-user.sql  # role dapodik_user, dijalankan lebih dulu
    │   ├── dapodik_app.sql       #   dump 8 tabel metadata aplikasi
    │   └── pass.txt
    ├── icon/logo_dapodik.ico
    ├── Readme.txt
    └── Uninstall.txt
```

### Berkas yang sengaja tidak ikut di-commit

`.gitignore` mengecualikan berikut agar repositori ringan dan tidak melanggar
batas GitHub (100 MiB per berkas):

| Berkas (lokal) | Ukuran | Alasan |
|---|---|---|
| `Dapodik_2027.exe` | 100 MB | installer asli, tidak dibutuhkan untuk berjalan |
| `app/php/` | 60 MB | PHP **Windows** — container memakai `php:7.2-apache` |
| `app/webserver/` | 31 MB | Apache **Windows** — container memakai Apache bawaan image |
| `app/pgsql/` | 21 MB | PostgreSQL **Windows** — container memakai `postgres:11-alpine` |
| `app/temp/vcredist_x86-2015.exe` | 14 MB | pustaka Visual C++ bawaan installer |
| `C$/` | 268 KB | artefak ekstraksi dengan nama path Windows |
| `*.log`, `mod_sied.so` | — | artefak runtime, dibuat ulang oleh aplikasi |

Akibatnya `app/` di mesin lokal berukuran **300 MB**, sedangkan yang ter-commit
hanya **80 MB**. Berkas-bers di atas tidak diperlukan untuk menjalankan
aplikasi di Linux — PHP, Apache, dan PostgreSQL versi Linux seluruhnya diambil
dari image Docker, sehingga clone dari GitHub sudah cukup untuk
`./install.sh`.
