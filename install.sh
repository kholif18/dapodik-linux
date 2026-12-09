#!/bin/bash
set -euo pipefail

SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" &> /dev/null && pwd )"
cd "$SCRIPT_DIR"

echo "======================================================"
echo "      Setup & Install Dapodik 2027 di GNU/Linux       "
echo "======================================================"

echo "[1/5] Membangun image Docker..."
docker compose build

echo "[2/5] Menjalankan container Dapodik..."
docker compose up -d

echo "[3/5] Menunggu database PostgreSQL siap..."
until docker exec dapodik_db pg_isready -U postgres > /dev/null 2>&1; do
    sleep 2
    echo "      Menunggu PostgreSQL..."
done

# ---------------------------------------------------------------------------
# [4/5] Berkas konfigurasi yang dibaca aplikasi pada setiap request.
#       Aplikasi mencari app/../tmp/install.ini; tanpa berkas ini ia
#       melaporkan "this is not config file" dan menjalankan routine
#       pembuatan skema ulang pada setiap request.
# ---------------------------------------------------------------------------
echo "[4/5] Menyelaraskan install.ini aplikasi..."
mkdir -p app/dataweb/apps/tmp
cp app/config/install.ini app/dataweb/apps/tmp/install.ini
echo "      app/config/install.ini -> app/dataweb/apps/tmp/install.ini"

# Berkas kontrol anti-tamper (database/global/*) berisi filemtime berkas
# konfigurasi. Dibuat ulang dari mtime terpasang agar overlay patch tidak
# memicu peringatan "pengaturan database telah dimodifikasi secara ilegal".
echo "      membuat berkas kontrol anti-tamper database..."
docker exec dapodik_web php /var/www/html/config/generate_control_files.php

# ---------------------------------------------------------------------------
# [5/5] Konfigurasi database.
#       pendataan diimpor otomatis oleh image postgres saat volume pertama
#       kali dibuat (lihat docker-entrypoint-initdb.d). Di sini hanya
#       database aplikasi (dapodik_app) dan search_path yang diatur.
# ---------------------------------------------------------------------------
echo "[5/5] Konfigurasi database (dapodik_app & search_path)..."

if docker exec dapodik_db psql -U postgres -tc \
        "SELECT 1 FROM pg_database WHERE datname = 'dapodik_app'" | grep -q 1; then
    echo "      database dapodik_app sudah ada — impor dilewati"
else
    echo "      membuat database dapodik_app..."
    docker exec dapodik_db psql -U postgres -c \
        "CREATE DATABASE dapodik_app OWNER postgres;" > /dev/null
    echo "      mengimpor app/temp/dapodik_app.sql..."
    docker exec -i dapodik_db psql -U postgres -d dapodik_app \
        < app/temp/dapodik_app.sql > /dev/null
fi

echo "      mengatur search_path..."
docker exec dapodik_db psql -U postgres -d pendataan -c \
    "ALTER DATABASE pendataan SET search_path TO man_akses, public, blob, audit, nilai;
     ALTER USER postgres SET search_path TO man_akses, public, blob, audit, nilai;" \
    > /dev/null

echo ""
echo "======================================================"
echo "    BERHASIL! Dapodik 2027 Siap Digunakan.            "
echo "    Buka Browser: http://localhost:5774              "
echo "======================================================"
