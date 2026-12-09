<?php
/**
 * Regenerate berkas kontrol anti-tamper Dapodik.
 *
 * Aplikasi (Auth::checkDbConfig) membandingkan isi enam berkas di
 * database/global/<id> dengan filemtime berkas konfigurasi terkait.
 * Berkas kontrol harus berupa token hasil doEncryptWithKey(filemtime),
 * yaitu:  <Key::saveToAsciiSafeString()>=||=<Crypto::encrypt(filemtime, key)>
 *
 * Skrip ini membuat ulang token tersebut berdasarkan mtime berkas yang
 * benar-benar terpasang. Jalankan setiap kali container dimulai agar
 * overlay patch / checkout ulang tidak memicu peringatan
 * "pengaturan database telah dimodifikasi secara ilegal".
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$base = realpath(dirname(__DIR__));
if ($base === false) {
    fwrite(STDERR, "Tidak dapat menemukan direktori aplikasi.\n");
    exit(1);
}

$autoload = $base . '/dataweb/apps/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Autoloader tidak ditemukan: $autoload\n");
    exit(1);
}
require $autoload;

use Defuse\Crypto\Crypto;
use Defuse\Crypto\Key;

/**
 * id berkas kontrol => berkas yang mtime-nya diawasi
 * (urutan ini sesuai Auth::getDbConfig).
 */
$markers = [
    '11780' => $base . '/database/pg_hba.conf',
    '17354' => $base . '/database/postgresql.conf',
    '17313' => $base . '/dataweb/apps/vendor/propel/propel1/runtime/lib/connection/PropelPDO.php',
    '17355' => $base . '/dataweb/apps/vendor/propel/propel1/runtime/lib/Propel.php',
    '17356' => $base . '/dataweb/apps/vendor/propel/propel1/runtime/lib/adapter/DBAdapter.php',
    '17357' => $base . '/dataweb/apps/vendor/propel/propel1/runtime/lib/adapter/DBPostgres.php',
];

$globalDir = $base . '/database/global';
if (!is_dir($globalDir) && !mkdir($globalDir, 0775, true) && !is_dir($globalDir)) {
    fwrite(STDERR, "Tidak dapat membuat direktori: $globalDir\n");
    exit(1);
}

// Pada instalasi baru, folder database/ bisa belum berisi berkas konfigurasi
// PostgreSQL (di Windows dibuat oleh checkport.php). Berkas ini hanya diukur
// mtime-nya oleh checkDbConfig, jadi cukup dipastikan ada.
$dbDir = $base . '/database';
if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
    fwrite(STDERR, "Tidak dapat membuat direktori: $dbDir\n");
    exit(1);
}
if (!is_file($dbDir . '/pg_hba.conf')) {
    touch($dbDir . '/pg_hba.conf');
}
if (!is_file($dbDir . '/postgresql.conf')) {
    $template = $base . '/config/postgresql.conf';
    if (is_file($template)) {
        copy($template, $dbDir . '/postgresql.conf');
    } else {
        touch($dbDir . '/postgresql.conf');
    }
}

function writeAtomic(string $path, string $contents): void
{
    $tmp = $path . '.tmp.' . getmypid();
    if (file_put_contents($tmp, $contents) === false || !rename($tmp, $path)) {
        @unlink($tmp);
        throw new RuntimeException("Gagal menulis $path");
    }
}

$failed = 0;
foreach ($markers as $id => $file) {
    if (!is_file($file)) {
        fwrite(STDERR, "[$id] berkas tidak ditemukan: $file\n");
        $failed++;
        continue;
    }

    $mtime = (string) filemtime($file);
    $key = Key::createNewRandomKey();
    $token = $key->saveToAsciiSafeString() . '=||=' . Crypto::encrypt($mtime, $key);

    try {
        writeAtomic($globalDir . '/' . $id, $token);
        echo "[$id] mtime=$mtime -> " . basename($file) . "\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "[$id] " . $e->getMessage() . "\n");
        $failed++;
    }
}

// createDbConfig menyimpan mtime pg_hba.conf sebagai angka biasa di 11280.
if (is_file($markers['11780'])) {
    try {
        writeAtomic($globalDir . '/11280', (string) filemtime($markers['11780']));
    } catch (Throwable $e) {
        fwrite(STDERR, "[11280] " . $e->getMessage() . "\n");
        $failed++;
    }
}

exit($failed === 0 ? 0 : 1);
