<?php
/**
 * SyncLogger Trait
 * Logging and progress tracking for synchronization
 */

trait SyncLogger {
	/**
	 * Log synchronization message
	 */
	protected function logSync($message) {
		// Clean up message
		$message = str_replace('[microsoft][sql native client][sql server]incorrect syntax near ', 'Perubahan data ', $message);
		$message = str_replace('_', ' ', $message);
		
		$timestamp = date('Y-m-d H:i:s');
		$chr13 = chr(13) . chr(10);
		$logMessage = "[$timestamp] $message$chr13";
		
		// Log to file
		$dir = 'log/';
		if(!file_exists($dir)) {
			mkdir($dir);
		}
		
		$fp = fopen($dir . LOG_FILE, 'a+');
		fwrite($fp, $logMessage);
		fclose($fp);
	}
	
	/**
	 * Tulis snapshot ringkas $_SESSION[SYNC] ke file terpisah (di luar penyimpanan
	 * session PHP bawaan). Proses sinkronisasi berjalan lama dan menulis session
	 * berkali-kali per detik; pada praktiknya polling ajax.php bisa terus membaca
	 * versi lama (basi) walau proses utama terus menulis session yang baru. File
	 * kecil ini dibaca langsung oleh ajax.php sehingga info progres tidak
	 * bergantung pada mekanisme locking/penyimpanan session bawaan PHP.
	 */
	protected function snapshotProgress() {
		$sid = session_id();
		if (!$sid) {
			return;
		}
		$dir = 'log/progress/';
		if (!file_exists($dir)) {
			@mkdir($dir);
		}
		
		$tmpFiles = glob(rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '*.tmp');

		foreach ($tmpFiles as $file) {
			if (is_file($file)) {
				unlink($file);
			}
		}

		$data = isset($_SESSION[SYNC]) && is_array($_SESSION[SYNC]) ? $_SESSION[SYNC] : array();
		// Ikut sertakan pesan hasil akhir dari $_SESSION[LOGIN] (diisi oleh lastMessage()
		// di epilog()) supaya halaman hasil (?act=selesai) juga bisa membaca pesan yang
		// benar-benar terbaru lewat file ini, bukan lewat session PHP bawaan yang terbukti
		// bisa basi saat dibaca dari proses/request lain.
		$data['_login_message'] = isset($_SESSION[LOGIN]['message']) ? $_SESSION[LOGIN]['message'] : '';
		$json = json_encode($data);
		if ($json === false) {
			return;
		}
		$file = $dir . 'progress_' . $sid . '.json';
		$tmp = $file . '.' . uniqid('', true) . '.tmp';
		if (@file_put_contents($tmp, $json) !== false) {
			@rename($tmp, $file);
		} else {
			@unlink($tmp);
		}
	}

