<?php
/**
 * Konfigurasi koneksi database Dapodik untuk GNU/Linux / Docker.
 *
 * Berkas asli hasil build developer (terproteksi ionCube) TIDAK diubah dan
 * disimpan utuh sebagai `pendataan-conf.orig.php`. Berkas ini hanya membaca
 * konfigurasi asli lalu menyesuaikan host, port, dan nama database agar
 * sesuai lingkungan container.
 *
 * Template bawaan installer (lihat app/config/pendataan-conf.php):
 *   pgsql:dbname=pendataan;port=54532;host=localhost;user=postgres;password=
 *
 * Penyesuaian untuk container:
 *   - port 54532 -> 5432   (container web meneruskan 127.0.0.1:5432 ke
 *                           service `db` memakai socat, lihat docker-entrypoint.sh)
 *   - host localhost -> 127.0.0.1 (dipaksa IPv4 agar tidak jatuh ke ::1)
 *   - dbname pendataan_54 -> pendataan (nama database sesuai berkas dump
 *                           app/temp/pendataan.sql dan define('DBNAME', ...)
 *                           pada app/config/config.php)
 */

$originalFile = __DIR__ . '/pendataan-conf.orig.php';

if (!is_file($originalFile)) {
	// Gagal terbaca: kembalikan konfigurasi minimum supaya pesan error jelas.
	return array(
		'datasources' => array(
			'pendataan' => array('adapter' => 'pgsql'),
			'dapodik_app' => array('adapter' => 'pgsql'),
		),
		'default' => 'pendataan',
	);
}

$config = require $originalFile;

if (!is_array($config) || !isset($config['datasources']) || !is_array($config['datasources'])) {
	return $config;
}

// Urutan penting: port lama dulu, baru host, lalu nama database.
$find = array(
	'port=54532',
	'host=host.docker.internal,5432',
	'host=localhost',
	'dbname=pendataan_54',
);
$replace = array(
	'port=5432',
	'host=127.0.0.1',
	'host=127.0.0.1',
	'dbname=pendataan',
);

foreach ($config['datasources'] as $name => &$datasource) {
	if (!is_array($datasource) || !isset($datasource['connection']['dsn'])) {
		continue;
	}
	// user/password asli dipertahankan; hanya host/port/dbname yang disesuaikan.
	$datasource['connection']['dsn'] = str_replace($find, $replace, $datasource['connection']['dsn']);
}
unset($datasource);

return $config;
