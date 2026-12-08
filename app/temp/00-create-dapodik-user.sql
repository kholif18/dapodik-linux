-- Dijalankan otomatis oleh image postgres SEBELUM 01-pendataan.sql
-- (urutan alfabetis pada /docker-entrypoint-initdb.d).
--
-- Berkas dump app/temp/pendataan.sql diakhiri dengan ratusan pernyataan
-- GRANT ... TO dapodik_user. Tanpa peran ini, impor berhenti (ON_ERROR_STOP=1)
-- dan seluruh blok ACL tidak terpasang.
--
-- Peran dan sandi yang sama dibuat juga oleh skrip instalasi bawaan
-- aplikasi, lihat app/dataweb/apps/vendor/phpoffice/phpexcel/Classes/
-- PHPExcel/CachedObjectStorage/SQL.php.

CREATE ROLE dapodik_user WITH LOGIN PASSWORD '*AC67764462B6D4C373263062D60EDC6E462E674DOKEDEH*';
