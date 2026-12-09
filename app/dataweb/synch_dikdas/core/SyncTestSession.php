<?php

// Optional override lokal (non-versioned): core/SyncTestSession.local.php
$syncTestLocalOverridePath = __DIR__.DIRECTORY_SEPARATOR.'SyncTestSession.local.php';
if (file_exists($syncTestLocalOverridePath)) {
	require_once($syncTestLocalOverridePath);
}

// Mengaktifkan mode test session hanya pada mode dev + env flag khusus
function isSyncTestSessionEnabled() {
	return (defined('DEV') && DEV == 1) && (defined('SYNC_ENABLE_TEST_SESSION') && SYNC_ENABLE_TEST_SESSION == 1);
}

// Warning non-fatal jika flag test dinyalakan di luar mode dev
function logSyncTestSessionModeWarnings() {
	$flagEnabled = (defined('SYNC_ENABLE_TEST_SESSION') && SYNC_ENABLE_TEST_SESSION == 1);
	$isDevMode = (defined('DEV') && DEV == 1);

	if ($flagEnabled && !$isDevMode) {
		error_log('SYNC_ENABLE_TEST_SESSION=1 ignored because DEV != 1');
	}
}

function getDefaultSyncTestSessionFixture() {
	return array(
		'sekolah_id' => '00000000-0000-0000-0000-000000000000',
		'pengguna_id' => '00000000-0000-0000-0000-000000000000',
		'kode_registrasi' => '000000000000000',
		'id_instalasi' => '00000000-0000-0000-0000-000000000000',
		'username' => 'user@example.com',
	);
}

// Menjamin key fixture wajib selalu tersedia
function normalizeSyncTestSessionFixture($fixture) {
	$defaults = getDefaultSyncTestSessionFixture();
	if (!is_array($fixture)) {
		$fixture = array();
	}

	foreach ($defaults as $key => $defaultValue) {
		if (!isset($fixture[$key]) || trim((string)$fixture[$key]) === '') {
			$fixture[$key] = $defaultValue;
		}
	}

	return $fixture;
}

// Fixture data dummy untuk test session sinkronisasi (hanya dipakai saat mode test aktif)
function getSyncTestSessionFixture() {
	$fixture = getDefaultSyncTestSessionFixture();
	if (function_exists('getSyncTestSessionLocalFixture')) {
		$localFixture = getSyncTestSessionLocalFixture();
		if (is_array($localFixture)) {
			$fixture = array_merge($fixture, $localFixture);
		}
	}
	return normalizeSyncTestSessionFixture($fixture);
}
