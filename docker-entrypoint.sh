#!/bin/bash
set -e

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