	/**
	 * Update progress status with per-table tracking
	 */
	protected function statusProgress($status) {
		@header_remove('Set-Cookie');
		@session_start();
		$this->logSync($status);
		$_SESSION[SYNC]['status'] = $status;
		$_SESSION[SYNC]['last_message'] = $status;

		if (!isset($_SESSION[SYNC]['tables_progress']) || !is_array($_SESSION[SYNC]['tables_progress'])) {
			$_SESSION[SYNC]['tables_progress'] = array();
		}

		// Detect operation type from message
		if (stripos($status, 'tarik data') !== false) {
			$_SESSION[SYNC]['operation'] = 'Tarik Data';
		} elseif (stripos($status, 'sinkronisasi') !== false) {
			$_SESSION[SYNC]['operation'] = 'Sinkronisasi';
		} elseif (stripos($status, 'registrasi') !== false) {
			$_SESSION[SYNC]['operation'] = 'Registrasi';
		}

		$tableName = '';
		$count = 0;

		// Pattern 1: "Mengambil data >> [TableName N]" (offset chunk di dalam kurung)
		if (preg_match('/\[(.+?)\s+(\d+)\]/', $status, $m)) {
			$tableName = trim($m[1]);
			$count = (int)$m[2];
		}

		// Pattern 1b: "Mengambil data.. N% [TableName]" (tanpa angka offset di dalam kurung,
		// bentuk paling umum untuk setiap tabel referensi/data yang diambil satu per satu).
		// Angka N% di sini adalah progres keseluruhan, bukan jumlah baris tabel ini, jadi
		// tidak dipakai untuk mengisi 'count' agar tidak menampilkan jumlah data yang salah.
		if ($tableName === '' && preg_match('/\[(.+?)\]/', $status, $mAlt)) {
			$candidate = trim($mAlt[1]);
			if ($candidate !== '') {
				$tableName = $candidate;
			}
		}

		// Pattern 2: "Mengecek data <Table Alias>" (umum pada fase kirim)
		if ($tableName === '' && preg_match('/^Mengecek\s+data\s+(.+)$/i', trim($status), $m2)) {
			$candidate = trim($m2[1]);
			$candidateLower = strtolower($candidate);
			if (
				$candidateLower !== '' &&
				strpos($candidateLower, 'dari server') === false &&
				strpos($candidateLower, 'referensi') === false
			) {
				$tableName = ucwords($candidateLower);
			}
		}

		if ($tableName !== '') {
			// Mark previously active table as done when a new one starts
			foreach ($_SESSION[SYNC]['tables_progress'] as $k => &$t) {
				if (isset($t['status']) && $t['status'] === 'active' && $k !== $tableName) {
					$t['status'] = 'done';
				}
			}
			unset($t);

			$existingCount = isset($_SESSION[SYNC]['tables_progress'][$tableName]['count'])
				? (int)$_SESSION[SYNC]['tables_progress'][$tableName]['count']
				: 0;

			$_SESSION[SYNC]['tables_progress'][$tableName] = array(
				'name'   => $tableName,
				'count'  => ($count > 0 ? $count : $existingCount),
				'status' => 'active',
			);
		}

		$this->snapshotProgress();
		session_write_close();
	}

	/**
	 * Reset per-table progress tracking (call at start of each sync)
	 */
	protected function resetTableProgress() {
		@header_remove('Set-Cookie');
		@session_start();
		$_SESSION[SYNC]['tables_progress'] = array();
		$_SESSION[SYNC]['conflict_summary'] = array();
		$_SESSION[SYNC]['operation'] = '';
		$_SESSION[SYNC]['current_phase'] = '';
		$_SESSION[SYNC]['conflict_summary'] = array(
			'count' => 0,
			'resolved' => 0,
			'unresolved' => 0,
			'tables' => array(),
			'items' => array(),
			'updated_at' => date('Y-m-d H:i:s'),
		);
		$this->snapshotProgress();
		session_write_close();
	}

	/**
	 * Set current sync phase (sent / received / reference)
	 */
	protected function setPhase($phase) {
		@header_remove('Set-Cookie');
		@session_start();
		$_SESSION[SYNC]['current_phase'] = $phase;
		$_SESSION[SYNC]['tables_progress'] = array();
		$this->snapshotProgress();
		session_write_close();
	}

	/**
	 * Store conflict summary for final UI and log tracking
	 */
	public function getConflictSummary() {
		@header_remove('Set-Cookie');
		@session_start();
		$summary = isset($_SESSION[SYNC]['conflict_summary']) && is_array($_SESSION[SYNC]['conflict_summary'])
			? $_SESSION[SYNC]['conflict_summary']
			: array();
		if (empty($summary)) {
			$summary = array(
				'count' => 0,
				'resolved' => 0,
				'unresolved' => 0,
				'tables' => array(),
				'items' => array(),
				'updated_at' => '',
			);
		}
		session_write_close();

		return $summary;
	}

