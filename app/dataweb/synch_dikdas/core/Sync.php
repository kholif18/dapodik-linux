<?php

/**
 * Sync Class
 * Main synchronization class using modular trait architecture
 * 
 * NOTE: For full implementation, see sinkronisasi_monolithic_backup.php
 * This version uses traits to organize functionality:
 * - SyncDatabase: Database operations
 * - SyncCommunication: Server communication
 * - SyncLogger: Logging and progress tracking
 */

class Sync
{
	use SyncDatabase;
	use SyncCommunication;
	use SyncLogger {
		statusProgress as protected syncLoggerStatusProgress;
	}

	public $data;

	// Parameter default
	public $sekolah_id;
	public $dbAddr;
	public $pengguna_id;
	public $kode_registrasi;

	protected $conn;
	protected $username;
	protected $id_organisasi;
	protected $id_instalasi;
	protected $max_begin_sync;
	protected $total_sync_sucess;
	protected $iterasi_internal_error;
	protected $iterasi_timeout;
	protected $ssleep;
	protected $chunk_local;
	protected $chunk_server;
	protected $token = null;
	protected $schema_sync = array('public', 'nilai');
	protected $schema_sync_local = array('public', 'nilai', 'pustaka', 'man_akses');
	protected $begin_sync = null;
	protected $instalasi = null;
	protected $semester_aktif = null;

	// Crypto v2 (hasil handshake prolog; server lama tidak mengirim field ini)
	protected $crypto_v2 = false;
	protected $session_key_v2 = null;
	protected $sync_endpoint_v2 = null;
	protected $ip_client = null;
	protected $error_sql = 0;
	protected $id_instalasi_default = '897CB51B-85E3-431D-8015-AF7508DE2E2E';

	// Struktur
	protected $pkarr = array();
	protected $columns = array();
	protected $table_alias_arr = array();

