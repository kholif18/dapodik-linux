<?php

// Helper konfigurasi endpoint client untuk kebutuhan SYNC_CONFIG
function getDefaultSyncClientUrls() {
	return array(
		'ajax' => 'ajax.php',
		'register' => '?act=register',
		'tarikData' => '?act=tarikData',
		'syncALL' => '?act=syncALL',
		'selesai' => '?act=selesai',
		'prefill' => '?act=prefill',
		'sendToken' => '?act=sendtoken',
		'cekValidasi' => '?act=cekValidasi',
		'cekVersi' => 'cek_versi.php',
	);
}

// Menjamin semua key wajib tersedia; jika hilang/empty akan diisi default
function normalizeSyncClientUrls($urls) {
	$defaults = getDefaultSyncClientUrls();
	if (!is_array($urls)) {
		$urls = array();
	}

	foreach ($defaults as $key => $defaultValue) {
		if (!isset($urls[$key]) || trim((string)$urls[$key]) === '') {
			$urls[$key] = $defaultValue;
		}
	}

	return $urls;
}

// Override endpoint dari environment (JSON) untuk kebutuhan dev/staging tanpa ubah kode
function getSyncClientUrlOverridesFromEnvironment() {
	$raw = getenv('SYNC_CLIENT_URL_OVERRIDES_JSON');
	if ($raw === false || trim($raw) === '') {
		return array();
	}

	$decoded = json_decode($raw, true);
	if (json_last_error() !== JSON_ERROR_NONE) {
		error_log('SYNC_CLIENT_URL_OVERRIDES_JSON invalid JSON: '.json_last_error_msg());
		return array();
	}

	if (!is_array($decoded)) {
		error_log('SYNC_CLIENT_URL_OVERRIDES_JSON must decode to JSON object/array.');
		return array();
	}

	return $decoded;
}

function getSyncClientUrls() {
	$defaults = getDefaultSyncClientUrls();
	$overrides = getSyncClientUrlOverridesFromEnvironment();
	$merged = array_merge($defaults, $overrides);
	return normalizeSyncClientUrls($merged);
}
