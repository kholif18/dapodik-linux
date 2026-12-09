<?php
error_reporting(E_PARSE);
session_start();
$syncKey = defined('SYNC') ? SYNC : 'SYNC';
$syncSession = isset($_SESSION[$syncKey]) && is_array($_SESSION[$syncKey]) ? $_SESSION[$syncKey] : array();

// Proses sinkronisasi berjalan lama dan menulis session berkali-kali per detik;
// pembacaan lewat mekanisme session PHP bawaan bisa basi (request polling ini terus
// mendapat data lama walau proses utama sudah lanjut). Sync menulis salinan progres
// ke file kecil terpisah (lihat SyncLogger::snapshotProgress()) yang lebih andal
// untuk dibaca lintas proses, jadi utamakan itu bila tersedia dan lebih baru.
$progressFile = 'log/progress/progress_' . session_id() . '.json';
if (session_id() && file_exists($progressFile)) {
	$rawJson = @file_get_contents($progressFile);
	$fileData = $rawJson !== false ? json_decode($rawJson, true) : null;
	if (is_array($fileData)) {
		$syncSession = $fileData;
	}
}

$msg = isset($syncSession['status']) ? (string)$syncSession['status'] : '';

$rawOperation = isset($syncSession['operation']) ? (string)$syncSession['operation'] : '';
$rawPhase = isset($syncSession['current_phase']) ? (string)$syncSession['current_phase'] : '';
$rawTables = isset($syncSession['tables_progress']) && is_array($syncSession['tables_progress']) ? $syncSession['tables_progress'] : array();
$rawConflictSummary = isset($syncSession['conflict_summary']) && is_array($syncSession['conflict_summary']) ? $syncSession['conflict_summary'] : array();

$tables = array();
foreach ($rawTables as $tableKey => $tableInfo) {
	if (!is_array($tableInfo)) {
		continue;
	}
	$tableName = isset($tableInfo['name']) && $tableInfo['name'] !== '' ? (string)$tableInfo['name'] : (string)$tableKey;
	$tableCount = isset($tableInfo['count']) ? (int)$tableInfo['count'] : 0;
	$tableStatus = isset($tableInfo['status']) ? strtolower(trim((string)$tableInfo['status'])) : 'active';
	if ($tableStatus !== 'done') {
		$tableStatus = 'active';
	}

	$tables[] = array(
		'name' => $tableName,
		'count' => $tableCount,
		'status' => $tableStatus,
	);
}

$phase = strtolower(trim($rawPhase));
if (!in_array($phase, array('sent', 'received', 'reference', 'conflict'), true)) {
	$phase = '';
}

if ($phase === '' && $msg !== '') {
	$msgLower = strtolower($msg);
	if (strpos($msgLower, 'referensi') !== false) {
		$phase = 'reference';
	} elseif (strpos($msgLower, 'tarik data') !== false || strpos($msgLower, 'dari server') !== false || strpos($msgLower, 'mengambil data') !== false) {
		$phase = 'received';
	} elseif (strpos($msgLower, 'sinkronisasi') !== false || strpos($msgLower, 'kirim') !== false) {
		$phase = 'sent';
	} elseif (strpos($msgLower, 'konflik') !== false) {
		$phase = 'conflict';
	}

	if (strpos($msgLower, 'postgres8 error') !== false || strpos($msgLower, 'postgres8 error') !== false) {
		$msg = 'conflict';
	}
}

$response = array(
	'message' => $msg,
	'operation' => $rawOperation,
	'current_phase' => $phase,
	'tables' => $tables,
	'conflict_summary' => array(
		'count' => isset($rawConflictSummary['count']) ? (int)$rawConflictSummary['count'] : 0,
		'resolved' => isset($rawConflictSummary['resolved']) ? (int)$rawConflictSummary['resolved'] : 0,
		'unresolved' => isset($rawConflictSummary['unresolved']) ? (int)$rawConflictSummary['unresolved'] : 0,
		'items' => isset($rawConflictSummary['items']) && is_array($rawConflictSummary['items']) ? $rawConflictSummary['items'] : array(),
		'tables' => isset($rawConflictSummary['tables']) && is_array($rawConflictSummary['tables']) ? array_values($rawConflictSummary['tables']) : array(),
	),
);

header('Content-Type: application/json; charset=utf-8');

if ($msg == 'stop') {
	if (!empty($response['tables']) && is_array($response['tables'])) {
		foreach ($response['tables'] as $idx => $tableItem) {
			$response['tables'][$idx]['status'] = 'done';
		}
	}
	$response['message'] = '';
	$response['stop'] = true;
	unset($_SESSION[$syncKey]['status']);
	// Jangan hapus file snapshot di sini -- halaman hasil (?act=selesai) yang akan
	// dibuka browser setelah ini masih perlu membacanya untuk menampilkan pesan dan
	// rekap tabulasi akhir yang benar. index.php yang membersihkannya setelah dipakai.
}

echo json_encode($response);
?>
