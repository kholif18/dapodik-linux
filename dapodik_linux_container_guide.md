# Panduan Singkat — Dapodik 2027 di Linux

Penjelasan lengkap ada di [`README.md`](README.md). Ringkasnya:

```bash
cd /home/seira/Projects/dapodik
./install.sh          # sekali saja: build image + jalankan + impor database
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
- Database menempati port **5432** di host. Port itu sebelumnya dipakai
  container sisa proyek `ravaa-service` yang foldernya sudah dihapus
  (container yatim); container tersebut sudah dihentikan dan dihapus,
  datanya masih tersimpan di volume `ravaa-service_pgdata`.
- Aplikasi memakai dua database: `pendataan` (271 tabel) dan `dapodik_app`
  (10 tabel).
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
