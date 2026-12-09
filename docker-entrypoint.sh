#!/bin/bash
set -e

# Aplikasi synch_dikdas menghitung lokasi install.ini dari DOCUMENT_ROOT:
#   DOCUMENT_ROOT=/var/www/html/dataweb/synch_dikdas -> /var/www/config/install.ini
# Simpan symlink ini agar tetap ada setiap container dibuat ulang.
ln -sfn /var/www/html/config /var/www/config

# Direktori log aplikasi sync harus dapat ditulis oleh user Apache (www-data).
mkdir -p /var/www/html/dataweb/synch_dikdas/prefill/log
chmod 777 /var/www/html/dataweb/synch_dikdas/prefill/log

# mod_sied.so dibutuhkan oleh aplikasi sync. Salin dari sumber bila belum ada.
mkdir -p /var/www/html/webserver/modules
if [ ! -f /var/www/html/webserver/modules/mod_sied.so ]; then
    cp /var/www/html/dataweb/apps/src/DataDikdas/tmp/mod_sied.so \
       /var/www/html/webserver/modules/mod_sied.so 2>/dev/null || true
fi

# Berkas kontrol anti-tamper database (database/global/*) menyimpan
# filemtime berkas konfigurasi dalam bentuk token terenkripsi. Setelah
# patch/overlay atau checkout ulang, mtime berubah dan aplikasi menolak
# berjalan ("pengaturan database telah dimodifikasi secara ilegal").
# Buat ulang token dari mtime yang benar-benar terpasang setiap start.
php /var/www/html/config/generate_control_files.php \
    || echo "PERINGATAN: gagal membuat berkas kontrol database" >&2

# Aplikasi Dapodik memakai dua port PostgreSQL yang berbeda:
#   - 5432 / 5433 : sesuai konfigurasi (path.ini, install.ini, Propel)
#   - 54532       : port bawaan Windows yang di-hardcode di dalam kode
#                   aplikasi (lihat $defDbPort pada app/config/checkport.php)
# Ketiganya diteruskan ke service `db` pada jaringan compose.
socat TCP-LISTEN:5432,fork,reuseaddr TCP:db:5432 &
socat TCP-LISTEN:5433,fork,reuseaddr TCP:db:5432 &
socat TCP-LISTEN:54532,fork,reuseaddr TCP:db:5432 &

# Execute original Apache command
exec apache2-foreground