	/**
	 * Constructor
	 */
	function __construct()
	{
		$this->conn = Factory::getConn();
		$this->username = isset($_SESSION[LOGIN]['username']) ? $_SESSION[LOGIN]['username'] : '';
	}
	/**
	 * Check Pengguna
	 * Verify user credentials
	 */
	private function checkpengguna()
	{
		$this->statusProgress("Mempersiapkan proses registrasi");
		$kode_registrasi_encode = $_REQUEST['kode_registrasi'];
		$this->username = $username = $_REQUEST['username'];
		$password = $_REQUEST['password'];

		$this->statusProgress("Mempersiapkan proses registrasi.");
		$files = glob('log/log_*'); // get all file names
		foreach ($files as $file) { // iterate files
			if (is_file($file))
				@unlink($file); // delete file
		}

		$this->statusProgress("Mempersiapkan proses registrasi..");
		if (!$kode_registrasi_encode or !$username or !$password) {
			$this->halt("Data harus lengkap !");
		}

		$kode_registrasi = $this->decodeKoreg($kode_registrasi_encode);

		$sekolah_id = $this->conn->GetOne("select sekolah_id from sekolah where kode_registrasi='$kode_registrasi'");

		if ($sekolah_id) {
			$this->id_instalasi = $this->conn->GetOne("select a.id_instalasi 
									from instalasi a join sync_log b on a.id_instalasi = b.id_instalasi 
									where b.alamat_ip like '%PREF%' and a.sekolah_id = '{$sekolah_id}'");
		}

		if ($this->id_instalasi) {
			$cek_data = $this->conn->GetOne("select 1 
			from instalasi 
			where id_instalasi = '{$this->id_instalasi}'");

			if ($cek_data) {
				$this->halt("Aplikasi sudah pernah diregistrasi.");
			}
		} else {
			$this->id_instalasi = $this->conn->GetOne("select uuid_generate_v4()");
		}

		$param = array(
			'username' => $username,
			'password' => $password,
			'kode_registrasi' => $kode_registrasi,
		);

		$result = $this->curlSendIterasi('check_pengguna', $param);
		$result = $result['data'];

		$result_yayasan_id = $result['yayasan_id'];
		$result_sekolah_id = $result['sekolah_id'];

		if (count($result['table_sync'])) {
			$this->conn->Execute("delete from table_sync_log");
			$this->conn->Execute("delete from ref.table_sync");
			foreach ($result['table_sync'] as $row) {
				$sql_insert = $this->insertSql("ref.table_sync", $row);
				$this->conn->Execute($sql_insert);
			}
		}
		if (count($result['table_yayasan'])) {
			foreach ($result['table_yayasan'] as $row) {
				$sql_insert = $this->insertupsertSql("yayasan", $row);
				$sql_update = " UPDATE yayasan SET website = website WHERE yayasan_id = '$result_yayasan_id' ";
				$query = "	WITH upsert AS ($sql_update RETURNING *) $sql_insert WHERE NOT EXISTS (SELECT * FROM upsert); ";
				$this->conn->Execute($query);
			}
		}
		if (count($result['table_sekolah'])) {
			foreach ($result['table_sekolah'] as $row) {
				$sql_insert = $this->insertupsertSql("sekolah", $row);
				$sql_update = " UPDATE sekolah SET nss = nss WHERE sekolah_id = '$result_sekolah_id' ";
				$query = "	WITH upsert AS ($sql_update RETURNING *) $sql_insert WHERE NOT EXISTS (SELECT * FROM upsert); ";
				$this->conn->Execute($query);
			}
		}

		$this->instalasi = $result['instalasi'];
		$this->pengguna_id = $result['pengguna_id'];
		$this->sekolah_id = $result['sekolah_id'];
		$this->kode_registrasi = $kode_registrasi;
	}

	function integrasi()
	{
		header_remove('Set-Cookie');
		session_start();

		$_SESSION[LOGIN]['integrasi'] = true;
		$sekolah_id = pg_escape_string($_REQUEST['sekolah_id']);
		$_SESSION[LOGIN]['kirim'] = $kirim = pg_escape_string($_REQUEST['kirim']);
		$_SESSION[LOGIN]['peran_id'] = $peran_id = pg_escape_string($_REQUEST['peran_id']);
		$rsSekolah = $this->conn->getRow("select * from sekolah where sekolah_id = '$sekolah_id'");
		if (isset($_REQUEST['pengguna_id'])) {
			$pengguna = pg_escape_string($_REQUEST['pengguna_id']);
		}

		$encode = strtoupper(base_convert($rsSekolah['kode_registrasi'], 10, 32));
		$kode_registrasi = base_convert($encode, 32, 10);
		$_SESSION[LOGIN]['isLogin'] = true;

		$rsPengguna = $this->conn->getRow("select * from man_akses.pengguna where pengguna_id = '$pengguna'");

		if ($rsSekolah['sekolah_id']) {
			if ($rsPengguna['pengguna_id'] != '') {
				//pengguna ada
				$_SESSION[LOGIN]['pengguna_id'] = $this->pengguna_id 	= $rsPengguna['pengguna_id'];
				$_SESSION[LOGIN]['username'] 		= $rsPengguna['username'];
				$_SESSION[LOGIN]['pengguna']		= $_SESSION[LOGIN]['username'];
				$_SESSION[LOGIN]['nama_pengguna'] 		= $rsPengguna['nama'];
				$_SESSION[LOGIN]['registrasi_pengguna'] = false;
				//pengguna tidak ada
			}

			$_SESSION[LOGIN]['sekolah_id'] = $this->sekolah_id 	= strtolower($rsSekolah['sekolah_id']);
			$_SESSION[LOGIN]['nama_sekolah'] 	= $rsSekolah['nama'];
			$_SESSION[LOGIN]['kode_registrasi'] = $this->kode_registrasi = $rsSekolah['kode_registrasi'];
			$_SESSION[LOGIN]['kode_registrasi_encode'] = $encode;
			$_SESSION[LOGIN]['id_instalasi'] = $this->id_instalasi = $this->conn->GetOne("select a.id_instalasi 
									from instalasi a join sync_log b on a.id_instalasi = b.id_instalasi 
									where b.alamat_ip like '%PREF%' and a.sekolah_id = '{$sekolah_id}' ");
			$kode_registrasi			= $rsSekolah['kode_registrasi'];
			$sekolah_id					= $rsSekolah['sekolah_id'];
		}
	}

	/**
	 * Registrasi
	 * User and school registration process
	 */
	function registrasi()
	{
		unset($_SESSION[SYNC]);
		$this->checkpengguna();

		$time_start = microtime(true);
		$this->statusProgress("Pegambilan data registrasi");

		##MAIN PROSES##
		$this->prolog(true);
		$this->schema_sync_local = array('pustaka', 'man_akses', 'public');

		$this->ref2local(true);
		$server2local = $this->server2local(false, true);

		$this->nilai2local(true);
		$this->epilog(true);

		##INFO##
		$time_end = microtime(true);
		$time_sync1 = $time_end - $time_start;
		$time_sync = " dalam waktu ";

		if ($time_sync1 > 3600) {
			$time_sync .= " " . round(($time_sync1 / 3600)) . " jam";
			$time_sync1 = fmod($time_sync1, 3600);
		}

		if ($time_sync1 > 60) {
			$time_sync .= " " . round(($time_sync1 / 60)) . " menit";
			$time_sync1 = fmod($time_sync1, 60);
		}

		if ($time_sync1 > 0) {
			$time_sync .= " " . round($time_sync1) . " detik";
		}

		header_remove('Set-Cookie');
		session_start();
		if ($time_sync1 > 0) {
			$_SESSION[SYNC]['time_sync'] = $time_sync;
		}

		$_SESSION[SYNC]['info_data']['server2local'] = $server2local;
		$message = str_replace('Sinkronisasi', 'Registrasi', $_SESSION[SYNC]['last_message']) . $time_sync . '.';

		$addmsg = '';
		if (isset($_SESSION[SYNC]['add_msg']) && count($_SESSION[SYNC]['add_msg'])) {
			$add_msg_arr = array_unique($_SESSION[SYNC]['add_msg']);
			$addmsg = "<br/>" . implode("<br/>", $add_msg_arr);
		}

		// if(DEBUG){
		// 	foreach($server2local as $table=>$data){
		// 		echo "<hr/><h1>$table</h1>";
		// 		echo "BERHASIL : ".($data['success']).", GAGAL :".($data['failed']);
		// 	}
		// 	echo "<br/>";
		// 	echo "<br/>";
		// }

	}

	/**
	 * Tarik Data
	 * Pull data from server
	 */
	function tarikData($sekolah_id, $kode_registrasi, $pengguna_id)
	{
		$this->sekolah_id = $sekolah_id;
		$this->kode_registrasi = $kode_registrasi;
		$this->pengguna_id = $pengguna_id;

		$time_start = microtime(true);

		header_remove('Set-Cookie');
		session_start();
		unset($_SESSION[SYNC]['is_end']);

		$this->prolog(false, true);
		$ret1['ref2local'] = $this->ref2local();
		$ret2['server2local'] = $this->server2local();
		$ret4['nilai2local'] = $this->nilai2local();
		$ret3['server2local'] = array_merge($ret2['server2local'], $ret4['nilai2local']);
		$this->epilog();

		$time_end = microtime(true);
		$time_sync1 = $time_end - $time_start;
		if ($time_sync1 > 60) {
			$time_sync = "Waktu Proses Tarik Data " . round(($time_sync1 / 60)) . " menit";
			$detik = (int) fmod($time_sync1, 60);
			if ($detik > 0) {
				$time_sync .= " $detik detik";
			}
		} else {
			$time_sync = "Waktu Proses Tarik Data " . round($time_sync1) . " detik";
		}

		header_remove('Set-Cookie');
		session_start();
		if ($time_sync1 > 0) {
			$_SESSION[SYNC]['time_sync'] = $time_sync;
		}
		// Catatan: JANGAN kosongkan $_SESSION[LOGIN]['message'] di sini -- epilog() di atas
		// sudah mengisinya lewat lastMessage() dengan pesan hasil akhir dari server (sukses/
		// gagal). Menimpanya dengan string kosong di sini membuang pesan yang seharusnya
		// ditampilkan di halaman hasil (?act=selesai).
		$_SESSION[SYNC]['info_data'] = array_merge($ret1, $ret3);
		$_SESSION[SYNC]['status'] = 'stop';
		$this->snapshotProgress();
		session_write_close();
	}

	/**
	 * Sinkronisasi
	 * Full synchronization process
	 */
	function sinkronisasi($sekolah_id, $kode_registrasi, $pengguna_id)
	{

		$this->sekolah_id = $sekolah_id;
		$this->kode_registrasi = $kode_registrasi;
		$this->pengguna_id = $pengguna_id;

		$time_start = microtime(true);

		header_remove('Set-Cookie');
		session_start();
		unset($_SESSION[SYNC]['is_end']);

		$this->prolog();


		$ret2['ref2local'] = $this->ref2local();
		$ret3['server2local'] = $this->server2local();
		$ret1['local2server'] = $this->local2server();
		$ret4['nilai2local'] = $this->nilai2local(false);
		$ret3['server2local'] = array_merge($ret3['server2local'], $ret4['nilai2local']);
		$this->epilog();

		$time_end = microtime(true);
		$time_sync1 = $time_end - $time_start;
		if ($time_sync1 > 60) {
			$time_sync = "Waktu sinkronisasi " . round(($time_sync1 / 60)) . " menit";
			$detik = (int) fmod($time_sync1, 60);
			if ($detik > 0) {
				$time_sync .= " $detik detik";
			}
		} else {
			$time_sync = "Waktu sinkronisasi " . round($time_sync1) . " detik";
		}

		header_remove('Set-Cookie');
		session_start();
		if ($time_sync1 > 0) {
			$_SESSION[SYNC]['time_sync'] = $time_sync;
		}
		#echo "<h1>Waktu sinkronisasi : $time_sync</h1>";
		$_SESSION[SYNC]['info_data'] = array_merge($ret1, $ret2, $ret3);
		$_SESSION[SYNC]['status'] = 'stop';
		$this->snapshotProgress();
		session_write_close();
	}


	/**
	 * Get token
	 */
	function token()
	{
		return $this->token;
	}

	function beginSync()
	{
		return $this->begin_sync;
	}

	function ip()
	{
		$ip_client = $this->ip_client;
		return ($ip_client) ? substr($ip_client, 0, 15) : '-';
	}

	function required($data = array(), $is_required = array())
	{
		foreach ($data as $k => $v) {
			if (in_array($k, $is_required) && (is_null($v) or $v === '')) {
				$this->halt('Data yang dikirim tidak valid (' . $k . ' kosong).<br/>
				<div style="text-align:left; padding:10px 30px 0px 30px; font-size:18px;">
				Ketika proses sinkronisasi berjalan tolong dipastikan : <br/>
				1. Koneksi internet stabil. <br/>
				2. Jangan melakukan refresh browser. <br/>
				3. Jangan melakukan reload window sinkronisasi. <br/>
				4. Jangan menutup browser. <br/>
				5. Jangan membuka aplikasi Dapodik di tab/browser lain.
				</div>');
			}
		}
	}

	/**
	 * Halt synchronization
	 */
	function halt($message = 'Sinkronisasi berhenti')
	{
		$this->logSync($message);
		$this->sendLogFile();

		if (!$_REQUEST['act'])
			exit;

		unset($_SESSION[SYNC]);
		$this->lastMessage($message, true);

		// Perbarui juga file snapshot progres supaya halaman hasil (?act=selesai)
		// membaca pesan halt yang benar-benar terjadi barusan, bukan snapshot lama
		// dari sebelum proses ini dihentikan server (mis. pesan "periode ditutup").
		$this->snapshotProgress();

		// if(defined('DEBUG') && DEBUG){
		// 	echo $message;
		// }

		exit;
	}

	/**
	 * Check if sync is ended
	 */
	function isEnd()
	{
		if ($_SESSION[SYNC]['is_end'] ?? '') {
			$this->halt('Sinkronisasi dihentikan karena reload browser.');
		}
	}

	function statusProgress($str)
	{
		$this->syncLoggerStatusProgress($str);
	}


	/**
	 * Server to Local
	 * Download data from server to local database
	 */
	function server2local($start = false, $registrasi = false)
	{
		$this->setPhase('received');
		if ($this->schema_sync_local && is_array($this->schema_sync_local)) {
			$schema_sync = $this->schema_sync_local;
		}

		$this->statusProgress('Mengecek data dari server.');


		$return_info = array();
		$sekolah_id = $this->sekolah_id;
		$begin_sync = $this->beginSync();

		$datatable = array(
			// array('table_name'=>'yayasan','table_schema'=>'public'),
		);

		if (!$start) {
			$tablestart = array();
			foreach ($datatable as $row) {
				$tablestart[] = $row['table_name'];
			}
			$notselect = "'" . implode("','", $tablestart) . "'";
			$schemas = " tc.table_schema in ('" . implode("', '", str_replace('nilai', '', $schema_sync)) . "')";
			$sql = "select distinct tc.table_schema, s.table_name, sync_seq from ref.table_sync s
			JOIN INFORMATION_SCHEMA.COLUMNS  t ON t.TABLE_NAME = s.table_name
			JOIN INFORMATION_SCHEMA.CONSTRAINT_COLUMN_USAGE  tc ON tc.TABLE_NAME=t.TABLE_NAME
			where $schemas and tc.table_name not in ($notselect) 
			order by sync_seq";
			$datatable = $this->conn->GetArray($sql);
		}

		#tanggal terahir melakukan sinkronisasi
		$tgl_sync = $this->max_begin_sync;

		$param = array();
		$param['tgl'] = $this->beginSync();
		$param['max_begin_sync'] = $tgl_sync;
		$param['pengguna_id'] = $this->pengguna_id;
		$param['sekolah_id'] = $this->sekolah_id;
		$param['token'] = $this->token();
		$param['pakaiData'] = $this->dbAddr;

		$datatableupdate = array();
		foreach ($schema_sync as $k => $v) {
			$param['schema'] = str_replace('public', 'dbo', $v);
			$result = $this->curlSendIterasi('check_update', $param);
			if (!$result['data']) {
				$result['data'] = array();
			}
			$datatableupdate = array_merge($datatableupdate, $result['data']);
		}
		if (!$start) {
			$tot_table = count($datatable);
		} else {
			$tot_table = count($datatableupdate);
		}
		$j = 0;
		foreach ($datatable as $row) {

			$this->isEnd();

			$table =  $row['table_name'];
			$schema =  $row['table_schema'];
			// if(DEBUG){
						// echo "<pre>";
						// echo "<h1>Server2Lokal 2.Data Result : $table</h1><br>";	
						// print_r($schema);
						// echo $sql;
						// echo "</pre>";
					// }

			// ketika registrasi semua data diambil tanpa melihat last update
			if ($registrasi) {
				$kondisi = 1;
			} else {
				$kondisi = in_array($table, $datatableupdate);
			}


			if ($kondisi) {
				$j++;
				$page = 0;
				$this->statusProgress('Mengambil data.. ' . round($j / $tot_table * 100) . '% [' . ucwords(str_replace('_', ' ', $table)) . ']');

				if (empty($return_info[$table]))
					$return_info[$table] = array("id_success" => array(), "id_failed" => array());

				#parameter tanggal
				if ($_SESSION[LOGIN]['get_all'][$table]) {
					$tgl_sync_tb = '';
				} else {
					$tgl_sync_tb = $tgl_sync;
				}

				$param = array("tgl" => $tgl_sync_tb, "table" => $table, "schema" => $schema, "begin_sync" => $begin_sync);

					// if(DEBUG){
					// 	echo "<pre>";
					// 	echo "<h1>Server2Lokal 2.Data Result : $table</h1><br>";	
					// 	print_r($param);
					// 	echo "</pre>";
					// }

				$allow_send = true;
				while ($allow_send) { // AND $table != 'pengguna' sesuai dengan kasus yang di skip

					if ($page * $this->chunk_server > 0)
						$this->statusProgress('Mengambil data.. ' . round($j / $tot_table * 100) . '% [' . ucwords(str_replace('_', ' ', $table)) . ' >> ' . ($page * $this->chunk_server) . ']');

					$page++;
					$param['page'] = $page;
					$param['isstart'] = (int)$registrasi;
					$param['pakaiData'] = $this->dbAddr;
					$result = $this->curlSendIterasi("get_change_server_table", $param);

					// if(DEBUG){
						// echo "<pre>";
						// echo "<h1>Server2Lokal 2.Data Result : $table</h1><br>";	
						// print_r($result);
						// echo "</pre>";
					// }
					if ($result['data']) {
						$allow_send = true;
						if ($result['last_row']) {
							$allow_send = false;
						}


						$date_time = $result['date_time'];
						$data = $result['data'];
						$struktur = $data[$table]['columns'];
						$rows = $data[$table]['rows'];

						$result_push[$table] = $this->pushDataLocal($table, $rows, $struktur, $date_time, $schema);
						$return_info[$table]["id_success"] = array_merge($return_info[$table]["id_success"], $result_push[$table]["id_success"]);
						$return_info[$table]["id_failed"] = $result_push[$table]["id_failed"];
					} else {
						$allow_send = false;
					}
				}

				if (count($return_info[$table]["id_success"]) == 0 && count($return_info[$table]["id_failed"]) == 0) {
					unset($return_info[$table]);
				} else {
					$successUpdate = $return_info[$table]["id_success"];
					$failedUpdate = $return_info[$table]["id_failed"];
					if (!$registrasi) {
						$this->insertTableSyncLog($table, $date_time, $successUpdate, $failedUpdate);
					}
					$count_success = count($return_info[$table]["id_success"]);
					$count_failed = count($return_info[$table]["id_failed"]);
				}
			}
		}
		return $return_info;
	}

	/**
	 * Ref to Local
	 * Download reference data
	 */
	function ref2local($registrasi = false)
	{
		$this->setPhase('reference');
		#echo "<h1>REF 2 LOCAL</h1>";
		$this->statusProgress('Mengecek data referensi dari server.');


		$return_info = array();
		$datatable = $this->conn->GetArray("
			select distinct s.table_name, sync_seq 
			from ref.table_sync s
			JOIN INFORMATION_SCHEMA.COLUMNS  t ON t.TABLE_NAME = s.table_name
			where t.TABLE_SCHEMA = 'ref' 
			order by sync_seq");


		#tanggal terahir melakukan sinkronisasi
		$tgl_sync = $this->max_begin_sync;
		if (file_exists('tanggal_ref')) {
			$tgl_sync = file_get_contents('tanggal_ref');
			unlink('tanggal_ref');
		}
		$param = array();
		$param['tgl'] = $this->beginSync();
		$param['max_begin_sync'] = $tgl_sync;
		$param['pengguna_id'] = $this->pengguna_id;
		$param['sekolah_id'] = $this->sekolah_id;
		$param['schema'] = 'ref';

		$result = $this->curlSendIterasi('check_update', $param);

		$datatableupdate = $result['data'];
		$tot_table = count($datatableupdate);
					
					if(DEBUG){
						echo "<pre>";
						echo "<h1>Ref2Lokal 2.Data Result : </h1><br>";	
						print_r($datatableupdate);
						echo "</pre>";
					}

		$j = 0;
		foreach ($datatable as $row) {

			$this->isEnd();

			$table =  $row['table_name'];


			if (in_array($table, $datatableupdate)) {
				$j++;
				$this->statusProgress('Mengambil data referensi ' . round($j / $tot_table * 100) . '% [' . ucwords(str_replace('_', ' ', $table)) . ']');

				if (empty($return_info[$table]))
					$return_info[$table] = array("id_success" => array(), "id_failed" => array());


				$param = array("tgl" => $tgl_sync, "table" => $table);
				$page = 0;
				$allow_send = true;
				while ($allow_send) {

					if ($page * $data_chunk > 0)
						$this->statusProgress('Mengambil data. ' . round($j / $tot_table * 100) . '% [' . ucwords(str_replace('_', ' ', $table)) . ' >> ' . ($page * $data_chunk) . ']');

					$page++;
					$param['page'] = $page;
					$param['isstart'] = (int)$registrasi;
					$result = $this->curlSendIterasi("get_change_server_table_ref", $param);

					if(DEBUG){
						echo "<pre>";
						echo "<h1>Ref2Lokal 2.Data Result : $table</h1><br>";	
						print_r($result);
						echo "</pre>";
					}
					if ($result['data']) {
						$allow_send = true;
						if ($result['last_row']) {
							$allow_send = false;
						}


						$date_time = $result['date_time'];
						$data = $result['data'];
						$struktur = $data[$table]['columns'];
						$rows = $data[$table]['rows'];
						$result_push[$table] = $this->pushDataLocal($table, $rows, $struktur, $date_time, 'ref', $page);
						$return_info[$table]["id_success"] = array_merge($return_info[$table]["id_success"], $result_push[$table]["id_success"]);
						$return_info[$table]["id_failed"] = $result_push[$table]["id_failed"];
					} else {
						$allow_send = false;
					}
				}
				if (count($return_info[$table]["id_success"]) == 0 && count($return_info[$table]["id_failed"]) == 0) {
					unset($return_info[$table]);
				} else {
					$successUpdate = $return_info[$table]["id_success"];
					$failedUpdate = $return_info[$table]["id_failed"];
					if (!$registrasi) {
						$this->insertTableSyncLog($table, $date_time, $successUpdate, $failedUpdate);
					}
					$count_success = count($return_info[$table]["id_success"]);
					$count_failed = count($return_info[$table]["id_failed"]);
				}
			}
		}
		if(DEBUG){
			echo "<pre>";
			echo "<h1>Ref2Lokal</h1><br>";
		    $this->statusProgress($return_info);
			print_r($return_info);
			echo "</pre>";
		}
		return $return_info;
	}

	/**
	 * Nilai to Local
	 * Download grade/nilai data
	 */
	function nilai2local($registrasi = false)
	{
		$this->setPhase('received');
		$this->statusProgress('Mengecek data nilai dari server.');
		$data_chunk = $this->chunk_server;


		$return_info = array();
		$datatable = $this->conn->GetArray("select distinct s.table_name, sync_seq from ref.table_sync s
		JOIN INFORMATION_SCHEMA.COLUMNS  t ON t.TABLE_NAME = s.table_name
		JOIN INFORMATION_SCHEMA.CONSTRAINT_COLUMN_USAGE  tc ON tc.TABLE_NAME=t.TABLE_NAME
		where tc.TABLE_SCHEMA = 'nilai' order by sync_seq");


		#tanggal terahir melakukan sinkronisasi
		$tgl_sync = $this->max_begin_sync;
		$param = array();
		$param['tgl'] = $this->beginSync();
		$param['max_begin_sync'] = $tgl_sync;
		$param['pengguna_id'] = $this->pengguna_id;
		$param['sekolah_id'] = $this->sekolah_id;
		$param['schema'] = 'nilai';
		$result = $this->curlSendIterasi('check_update', $param);

		$datatableupdate = $result['data'];
		$tot_table = count($datatableupdate);

		$j = 0;
		foreach ($datatable as $row) {

			$this->isEnd();

			$table =  $row['table_name'];

			if (in_array($table, $datatableupdate)) {
				$j++;

				if (empty($return_info[$table]))
					$return_info[$table] = array("id_success" => array(), "id_failed" => array());

				$this->statusProgress('Mengambil data. ' . round($j / $tot_table * 100) . '% [' . ucwords(str_replace('_', ' ', $table)) . ']');
				$param = array("tgl" => $tgl_sync, "table" => $table);
				$page = 0;
				$allow_send = true;
				while ($allow_send) {

					if ($page * $data_chunk > 0)
						$this->statusProgress('Mengambil data. ' . round($j / $tot_table * 100) . '% [' . ucwords(str_replace('_', ' ', $table)) . ' >> ' . ($page * $data_chunk) . ']');

					$page++;
					$param['page'] = $page;
					$param['isstart'] = (int)$registrasi;
					$result = $this->curlSendIterasi("get_change_server_table_nilai", $param);



					if ($result['data']) {
						$allow_send = true;
						if ($result['last_row']) {
							$allow_send = false;
						}

						$date_time = $result['date_time'];
						$data = $result['data'];

						$struktur = $data[$table]['columns'];
						$rows = $data[$table]['rows'];


						$result_push[$table] = $this->pushDataLocal($table, $rows, $struktur, $date_time, 'nilai');
						$return_info[$table]["id_success"] = array_merge($return_info[$table]["id_success"], $result_push[$table]["id_success"]);
						$return_info[$table]["id_failed"] = $result_push[$table]["id_failed"];
					} else {
						$allow_send = false;
					}
				}
				if (count($return_info[$table]["id_success"]) == 0 && count($return_info[$table]["id_failed"]) == 0) {
					unset($return_info[$table]);
				} else {
					$successUpdate = $return_info[$table]["id_success"];
					$failedUpdate = $return_info[$table]["id_failed"];
					$this->insertTableSyncLog($table, $date_time, $successUpdate, $failedUpdate);
					$count_success = count($return_info[$table]["id_success"]);
					$count_failed = count($return_info[$table]["id_failed"]);
				}
			}
		}

		return $return_info;
	}

	/**
	 * Local to Server
	 * Upload data from local database to server
	 */
	function local2server()
	{
		$this->setPhase('sent');
		$return_info = array();
		$arrtabel = $this->tablesendarr();
		$tot_data = count($arrtabel);

		$j = 0;
		foreach ($arrtabel as $k => $table) {
			$j++;
			$this->statusProgress('Mengecek data ' . $this->tableAlias($table));

			$result = $this->sendData($table);
			if (!$result)
				continue;

			$return_info[$table] = $result;
		}

		if(DEBUG){
			echo "<pre>";
			echo "<h1>local2server</h1><br>";
			print_r($return_info);
			echo "</pre>";
		}

		return $return_info;
	}

	function isConnect()
	{
		$ip = $_SESSION["wsipdas"];
		$port = $_SESSION["wsport"];

		$output = @fsockopen($ip, $port, $errno, $errstr, 2);
		$resource = !is_resource($output);
		if ($resource)
			return false; //No Internet Connection
		else {
			fclose($output);
			return true;
		}
	}

	function tablesendarr()
	{

		$schema_sync = $this->schemaSend();

		$schemas = " b.table_schema in ('" . implode("', '", $schema_sync) . "')";
		$query = "select distinct a.table_name as nama_tabel,replace(a.table_name,'_',' ') as table_alias ,a.sync_seq
		from ref.table_sync a, INFORMATION_SCHEMA.COLUMNS b
		where a.table_name = b.TABLE_NAME
		and $schemas and (b.COLUMN_NAME = 'last_sync' or a.table_name = 'dudi')
		order by a.sync_seq;";

		$dataTabel = $this->conn->GetArray($query);

		$arrtabel = array();
		foreach ($dataTabel as $rowtabel) {
			$arrtabel[] = $rowtabel['nama_tabel'];
			$this->table_alias_arr[$rowtabel['nama_tabel']] = $rowtabel['table_alias'];
		}

		$ret = $this->struktur($arrtabel);

		return $arrtabel;
	}

	function tableAlias($table)
	{
		return ucwords(str_replace('_', ' ', $table));
	}

	function schemaSend()
	{
		if ($this->schema_sync_local && is_array($this->schema_sync_local)) {
			$schema_sync = $this->schema_sync_local;
		}
		return $schema_sync;
	}

	function struktur($arrtable)
	{
		$imptable = "'" . implode("', '", $arrtable) . "'";
		$query = "select distinct t.table_schema, t.ordinal_position, t.table_name,t.column_name as name,t.data_type ,tt.CONSTRAINT_NAME as pk
		from information_schema.columns t 
		left join INFORMATION_SCHEMA.key_column_usage  tc 
		on tc.TABLE_NAME=t.TABLE_NAME and tc.COLUMN_NAME=t.column_name and tc.position_in_unique_constraint is null
		left join INFORMATION_SCHEMA.table_constraints  tt
		on tt.CONSTRAINT_NAME = tc.CONSTRAINT_NAME and tt.TABLE_NAME = tc.TABLE_NAME and tt.CONSTRAINT_TYPE = 'PRIMARY KEY'
		where t.table_name in ($imptable)
		order by t.table_name, t.ordinal_position;";

		$rsPrimary = $this->conn->GetArray($query);
		$pkarr = array();
		$columns = array();
		#struktur
		foreach ($rsPrimary as $row) {
			if ($row['pk']) {
				$pkarr[$row['table_name']][] = $row['name'];
				$row['pk'] = 1;
			} else {
				unset($row['pk']);
			}
			$table = $row['table_name'];
			$name = $row['name'];
			unset($row['ordinal_position']);
			unset($row['table_name']);
			unset($row['name']);
			$columns[$table][$name] = $row;
		}

		$ret = array(
			'columns' => $columns,
			'pkarr' => $pkarr,
		);

		$this->pkarr =  $ret['pkarr'];
		$this->columns = $ret['columns'];

		return $ret;
	}

	/**
	 * Format count - count distinct records from query
	 * @param string $table Table name
	 * @param string $sql SQL query
	 * @return int Record count
	 */
	function formatcount($table, $sql)
	{
		$columns = $this->columns[$table];
		$pkarr = $this->pkarr[$table];

		if (count($pkarr) > 1) {
			$pk_str = "cast(" . implode(" as varchar(100))||cast(", $pkarr) . " as varchar(100))";
		} else {
			$pk_str = implode("", $pkarr);
		}

		return (int)$this->conn->GetOne("select count(distinct $pk_str) as j from($sql) a");
	}

	/**
	 * Get data queries
	 * @param array $arr_query Array of queries
	 * @return array Formatted data
	 */
	function getdataqueries($arr_query = array())
	{
		$data = array();
		if (count($arr_query)) {
			foreach ($arr_query as $table => $sql) {
				$data[$table] = $this->formatdataquery($table, $sql);
			}
		}
		return $data;
	}

	/**
	 * Format data query
	 * @param string $table Table name
	 * @param string $sql SQL query
	 * @return array Formatted data
	 */
	function formatdataquery($table, $sql)
	{
		$rsdata = $this->conn->GetArray($sql);
		return $this->formatdata($table, $rsdata);
	}

	function formatdata($table, $rsdata)
	{
		$columns = $this->columns[$table];
		$pkarr = $this->pkarr[$table];
		$data = array();
		if (count($rsdata)) {
			#data
			$data['rows'] = array();
			$param_smt = false;
			$param_sms = false;
			foreach ($rsdata as $row) {
				if (array_key_exists('param_smt', $row)) {
					$param_smt = true;
				}
				if (array_key_exists('param_sms', $row)) {
					$param_sms = true;
				}

				$valkeyarr = array();
				foreach ($pkarr as $k => $v) {
					$valkeyarr[] = $row[$v];
				}
				$row = array_values($row);
				$key = strtoupper(implode("||", $valkeyarr));

				$data['rows'][$key] = $row;
			}
			if ($param_smt && $param_sms) {
				$data['columns'] = array_merge(array('param_sms' => array(), 'param_smt' => array()), $columns);
			} elseif ($param_smt) {
				$data['columns'] = array_merge(array('param_smt' => array()), $columns);
			} elseif ($param_sms) {
				$data['columns'] = array_merge(array('param_sms' => array()), $columns);
			} else {
				$data['columns'] = $columns;
			}
		}
		return $data;
	}

	function idInstalasi()
	{
		if (!$this->id_instalasi && $this->sekolah_id) {
			$sekolah_id = $this->sekolah_id;
			$this->id_instalasi = $this->conn->GetOne("select 
			a.id_instalasi 
			from instalasi a 
			where a.sekolah_id = '$sekolah_id'
			and a.a_link_aktif = 1");

			if (!$this->id_instalasi) {
				$this->id_instalasi = $this->conn->GetOne("select uuid_generate_v4()");
				$this->instalasi['id_instalasi'] = $this->id_instalasi;
				$this->instalasi['sekolah_id'] = $sekolah_id;
				$this->instalasi['kode_wilayah'] = $this->conn->GetOne("select kode_wilayah from sekolah where sekolah_id = '$sekolah_id'");
				$this->instalasi['jns_instalasi'] = 2;
				$this->instalasi['a_link_aktif'] = 1;
				$this->instalasi['ket_link'] = $this->conn->GetOne("select uuid_generate_v4()");

				$sql_insert = $this->insertSql("instalasi", $this->instalasi);


				$this->conn->Execute($sql_insert);

				$record = array();
				$record['id_instalasi'] = $this->id_instalasi;
				$record['begin_sync'] = date("d-M-Y h:i:s A");
				$record['sync_media'] = 2;
				$record['is_success'] = 0;
				$record['selisih_waktu_server'] = 0;
				$record['alamat_ip'] = 'PREFILL_';
				$record['pengguna_id'] = $sekolah_id;

				$sql = $this->insertSql('sync_log', $record);


				$this->conn->Execute($sql);
				if ($this->conn->ErrorNo()) {

					$this->error_sql = 1;

					$err_msg = $this->conn->ErrorMsg() . "\n" . $sql;
					$this->logSync($err_msg);
					$this->halt("Sinkronisasi berhenti ");
					return false;
				}
			}
		}

		return $this->id_instalasi;
	}

	function udate($format = 'u', $utimestamp = null)
	{
		if (is_null($utimestamp))
			$utimestamp = microtime(true);

		$timestamp = floor($utimestamp);
		$milliseconds = substr(round(($utimestamp - $timestamp) * 1000000), 0, 3);

		return date(preg_replace('`(?<!\\\\)u`', $milliseconds, $format), $timestamp);
	}

	function logSync($statement)
	{
		$statement = str_replace('[microsoft][sql native client][sql server]incorrect syntax near ', 'Perubahan data ', $statement);
		$statement = str_replace('_', ' ', $statement);
		$act = ucwords($act ?? '');
		$dir = 'log/';
		$chr13 = chr(13) . chr(10);
		$time = '[' . date('Y-m-d H:i:s') . ']';

		$fp = fopen($dir . LOG_FILE, 'a+');
		$str = "$time $statement $chr13";
		fwrite($fp, $str);

		fclose($fp);
	}

	function logproses($function = "", $line = "", $message = "")
	{
		// return;
		//log
		if (!file_exists("log")) {
			mkdir("log");
		}
		$log = "[" . date("Y-m-d H:i:s") . "] " . $function . " " . $message . " line " . $line . "" . "\n";
		file_put_contents("log/log_proses.log", $log, FILE_APPEND | LOCK_EX);
	}

	function InsertBeginSync($sync_media = 1)
	{
		#tambah pengecekan kolom yang mandatori
		#manambah keterangan error untuk mempermudah melakukan investigasi
		$ip_client = $this->ip();
		$pengguna_id = $this->pengguna_id;
		$sekolah_id = $this->sekolah_id;
		$id_instalasi = $this->id_instalasi;
		$begin_sync = $this->beginSync();

		$record = array();
		$record['id_instalasi'] = $id_instalasi;
		$record['begin_sync'] = $begin_sync;
		$record['sync_media'] = $sync_media;
		$record['is_success'] = 0;
		$record['selisih_waktu_server'] = 0;
		$record['alamat_ip'] = $ip_client;
		$record['pengguna_id'] = $pengguna_id;

		// file_put_contents('dataparams',json_encode($record));		

		$this->required($record, array(
			'begin_sync',
			'id_instalasi',
			'is_success',
			'selisih_waktu_server',
			'alamat_ip',
			'pengguna_id',
		));

		$sql = $this->insertSql('sync_log', $record);
		$this->conn->Execute($sql);
		if ($this->conn->ErrorNo()) {

			$this->error_sql = 1;

			$err_msg = $this->conn->ErrorMsg() . "\n" . $sql;
			$this->logSync($err_msg);
			$this->halt("Sinkronisasi berhenti1");
			return false;
		}
	}


	function InsertEndSync($end_sync)
	{
		$begin_sync = $this->beginSync();
		$pengguna_id = $this->pengguna_id;
		$sekolah_id = $this->sekolah_id;
		$id_instalasi = $this->idInstalasi();


		$differentTime = round((strtotime($end_sync) - strtotime($begin_sync)) / 60);

		//membuat koneksi ke database SERVER

		$record = array();
		$record['end_sync'] = $end_sync;
		$record['is_success'] = 1;
		$record['selisih_waktu_server'] = (int)$differentTime;
		$record['pengguna_id'] = $pengguna_id;

		$sql = $this->updateSql('sync_log', $record, "id_instalasi ='$id_instalasi' and begin_sync = '$begin_sync'");
		$this->conn->Execute($sql);
		if ($this->conn->ErrorNo()) {

			$this->error_sql = 1;

			$err_msg = $this->conn->ErrorMsg() . "\n" . $sql;
			$this->logSync($err_msg);
			return false;
		}
	}

	function insertSql($table, $records)
	{

		foreach ($records as $k => $v) {
			if ($records[$k] === null) {
				$records[$k] = 'null';
			} else {
				$records[$k] = "'" . str_replace("'", "''", $v) . "'";
			}
		}

		$arr_key = array_keys($records);
		$arr_value = array_values($records);
		$fields = implode(",", $arr_key);
		$values = implode(",", $arr_value);
		$sql = "insert into $table ($fields) values ($values)";
		return $sql;
	}

	function insertupsertSql($table, $records)
	{

		foreach ($records as $k => $v) {
			if ($records[$k] === null) {
				$records[$k] = 'null';
			} else {
				$records[$k] = "'" . str_replace("'", "''", $v) . "'";
			}
		}

		$arr_key = array_keys($records);
		$arr_value = array_values($records);
		$fields = implode(",", $arr_key);
		$values = implode(",", $arr_value);
		$sql = "insert into $table ($fields) select $values ";
		return $sql;
	}

	function updateSql($table, $records, $filter)
	{

		foreach ($records as $k => $v) {
			if ($records[$k] === null) {
				$records[$k] = 'null';
			} else {
				$records[$k] = "'" . str_replace("'", "''", $v) . "'";
			}
		}

		$update_arr = array();
		foreach ($records as $k => $v) {
			$update_arr[] = $k . " = " . $v;
		}
		$update_str = implode(", ", $update_arr);
		$sql = "update $table set $update_str where $filter";
		return $sql;
	}

	/**
	 * Count table data and compare with server
	 */
	function countTable($count_table, &$message)
	{
		require_once('SqlGetdate.php');
		$sekolah_id = $this->sekolah_id;
		@header_remove('Set-Cookie');
		@session_start();

		$ret = array();
		foreach ($count_table as $table => $v) {
			$sql1 = sqlGetData(1, $table, $sekolah_id, '', '', 'a.*', 'and a.soft_delete = 0');
			$sql = "select count(*) as tot from (select distinct * from($sql1)a)b";
			$tot = (int)$this->conn->GetOne($sql);

			if ($v < $tot) {
				$_SESSION[LOGIN]['send_all'][$table] = true;
			}

			if ($v > $tot) {
				$_SESSION[LOGIN]['get_all'][$table] = true;
			}
		}

		if (count($_SESSION[LOGIN]['send_all'] ?? []) or count($_SESSION[LOGIN]['get_all'] ?? [])) {
			$message = $message . ' <br/>Ada perbedaan jumlah data antara lokal dan server silahkan melakukan sinkronisasi kembali.';
		}
	}

	function generateSql($table, $data, $struktur, $schema = 'public')
	{
		$sql = array();
		#looping per row
		foreach ($data as $key => $row) {
			$sql[$key] = $this->sqlUpsert($table, $row, $struktur, $schema);
		}

		return $sql;
	}

	function sqlUpsert($table, $row, $struktur, $schema = 'public')
	{
		global $schema_sync;
		if ($this->schema_sync_local && is_array($this->schema_sync_local)) {
			$schema_sync = $this->schema_sync_local;
		}

		$begin_sync = $this->beginSync();

		$columns = $struktur;
		$fieldArr = array_keys($columns);
		$fields = implode(", ", $fieldArr);
		$table = $schema . '.' . $table;

		$colUpdateArr = array();
		$colWhereArr = array();
		$i = 0;
		#looping column untuk update

		foreach ($columns as $k => $v) {
			#untuk tabel satuan_pendidikan npsn dan nama tidak boleh diupdate di server

			if ($row[$i] === null) {
				$row[$i] = 'null';
			} elseif ((strtolower($k) == 'last_update' or strtolower($k) == 'last_sync') &&  in_array($schema, $schema_sync)) {
				# untuk last_update dan last_sync mengambil dari begin_sync
				$row[$i] = "'" . $begin_sync . "'";
			} else {
				$row[$i] = "'" . str_replace("'", "''", $row[$i]) . "'";
			}


			if ($v['pk']) {
				# primary key untuk membuat query where
				$colWhereArr[] = $k . "=" . $row[$i] . "";
			} else {
				# data update
				$colUpdateArr[] = $k . "=" . $row[$i] . "";
			}

			$i++;
		}

		$queryUpdate = implode(",", $colUpdateArr);
		$queryWhere = implode(" and ", $colWhereArr);
		$values = implode(", ", $row);

		$query = "
		WITH upsert AS (
		UPDATE $table SET $queryUpdate 
		WHERE $queryWhere
		RETURNING *)
		INSERT INTO $table ($fields) 
		SELECT $values 
		WHERE NOT EXISTS (SELECT * FROM upsert);
		";
		if($table == 'public.instalasi'){
			$queryWhere = str_replace('=', '<>', $queryWhere);
			$query .= "
			UPDATE $table SET a_link_aktif = '0' 
			WHERE  $queryWhere
			";
			
		}

		$query = mb_convert_encoding($query, "UTF-8", "Windows-1252");

		// if(DEBUG){
		// 		echo "<pre> <h1>Hasil generate sql $table</h1> : ".$query."</pre>";
		// 	}

		return $query;
	}

	function insertTableSyncLog($table, $date_time, $successUpdate, $failedUpdate)
	{

		$begin_sync = $this->beginSync();
		$sekolah_id = $this->sekolah_id;
		$pengguna_id = $this->pengguna_id;
		$id_instalasi = $this->id_instalasi;

		$ip_client = $this->ip();
		# insert / update table sync_log	
		$is_data = $this->conn->GetOne("
			select 1 from table_sync_log a
			where id_instalasi = '$id_instalasi'
			and table_name = '$table' ");
		$jumlahUpdate = count($successUpdate);
		$jumlahConflict = count($failedUpdate);
		$different_time = round((strtotime($date_time) - strtotime($begin_sync)) / 60);
		if (!$is_data) {
			#insert
			$record = array();
			$record['id_instalasi'] = $id_instalasi;
			// $record['sekolah_id'] = $sekolah_id;
			$record['table_name'] = $table;
			$record['begin_sync'] = $begin_sync;
			$record['end_sync'] = $date_time;
			$record['is_success'] = 1;
			$record['selisih_waktu_server'] = $different_time;
			$record['n_create'] = 0;
			$record['n_update'] = $jumlahUpdate;
			$record['n_hapus'] = 0;
			$record['n_konflik'] = $jumlahConflict;
			$record['alamat_ip'] = $ip_client;
			$record['pengguna_id'] = $pengguna_id;
			$record['sync_media'] = 1;

			$this->required($record, array(
				'id_instalasi',
				'table_name',
				'begin_sync',
				'is_success',
				'selisih_waktu_server',
				'n_create',
				'n_update',
				'n_hapus',
				'n_konflik',
				'alamat_ip',
				'pengguna_id',
			));

			$sql = $this->insertSql('table_sync_log', $record);
			$this->conn->Execute($sql);
		} else {
			#update
			$this->conn->Execute("update table_sync_log 
			set end_sync = '$date_time', 
			selisih_waktu_server = $different_time, 
			n_update = n_update + $jumlahUpdate, 
			n_konflik = n_konflik + $jumlahConflict
			where id_instalasi = '$id_instalasi' 
			and table_name = '$table' ");
		}
		if ($this->isConnect()) {
			$param1['jumlahUpdate'] = $jumlahUpdate;
			$param1['jumlahConflict'] = $jumlahConflict;
			$param1['begin_sync'] = $begin_sync;
			$param1['table'] = $table;
			$result = $this->curlSendIterasi("insert_table_sync_log", $param1);	# TODO: terakhir2
		}
	}

	function getDataParent($id_failed, $table, $schema, $struktur, $data)
	{


		$data_resend = array();
		$data_return = array();

		if (count($id_failed)) {
			$arr_query = array();

			foreach ($id_failed as $key => $val) {

				$error_msg = strtolower($val['msg']);

				$this->logSync($error_msg);

				if (strstr($error_msg, 'conflicted with the foreign key constraint')) {

					$arr = explode(',', $error_msg);
					foreach ($arr as $str) {
						$str = trim($str);
						$str = str_replace('"', '', $str);
						$str = str_replace("'", '', $str);

						if (strstr($str, 'table')) {
							$pos =  strpos($str, 'table');
							$str = substr($str, $pos);
							$str = str_replace(array('table ', '"', ' '), '', $str);
							$exp = explode('.', $str);
							$schema_parent = str_replace('dbo', 'public', $exp[0]);
							$table_parent = $exp[1];
						}
						if (strstr($str, 'column')) {
							$pos =  strpos($str, 'column');
							$str = substr($str, $pos);
							$column_parent = str_replace(array('column ', '"', '.', ' '), '', $str);
						}
					}

					$columns = array_keys($struktur);

					$key1 = array_search($column_parent, $columns);

					if ($data[$key][$key1] !== null) {
						$value = "'" . str_replace("'", "''", $data[$key][$key1]) . "'";
						$queryWhere = ' where ' . $column_parent . "=" . $value;
					}

					$query_temp[$table_parent][] = "select * from $schema_parent.$table_parent $queryWhere";

					$arr_query[$table_parent] = implode(' union ', $query_temp[$table_parent]);

					$data_resend[$key] = $data[$key];
					$data_return['data_resend'] = $data_resend;
				}
			}

			if (count($arr_query)) {
				@header_remove('Set-Cookie');
				@session_start();
				$sekolah_id = $this->sekolah_id;
				$data_return['data_parent'] = $this->getdataqueries($arr_query);
			}
		}
		return $data_return;
	}

	function sendData($table)
	{
		require_once('SqlGetdate.php');

		$result = array(
			"id_success" => array(),
			"id_failed" => array(),
		);
		$sql1 = '';
		$begin_sync = $this->beginSync();
		$data_chunk = $this->chunk_local;

		$sekolah_id = $this->sekolah_id;
		$date_time = $this->udate('Y-m-d H:i:s.u');

		if ($_SESSION[LOGIN]['send_all'][$table])
			$sql1 = sqlGetData(1, $table, $sekolah_id);
		else
			$sql1 = sqlGetData(3, $table, $sekolah_id);

		if (!$sql1)
			return false;

		$total = $this->formatcount($table, $sql1);

		if (!$total)
			return false;

		$this->conn->Execute("DROP TABLE IF EXISTS temp_sent;
		CREATE TEMP TABLE temp_sent AS 
		select distinct a.* from ($sql1) a;");

		$tot_data = 0;
		for ($i = 0; $i < (ceil($total / $data_chunk)); $i++) {

			$offset = $i * $data_chunk;

			$order = $this->pkarr[$table];
			$orderstr = implode(", ", $order);
			$sql = "select * from temp_sent a order by $orderstr limit $data_chunk offset $offset";


			$v = $this->formatdataquery($table, $sql);

			// if(DEBUG){
			// 	echo "<pre> SQL PAGING : ".$v."</pre>";
			// }
			$struktur = $v['columns'];
			$data = $v['rows'];
			$tot_data = $tot_data + count($data);

			$this->statusProgress('Mengirim data ' . round($tot_data / $total * 100) . '% [' . $this->tableAlias($table) . " ($tot_data)]");

			$ret_parsial = $this->sendDataChunkParsial($table, $struktur, $data);

			$date_time = $ret_parsial['date_time'];

			if (!$ret_parsial["id_failed"])
				$ret_parsial["id_failed"] = array();

			if (!$ret_parsial["id_success"])
				$ret_parsial["id_success"] = array();

			$result["id_success"] = array_merge($result["id_success"], $ret_parsial["id_success"]);
			$result["id_failed"] = array_merge($result["id_failed"], $ret_parsial["id_failed"]);
		}

		$this->conn->Execute("DROP TABLE IF EXISTS temp_sent;");

		$this->insertTableSyncLog($table, $date_time, $result['id_success'], $result['id_failed']);

		return $result;
	}

	function sendDataChunkParsial($table, $struktur, $datanewarr, $i = false)
	{
		if ($i === false)
			$i = $iterasi = Config::$iterasi_get_parent;

		$sekolah_id = $this->sekolah_id;
		$id_instalasi = $this->id_instalasi;
		$begin_sync = $this->beginSync();
		$return = array();
		$schema = ($struktur['last_update']['table_schema']) ? $struktur['last_update']['table_schema'] : 'public';
		$params = array(
			"table" => $table,
			"struktur" => $struktur,
			"dataNewLokal" => $datanewarr,
			"sekolah_id" => $sekolah_id,
			"id_instalasi" => $id_instalasi,
			"begin_sync" => $begin_sync
		);

		if (DEBUG) {
			echo '<h1>ITERASI : ' . $i . '</h1><pre>';
			print_r($params);
			echo '</pre>';
		}

		$result = $this->curlSendIterasi("push_data_server_parsial", $params);


		#AUDIT 1
		$result['data']['id_success'] = array();
		foreach ($params['dataNewLokal'] as $k => $v) {
			if (empty($result['data']['id_failed'][$k]) && (int)$result['data']['tot_success'] > 0) {
				unset($params['dataNewLokal'][$k]);
				$result['data']['id_success'][$k] = true;
			}
		}

		if (count($result['data']['id_failed'])) {
			#get parent $id_failed, $table, $schema, $struktur, $data
			$data = $this->getDataParent($result['data']['id_failed'], $params['table'], $schema, $struktur, $params['dataNewLokal']);

			$i--;
			if (count($data['data_parent'])) {
				foreach ($data['data_parent'] as $tb => $v) {
					$this->sendDataChunkParsial($tb, $v['columns'], $v['rows'], $i);
				}

				$params['dataNewLokal'] = $data['data_resend'];
				$result1 = $this->curlSendIterasi("push_data_server_parsial", $params);

				foreach ($params['dataNewLokal'] as $k => $v) {
					if (empty($result1['data']['id_failed'][$k]) && (int)$result1['data']['tot_success'] > 0) {
						unset($params['dataNewLokal'][$k]);
						$result['data']['id_success'][$k] = true;
						unset($result['data']['id_failed'][$k]);
					}
				}
			}
		}

		$result = $result['data'];

		$pk = $result['pk'];
		$send_success = $result['id_success'];
		$send_failed = $result['id_failed'];
		$date_time = $result['date_time'];
		if (count($send_failed)) {
			foreach ($send_failed as $idPushServer => $failedDetail) {
				$failedMessage = is_array($failedDetail) ? json_encode($failedDetail) : $failedDetail;
				$this->recordConflictSummary($table, $idPushServer, $failedMessage, false, $schema);
			}
		}

		#update last_update dan last_sync di local
		$result = $this->update_lastUpdateLastSync($schema . '.' . $table, $pk, $send_success, $send_failed, $date_time);

		$return['id_success'] = $result['id_success'];
		if (!$return['id_success']) {
			$return['id_success'] = array();
		}
		$return['id_failed'] = array_merge($send_failed, $result['id_failed']);
		$return['date_time'] = $date_time;
		return $return;
	}

	function update_lastUpdateLastSync($table, $pk, $send_success, $send_failed, $date_time)
	{


		$pengguna_id = $this->pengguna_id;
		$sekolah_id = $this->sekolah_id;
		$begin_sync = $this->beginSync();
		$ip_client = $this->ip();
		#meng update last_update dan last_sync di lokal/aplikasi
		$successUpdate = array();
		$failedUpdate = array();
		$jumlahUpdate = count($send_success);
		$jumlahConflict = count($send_failed);
		foreach ($send_success as $idPushServer => $val) {
			$exvalue = explode("||", $idPushServer);
			$arrqueryWhere = array();
			foreach ($exvalue as $k => $v) {
				$arrqueryWhere[] = "$pk[$k]='$exvalue[$k]'";
			}
			$queryWhere = implode(" and ", $arrqueryWhere);
			$queryUpdate = "last_sync = '$begin_sync', 
							last_update = '$begin_sync' ";

			$query = "
				WITH upsert AS (
				UPDATE $table SET $queryUpdate 
				WHERE $queryWhere
				RETURNING *)
				INSERT INTO sync_primer (table_name,id_instalasi,id_thread,sync_ket,sync_status) 
				SELECT 'nama_table', '$sekolah_id',1,'tambahan keamanan',0
				WHERE NOT EXISTS (SELECT * FROM upsert);
				";

			$this->conn->Execute($query);

			if ($this->conn->ErrorNo()) {
				$this->error_sql = 1;

				$failedUpdate[$idPushServer] = $query;
				$err_msg = $this->conn->ErrorMsg() . "\n" . $query;
				$this->logSync($err_msg);
			} else {
				$successUpdate[$idPushServer] = true;
			}
		}

		# opsional
		$return['id_success'] = $successUpdate;
		$return['id_failed'] = $failedUpdate;
		#

		return $return;
		#
	}
}