	/**
	 * Track a conflict event so the sync can continue and show a final summary
	 */
	protected function recordConflictSummary($table, $identifier, $message, $resolved = false, $schema = 'public') {
		// Tabel instalasi hanya menyimpan info perangkat/link aktif, bukan data transaksional
		// sekolah, jadi tidak relevan ditampilkan sebagai konflik data ke pengguna.
		$tableBareName = strtolower(trim(str_replace(array('public.', 'dbo.'), '', (string)$table)));
		if ($tableBareName === 'instalasi') {
			return;
		}

		@header_remove('Set-Cookie');
		@session_start();

		if (!isset($_SESSION[SYNC]['conflict_summary']) || !is_array($_SESSION[SYNC]['conflict_summary'])) {
			$_SESSION[SYNC]['conflict_summary'] = array(
				'count' => 0,
				'resolved' => 0,
				'unresolved' => 0,
				'tables' => array(),
				'items' => array(),
				'updated_at' => date('Y-m-d H:i:s'),
			);
		}

		$summary =& $_SESSION[SYNC]['conflict_summary'];
		$tableLabel = ucwords(str_replace('_', ' ', (string)$table));
		$cleanMessage = trim(preg_replace('/\s+/', ' ', strip_tags((string)$message)));
		if (strlen($cleanMessage) > 180) {
			$cleanMessage = substr($cleanMessage, 0, 177) . '...';
		}
		if ($cleanMessage === '') {
			$cleanMessage = 'Terjadi konflik data';
		}

		$summary['count'] = isset($summary['count']) ? ((int)$summary['count'] + 1) : 1;
		if ($resolved) {
			$summary['resolved'] = isset($summary['resolved']) ? ((int)$summary['resolved'] + 1) : 1;
		} else {
			$summary['unresolved'] = isset($summary['unresolved']) ? ((int)$summary['unresolved'] + 1) : 1;
		}

		if (!isset($summary['tables'][$table])) {
			$summary['tables'][$table] = array(
				'label' => $tableLabel,
				'count' => 0,
				'resolved' => 0,
				'unresolved' => 0,
			);
		}
		$summary['tables'][$table]['count']++;
		if ($resolved) {
			$summary['tables'][$table]['resolved']++;
		} else {
			$summary['tables'][$table]['unresolved']++;
		}

		$summary['items'][] = array(
			'table' => $table,
			'table_label' => $tableLabel,
			'schema' => $schema,
			'identifier' => trim((string)$identifier),
			'message' => $cleanMessage,
			'resolved' => $resolved ? 1 : 0,
		);
		if (count($summary['items']) > 8) {
			$summary['items'] = array_slice($summary['items'], -8);
		}
		$summary['updated_at'] = date('Y-m-d H:i:s');

		$stateLabel = $resolved ? 'ditangani otomatis' : 'perlu pengecekan';
		$this->logSync('KONFLIK ['.$stateLabel.'] '.$tableLabel.' | '.$identifier.' | '.$cleanMessage);

		$this->snapshotProgress();
		session_write_close();
	}
	
	/**
	 * Get last message
	 */
	function lastMessage($message, $ishalt=false){
		@header_remove('Set-Cookie');
		@session_start();
		$_SESSION[LOGIN]['message'] = $message;	
		$this->token = null;
		
		foreach (glob("c:/prefill_dapodik/*.*") as $filename) {
		@unlink($filename);
		}
		
		if($_REQUEST['act']=='registrasi'){
			$success = 1;
			$kode = 1;
			$message = 'Registrasi Berhasil';
			
			if($ishalt){
				$success = 0;
				$kode = 3;
				$message = $_SESSION[LOGIN]['message'];
			}
			echo $callBack = "callbacksync({
				'success' : $success,
				'kode' : $kode,
				'message': '$message'
			})";

		}
		
		if($_REQUEST['act']=='dataRapor'){
			$success = 1;
			$kode = 1;
			
			if($ishalt){
				$success = 0;
				$kode = 3;
			}
			echo $callBack = "Ext.data.JsonP.callbackrapor({
				'success' : $success,
				'kode' : $kode,
				'message': '$message'
			})";
		}

		session_write_close();
			
	}
	
	/**
	 * Send log file to server
	 */
	protected function sendLogFile() {
		if(file_exists('log/' . LOG_FILE)) {
			$logContent = file_get_contents('log/' . LOG_FILE);
			// Implementation for sending log to server
			// This would use curlSend() from SyncCommunication trait
			return true;
		}
		return false;
	}
}
