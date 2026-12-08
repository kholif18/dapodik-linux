# Panduan Singkat — Dapodik 2027 di Linux

Penjelasan lengkap ada di [`README.md`](README.md). Ringkasnya:

```bash
cd dapodik              # folder tempat repo ini berada
./install.sh            # sekali saja: build image + jalankan + impor database
```

Lalu buka **<http://localhost:5774>**

```bash
./start.sh            # nyalakan kembali
./stop.sh             # matikan (data aman di named volume)
docker-compose down -v && ./install.sh   # instalasi ulang bersih
```

## Yang perlu diketahui

- Installer `Dapodik_2027.exe` hanya untuk Windows; isinya sudah dibongkar
  ke folder `app/` dan dijalankan memakai Docker (PHP 7.2 + ionCube Linux +
  PostgreSQL 11).
- Aplikasi memakai dua database di container `dapodik_db`: `pendataan`
  (271 tabel, data utama) dan `dapodik_app` (10 tabel metadata aplikasi).
- **Port yang dipakai di host:**

  | Port | Fungsi |
  |---|---|
  | 5774, 5775 | aplikasi web Dapodik |
  | 5432 | PostgreSQL — bisa diakses pgAdmin/dbeaver dari luar |

  Port 5432 wajib tersedia di host. Jika sudah dipakai layanan lain,
  ubah bagian `ports` pada `docker-compose.yml`, mis. `"5433:5432"`,
  lalu jalankan ulang `docker-compose up -d`. Di dalam container sendiri
  aplikasi selalu bicara ke `127.0.0.1:5432/:5433/:54532` dan diteruskan
  oleh socat ke service `db` (lihat `docker-entrypoint.sh`), jadi tidak
  perlu diubah.
- Log PostgreSQL akan selalu menampilkan 8 pesan ERROR per request
  (`CREATE SCHEMA ref` sudah ada, dst.). Itu perilaku bawaan aplikasi,
  bukan kesalahan porting, dan tidak memengaruhi fungsi.
- Ada temuan keamanan bawaan aplikasi (SQL injection pada
  `customrest/ceksekolah`) — detailnya di `README.md`.
- Pengujian bisa diulang kapan pun:

  ```bash
  ./tests/test_fungsional.sh    # 112 pemeriksaan fungsional
  ./tests/test_stabilitas.sh    # uji beban & ketahanan
  ```
