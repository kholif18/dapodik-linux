<?php
/**
 * SyncCommunication Trait
 * Server communication for synchronization
 */

use Defuse\Crypto\Crypto;
use Defuse\Crypto\Key;
require_once('SyncTestSession.php');
/*****************************************************************************************************
*********************************guard mode test session**********************************************
******************************************************************************************************/
logSyncTestSessionModeWarnings();
$enableTestSession = isSyncTestSessionEnabled();


trait SyncCommunication {
	/**
	 * Send data with iteration/retry logic
	 */
	protected function curlSendIterasi($q, $params=array(), &$allow_send_outer=false) {
		$allow_send_inner = true;
		$iterasi_internal_error = Config::$iterasi_internal_error;
		$iterasi_timeout = Config::$iterasi_timeout;
		$sleep = Config::$sleep;
		$isConflictFlow = ($q === 'get_data_parent');
		$attempt = 0;
			
		if($this->iterasi_internal_error){
			$iterasi_internal_error = $this->iterasi_internal_error;
		}
		if($this->iterasi_timeout){
			$iterasi_timeout = $this->iterasi_timeout;
		}
		if($this->ssleep){
			$sleep = $this->ssleep;
		}
		
		while ($allow_send_inner && $iterasi_timeout && $iterasi_internal_error) {
			$attempt++;
			$this->isEnd();
			if($isConflictFlow){
				$this->statusProgress('Menangani konflik data... percobaan '.$attempt);
			}
			
			$this->logSync('RTS');

			$ret = $this->curlSend($q, $params);
			
			if ($ret['halt']) {
				if(!$ret['error_desc']){
					$ret['error_desc'] = "Sinkronisasi berhenti";
				}
				$this->logSync($ret['error_desc']);
				$this->halt($ret['error_desc']);
			}
			
			if (!$ret) {
				$iterasi_timeout--;
				$this->logSync('Respon false');
			} elseif (!$ret['error_code']) {
				$this->logSync($q);
				$allow_send_inner = false;
			} else {
				$this->logSync($q);
				$this->logSync($ret['error_desc'].'==>'.$ret['error_code']);
				if ($ret['error_code'] == '500' 
					|| $ret['error_code'] == '501'
					|| $ret['error_code'] == '502'
					|| $ret['error_code'] == '503'
					|| $ret['error_code'] == '504'
					|| $ret['error_code'] == '505'
				) {
					$iterasi_internal_error--;
				} else {
					$iterasi_timeout--;
				}
			}
			
			if($allow_send_inner && $iterasi_timeout && $iterasi_internal_error){
				sleep($sleep);
			}
		}
		
		if (!$iterasi_timeout) {
			$desc = 'Koneksi internet lambat.';
			$this->logSync($desc);
			$this->halt($desc);
		}
		if (!$iterasi_internal_error) {
			$desc = 'Server sedang sibuk silakan dicoba beberapa menit lagi.';
			$this->logSync($desc);
			$this->halt($desc);
		}
		
		return $ret;
	}
	
	/**
	 * Send data via cURL
	 */
	protected function curlSend($q, $params=array()) {
		$params['token'] = $this->token();
		$params['sekolah_id'] = $this->sekolah_id;
		$params['pengguna_id'] = $this->pengguna_id;
		$params['id_instalasi'] = $this->id_instalasi;

		
		// prolog SELALU v1 (handshake); request lain memakai v2 bila server mendukung
		$useV2 = ($q !== 'prolog' && $this->crypto_v2 && $this->session_key_v2 !== null);

		if ($useV2) {
			$url = $this->syncUrlV2().'?q='.$q;
			// s= token polos: server hanya memakainya untuk menemukan kunci sesi
			$param_str = 'p='.rawurlencode($this->encryptV2($params, $this->session_key_v2)).'&s='.rawurlencode($params['token']);
		} else {
			$url = Config::$server_url.'?q='.$q;
			$param_str = 'p='.$this->prepareSend($params).'&s='.$this->prepareSend1($params['token']);
		}

		$ch = curl_init();

		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, Config::$returntransfer);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, Config::$connecttimeout);
		curl_setopt($ch, CURLOPT_TIMEOUT, Config::$timeout);
		// Transfer <1 byte/detik selama 60 detik dianggap menggantung -> errno 28 -> jalur retry
		curl_setopt($ch, CURLOPT_LOW_SPEED_LIMIT, 1);
		curl_setopt($ch, CURLOPT_LOW_SPEED_TIME, 60);
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $param_str);
		
		$result = curl_exec($ch);
		$info = curl_getinfo($ch);
		$err = curl_errno($ch);
		$msg = curl_error($ch);
		
		if($err) {
			$ret = array(
				'error_code' => $err,
				'error_desc' => $msg,
			);
			curl_close($ch);
			return $ret;
		}
		
		curl_close($ch);

		if ($info['http_code'] != '200') {
			$ret = array(
				'error_code' => $info['http_code'],
				'error_desc' => 'Error network'.$url,
			);
			
			if ($info['http_code'] == '500') {
				$ret['error_desc'] = 'Internal Server Error';
			}

			// 404/405 pada endpoint v2 = routing /sync tidak tersedia di
			// deployment server (bukan gangguan jaringan) - perjelas lognya.
			if ($useV2 && ($info['http_code'] == '404' || $info['http_code'] == '405')) {
				$ret['error_desc'] = 'Endpoint v2 '.$url.' tidak tersedia di server (HTTP '.$info['http_code'].'). Periksa routing /sync pada deployment server.';
			}

			return $ret;
		}
		
		$result1 = $result;
		$result = $useV2 ? $this->prepareReceiveV2($result) : $this->prepareReceive($result);
		
		if(!$result){
			$this->logSync($result1);
		}
		// if(DEBUG){
		// 	echo "<pre>";
		// 	echo "curlSend params: ".json_encode($params);
		// 	echo "<br><br>curlSend url: ".$url;
		// 	echo "<br><br>curlSend result: ".json_encode($result);
		// 	echo "</pre>";
		// }
		return $result;	
	}

	/**
	 * Prepare data for sending
	 */
	function prepareSend($str) {
		return rawurlencode(base64_encode(gzcompress($this->encrypt(serialize($str)))));
	}

	function prepareReceive($str) {
		return unserialize($this->decrypt(gzuncompress(base64_decode(rawurldecode($str)))));
	}

	function prepareSend1($str) {
		return rawurlencode(base64_encode(gzcompress(serialize($str))));
	}

	function prepareReceive1($str) {
		return unserialize(gzuncompress(base64_decode(rawurldecode($str))));
	}

	/**
	 * Enkripsi payload format v2: 'v2:' . base64(nonce[12] . tag[16] . ciphertext)
	 * Isi: gzcompress(sha256hex(json) . json), AES-256-GCM dengan kunci sesi 32 byte.
	 * json_encode gagal = bug pengirim -> exception (bukan false).
	 */
	function encryptV2($data, $key) {
		$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
		if ($json === false) {
			throw new Exception('encryptV2: gagal json_encode payload: '.json_last_error_msg());
		}
		$plain = hash('sha256', $json).$json;
		$comp = gzcompress($plain);
		if ($comp === false) {
			throw new Exception('encryptV2: gagal gzcompress payload');
		}
		$nonce = random_bytes(12);
		$tag = '';
		$cipher = openssl_encrypt($comp, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
		if ($cipher === false) {
			throw new Exception('encryptV2: gagal openssl_encrypt');
		}
		return 'v2:'.base64_encode($nonce.$tag.$cipher);
	}

	/**
	 * Dekripsi payload format v2. Semua kegagalan mengembalikan false (pemanggil retry).
	 */
	function decryptV2($wire, $key) {
		if (!is_string($wire) || substr($wire, 0, 3) !== 'v2:') {
			return false;
		}
		$raw = base64_decode(substr($wire, 3), true);
		if ($raw === false || strlen($raw) <= 28) {
			return false;
		}
		$nonce = substr($raw, 0, 12);
		$tag = substr($raw, 12, 16);
		$cipher = substr($raw, 28);
		$comp = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);
		if ($comp === false) {
			return false;
		}
		$plain = @gzuncompress($comp);
		if ($plain === false || strlen($plain) < 64) {
			return false;
		}
		$checksum = substr($plain, 0, 64);
		$json = substr($plain, 64);
		if (!hash_equals(hash('sha256', $json), $checksum)) {
			return false;
		}
		$data = json_decode($json, true);
		if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
			return false;
		}
		return $data;
	}

	/**
	 * Terima respons endpoint /sync: 'v2:...' terenkripsi, atau JSON polos
	 * (respons error pre-dekripsi mis. sesi kedaluwarsa). Selain itu false (retry).
	 */
	function prepareReceiveV2($str) {
		if (!is_string($str) || $str === '') {
			return false;
		}
		// Output liar legacy (BOM UTF-8 dari file include, whitespace) bisa
		// mendahului payload - buang sebelum deteksi format.
		if (substr($str, 0, 3) === "\xEF\xBB\xBF") {
			$str = substr($str, 3);
		}
		$str = ltrim($str);
		if (substr($str, 0, 3) === 'v2:') {
			return $this->decryptV2($str, $this->session_key_v2);
		}
		if (substr($str, 0, 1) === '{') {
			$data = json_decode($str, true);
			return is_array($data) ? $data : false;
		}
		return false;
	}

	/**
	 * URL endpoint v2: path '/newsyncserver.php' pada Config::$server_url
	 * diganti dengan sync_endpoint hasil handshake (contoh '/sync').
	 */
	protected function syncUrlV2() {
		$endpoint = $this->sync_endpoint_v2 ? $this->sync_endpoint_v2 : '/sync';
		if (substr($endpoint, 0, 1) !== '/') {
			$endpoint = '/'.$endpoint;
		}
		$base = Config::$server_url;
		$pos = strrpos($base, '/newsyncserver.php');
		if ($pos !== false) {
			return substr($base, 0, $pos).$endpoint;
		}
		// Fallback: ganti segmen path terakhir
		return preg_replace('#/[^/]*$#', $endpoint, $base);
	}

	/**
	 * Encrypt data
	 */
	protected function encrypt($str) {
		$token = $this->token();
		if(!$token){
			$key = 'r4h4514';
		} else {
			$key = substr($token,0,1).substr($token,10,11).substr($token,20,21);
		}
		$str = $this->cryptare($str, 1, $key);
		return $str;
	}

	/**
	 * Decrypt data
	 */
	protected function decrypt($str) {
		$token = $this->token();
		if(!$token){
			$key = 'r4h4514';
		} else {
			$key = substr($token,0,1).substr($token,10,11).substr($token,20,21);
		}
		$str = $this->cryptare($str, 0, $key);
		return $str;
	}

	/**
	 * Encrypt/Decrypt using OpenSSL
	 */
	protected function cryptare($text, $crypt, $secret_key, $alg='AES-256-CBC') {
		$output = false;
		$secret_iv = '45FCB854-84D6-4E6C-961F-A51D4AD08DB7';
		$key = hash('sha256', $secret_key, true);
		$iv = substr(hash('sha256', $secret_iv), 0, 16);

		if ($crypt) {
			$output = openssl_encrypt($text, $alg, $key, 0, $iv);
			$output = base64_encode($output);
		} else {
			$output = openssl_decrypt(base64_decode($text), $alg, $key, 0, $iv);
		}
		return $output;
	}
	
	/**
	 * Check server connection
	 */
	protected function isConnect() {
		$url = Config::$server_url;
		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_TIMEOUT, 5);
		$response = curl_exec($ch);
		curl_close($ch);
		
		return !empty($response);
	}
    

    function pushDataLocal($table, $rows, $struktur, $date_time, $schema='public',$page = 1){
		
		$begin_sync = $this->beginSync();
		$sekolah_id = $this->sekolah_id;
		$pengguna_id = $this->pengguna_id;
		$datasql = $this->generateSql($table, $rows, $struktur, $schema);
		$data_chunk = $this->chunk_local;
  
		$successUpdate = array();
		$failedUpdate = array();
		$i = 0;
		
	
		foreach($datasql as $idPush=>$query){
				// if(DEBUG){
				// echo "<h1>".$table."</h1><br>";	
				// echo "<pre> SQL PAGING : ".$query."</pre>";
				// echo "<pre>".print_r($rows)."</pre>";
				// }
 
			$i++;
			
			if($i%$data_chunk == 0){

				$this->statusProgress('Mengambil data >>  ['.ucwords(str_replace('_',' ',$table)).' '.$i.']');
			}
			
			try {
				$result = $this->conn->Execute($query);
				
				if ($this->conn->ErrorNo()) {
					$err_msg = $this->conn->ErrorMsg()."\n".$query;
					$this->statusProgress('ERROR Database [ErrorNo: ' . $this->conn->ErrorNo() . ']: ' . $this->conn->ErrorMsg());
					$this->statusProgress('Mencoba menyelesaikan konflik data...');
					$continueStatus = 'Melanjutkan sinkronisasi data ['.ucwords(str_replace('_',' ',$table)).' '.$i.']';

					$parent = $this->dataConflict($err_msg, $rows[$idPush], $schema, $table, $struktur);
					$this->recordConflictSummary($table, $idPush, $err_msg, (bool)$parent, $schema);
					
					if(!$parent){
						$failedUpdate[$idPush] = $query;
						$this->logSync($err_msg);
						$this->statusProgress('ERROR - Data gagal disimpan, melanjutkan ke data berikutnya...');
						
						$temp =& $this->error_sql;
						$temp = 1;
					}else{
						if( $table == 'pengguna'){
							$failedUpdate[$idPush] = $query;
						}else{
						$successUpdate[$idPush] = true;
						$this->statusProgress('Konflik data berhasil diselesaikan. Melanjutkan proses berikutnya.');
						}
					}
					$this->statusProgress($continueStatus);
					
				}else{
					$successUpdate[$idPush] = true;
				}
			} catch (Exception $e) {
				$err_msg = $e->getMessage()."\n".$query;
				$this->statusProgress('EXCEPTION: ' . $e->getMessage());
				$this->statusProgress('Mencoba menyelesaikan konflik data...');
				$this->logSync($err_msg);
				$continueStatus = 'Melanjutkan sinkronisasi data ['.ucwords(str_replace('_',' ',$table)).' '.$i.']';
				
				$parent = $this->dataConflict($err_msg, $rows[$idPush], $schema, $table, $struktur);
					$this->recordConflictSummary($table, $idPush, $err_msg, (bool)$parent, $schema);
				
				if(!$parent){
					$failedUpdate[$idPush] = $query;
					$this->statusProgress('ERROR - Data gagal disimpan, melanjutkan ke data berikutnya...');
					
					$temp =& $this->error_sql;
					$temp = 1;
				}else{
					$successUpdate[$idPush] = true;
					$this->statusProgress('Konflik data berhasil diselesaikan. Melanjutkan proses berikutnya.');
				}
				$this->statusProgress($continueStatus);
			}
			
			// Continue to next iteration regardless of error
		}
		
		
		$pk = array();
		foreach($struktur as $k=>$v){
			if($v['pk']){
				$pk[]=$k;
			}
		}
		
		$arrreturn['pk'] = $pk;
		$arrreturn['id_success'] = $successUpdate;
		$arrreturn['id_failed'] = $failedUpdate;
		if(!count($successUpdate) && !count($failedUpdate)){
			unset($arrreturn[$table]);
		}
		return $arrreturn;
	}
   

    /**
	 * Prolog
	 * Synchronization initialization
	 */
	function prolog($start=false,$tarik=false){
		global $enableTestSession;
		
		$sekolah_id = $this->sekolah_id;


		$kode_registrasi = $this->kode_registrasi;
		$username = $this->username;
		
		$id_instalasi = $this->idInstalasi();
		
		if(!$start){
				
			if($tarik){
				$this->resetTableProgress();
				$this->statusProgress("Memulai Proses Tarik data dari server.");
				$isstart = 2;
				
				$hasilcek = 0;
			}
			else{
				$this->resetTableProgress();
				$this->statusProgress("Memulai sinkronisasi.");
				$isstart = 0;
				
				$hasilcek = 0;

				$npsn = $this->conn->GetOne("select npsn from sekolah where sekolah_id = '$sekolah_id'");
				$params = array("sekolah","prasarana","ptk","peserta_didik", "rombongan_belajar", "pembelajaran", "nilai");
                # harus di buka jika prod	
				if(!$enableTestSession){
					foreach ($params as $param) {
						$this->statusProgress("Melakukan pengecekan validasi data ".str_replace('_', ' ', $param));
					    $hasilcek = cek_validasi($npsn, $param,$username);

						    if($hasilcek != 0){
						       $this->halt("<strong>Proses Sinkronisasi dihentikan karena masih terdapat data <font color=red>invalid</font>.
						       	<br> Untuk lebih detail, silahkan cek di halaman ".'<a href="http://localhost:5774/#validasi" target="_top">validasi Front End</a>'.".</strong>");
						    }
					}
				}

			}
			
			$ket_link = $this->conn->GetOne("select ket_link from instalasi where id_instalasi = '$id_instalasi'");
			if($ket_link == '' or empty($ket_link)){
					$ket_link = $this->conn->GetOne("select  uuid_generate_v4();");
					$query = "update instalasi set ket_link = '$ket_link' where id_instalasi = '$id_instalasi'";
					$this->conn->Execute($query);
				}
		}
		else{
			$this->statusProgress("Memulai Registrasi.");
			$isstart = 1;
	
		}
					if(DEBUG){
						echo "<pre>";
						echo "<h1>Prolog id_instalasi : $id_instalasi</h1><br>";	
						echo "<h1>Prolog Data link : $ket_link</h1><br>";	
						echo $sekolah_id."<br>";
						echo "</pre>";
					}
 			
		$max_begin_sync = $this->conn->GetOne("select max(begin_sync) from sync_log where end_sync is not null and id_instalasi = '$id_instalasi'");
		
		$kode_wilayah = $this->conn->GetOne("select kode_wilayah from sekolah where sekolah_id = '$sekolah_id'");
		
		$total_sync_sucess = $this->conn->GetOne("select count(*) from sync_log a join instalasi b on a.id_instalasi = b.id_instalasi
		where date_part('day',age(now(), begin_sync))=0 
		and end_sync is not null 
		and alamat_ip not like '%PREF%' 
		and sekolah_id='$sekolah_id'");
		
		$this->total_sync_sucess=$total_sync_sucess;
		
		$total_sync = $this->conn->GetOne("select count(*) from sync_log  a join instalasi b on a.id_instalasi = b.id_instalasi
		where date_part('day',age(now(), begin_sync))=0 
		and sekolah_id='$sekolah_id'");
		
		$total_data = 0;
	
		
		$param = array(
		'date_local'=>$this->udate('Y-m-d H:i:s.u'),
		'max_begin_sync'=>$max_begin_sync,
		'versi'=>VERSI,
		'total_data'=>$total_data,
		'username'=>$username,
		'total_sync_sucess'=>$total_sync_sucess,
		'total_sync'=>$total_sync,
		'kode_registrasi'=>$kode_registrasi,
		'kode_wilayah'=>$kode_wilayah,
		'id_instalasi'=>$id_instalasi,
		'ket_link'=>$ket_link,
		'isstart'=>$isstart
		);

		$this->statusProgress("Memulai Proses...");

		$result = $this->curlSendIterasi('prolog',$param);

		$this->statusProgress("Memulai Proses prolog...");

		if ($result['halt']) {
			$this->halt($result['error_desc']);
		}
		$result = $result['data'];
		$begin_sync = $result['begin_sync'];
		$token = $result['token'];
		$chunk_local = $result['chunk_local'];
		$chunk_server = $result['chunk_server'];
		$ip_client = $result['ip'];
		$smtp = $result['smtp'];
		$queries = $result['queries'];
		$iterasi_internal_error = $result['iterasi_internal_error'];
		$sleep = $result['sleep'];
		$schema_sync_local = $result['schema_sync_local'];
		$iterasi_timeout = $result['iterasi_timeout'];
		$pengguna_id = $this->pengguna_id;
		$semester_aktif = $result['semester_aktif'];
		$this->dbAddr = $result['pakaiData'];

		// Handshake crypto v2: server lama tidak mengirim field ini -> tetap mode v1 penuh
		$this->crypto_v2 = false;
		$this->session_key_v2 = null;
		$this->sync_endpoint_v2 = null;
		if (!empty($result['crypto_v2'])) {
			$session_key = isset($result['session_key']) && is_string($result['session_key'])
				? base64_decode($result['session_key'], true)
				: false;
			// Kunci sesi wajib raw binary tepat 32 byte; selain itu anggap v2 tidak tersedia
			if ($session_key !== false && strlen($session_key) === 32) {
				$this->crypto_v2 = true;
				$this->session_key_v2 = $session_key;
				$this->sync_endpoint_v2 = (isset($result['sync_endpoint']) && is_string($result['sync_endpoint']) && $result['sync_endpoint'] !== '')
					? $result['sync_endpoint']
					: '/sync';
			}
		}
	
		if(!$max_begin_sync){
			$max_begin_sync = $result['default_max_tgl'];
		}
		
		$this->executeQueries($queries);

		$this->begin_sync=$begin_sync;
		$this->token=$token;
		$this->ip_client=$ip_client;
		$this->max_begin_sync=$max_begin_sync;
		$this->schema_sync_local=$schema_sync_local;
		$this->iterasi_internal_error=$iterasi_internal_error;
		$this->iterasi_timeout=$iterasi_timeout;
		$this->ssleep=$sleep;
		$this->chunk_local=$chunk_local;
		$this->chunk_server=$chunk_server;
		$this->semester_aktif=$semester_aktif;
				
		if(!$start){
			$this->InsertBeginSync();
		}
		
	}

	/**
	 * Prolog
	 * Synchronization initialization
	 */
	function dataConflict($err_msg, $data, $schema, $table, $struktur, $i=false){
		global $schema_sync;
		if($this->schema_sync_local && is_array($this->schema_sync_local)){
			$schema_sync = $this->schema_sync_local;
		}
		$schemas = " kcu.table_schema in ('".implode("', '",$schema_sync)."')" ;
		$this->statusProgress('Menangani konflik pada data ['.ucwords(str_replace('_',' ',$table)).']');
		
		
		if($i===false)
			$i = Config::$iterasi_get_parent;
	
		if(DEBUG){
			echo "<h1>Data Conflict</h1><pre>";
			var_dump($err_msg);
			echo "</pre>";
		}

		
		if (strstr($err_msg, 'violates foreign key constraint') && $i) {
			$exp_error = explode("\n", $err_msg);
			$err_msg = $exp_error[0];
			$err_detail = $exp_error[1];
			
			$str = str_replace(array('insert or update on table',' ','"','ERROR:'),'',$err_msg);
			$arr = explode('violatesforeignkeyconstraint',$str);
			$fk_name = $arr[1];
			
			#get column parent
			$sql = "SELECT kcu.column_name as child_column_name, 
			ccu.table_name AS table_name,
			ccu.table_schema AS table_schema,
			ccu.column_name AS column_name
			FROM information_schema.key_column_usage AS kcu
			JOIN information_schema.constraint_column_usage AS ccu
			ON ccu.constraint_name = kcu.constraint_name
			WHERE $schemas and kcu.constraint_name='$fk_name'	 ";
			$rows = $this->conn->GetArray($sql);
			
			$columns = array_keys($struktur);
			$fk_arr  = array();
			foreach($rows as $row){
				$key = $row['column_name'];
				$key1 = $row['child_column_name'];
				$key2 = array_search($key1, $columns);
				$schema_parent = $row['table_schema'];
				$table_parent = $row['table_name'];
				$fk_arr[$key]=$data[$key2];
			}
			
			$param['fk_arr']=$fk_arr;
			$param['table']=$table_parent;
			$param['schema']=$schema_parent;
			$this->statusProgress('Mencari relasi konflik ['.ucwords(str_replace('_',' ',$table_parent)).']...');
				
			$result = $this->curlSendIterasi("get_data_parent",$param);
			
			$struktur_parent = $result['data'][$table_parent]['columns'];
			
			$key_data = key($result['data'][$table_parent]['rows']);
			$data_parent = $result['data'][$table_parent]['rows'][$key_data];
			
			$query = $this->sqlUpsert($table_parent, $data_parent, $struktur_parent, $schema_parent);
			
			if(DEBUG){
				echo "<h1>Data Conflict : tb=> $table_parent ($fk_name)</h1><pre>";
				var_dump($query);
				echo "</pre>";
			}
			
			$this->conn->Execute($query);
			if($this->conn->ErrorNo()){
				$err_msg =  $this->conn->ErrorMsg();
				$this->logSync($query."\n".$err_msg);
				$i--;
				$this->statusProgress('Relasi konflik berantai terdeteksi, melanjutkan penanganan...');

				$this->dataConflict($err_msg, $data_parent, $schema_parent, $table_parent, $struktur_parent, $i);
			}
			
			$query = $this->sqlUpsert($table, $data, $struktur, $schema);
			$this->conn->Execute($query);
			
			if(!$this->conn->ErrorNo()){
				return true;
			}
		}

		
		if(strstr($err_msg,'with unique index')){
			$rows = $this->conn->GetArray("select
				t.relname as table_name,
				i.relname as index_name, 
				a.attname as column_name
			from
				pg_class t,
				pg_class i,
				pg_index ix,
				pg_attribute a
			where
				t.oid = ix.indrelid
				and i.oid = ix.indexrelid
				and a.attrelid = t.oid
				and a.attnum = ANY(ix.indkey)
				and t.relkind = 'r'
				and i.relname like '%unique%'
				and t.relname = '$table'
			order by
				t.relname,
				i.relname");
				
			$colWhereArr = array();
			
			$columns = array_keys($struktur);
			$fk_arr  = array();
			foreach($rows as $row){
				$key = $row['column_name'];
				$key1 = array_search($key, $columns);
				
				if($data[$key1] === null){
					$value = 'null';
				}else{
					$value = "'".str_replace("'","''",$data[$key1])."'";
				}
				
				$colWhereArr[]=$key."=".$value."";
			}
			
			$queryWhere = implode(" and ", $colWhereArr);
			if($queryWhere){
				$query = "delete from $schema.$table where $queryWhere";
				
				$this->conn->Execute($query);
				
				if($this->conn->ErrorNo()){
					$err_msg =  $this->conn->ErrorMsg();
					$this->logSync($query."\n".$err_msg);
					return false;
				}
				
				$query = $this->sqlUpsert($table, $data, $struktur, $schema);
				$this->conn->Execute($query);
				
				if(!$this->conn->ErrorNo()){
					return true;
				}
			}
		}
	
		
		if(strstr($err_msg,'violates unique constraint')){
			return true;
		}

		return false;
	}
	
	/**
	 * Epilog
	 * Synchronization finalization
	 */
	function epilog($start=false){	
		$this->statusProgress("Mengakhiri Proses.");
		
		
		$begin_sync = $this->beginSync();
		$max_begin_sync = $this->max_begin_sync;
		$total_sync_sucess = $this->total_sync_sucess;
		$id_instalasi = $this->id_instalasi;
		$sekolah_id = $this->sekolah_id;
		
		$c_pd_baru = $this->conn->GetOne("select count(*) from peserta_didik_baru a
		join ref.tahun_ajaran b on a.tahun_ajaran_id = b.tahun_ajaran_id
		where a.sekolah_id = '$sekolah_id' 
		and a.sudah_diproses = 0 
		and b.periode_aktif = 1
		and a.soft_delete = 0");
		
		$c_ptk_baru = $this->conn->GetOne("select count(*) from ptk_baru a
		join ref.tahun_ajaran b on a.tahun_ajaran_id = b.tahun_ajaran_id
		where a.sekolah_id = '$sekolah_id' 
		and a.sudah_diproses = 0 
		and b.periode_aktif = 1
		and a.soft_delete = 0");
		
		$result = $this->curlSendIterasi('epilog',
			array(
				'id_instalasi'=>$id_instalasi,
				'begin_sync'=>$begin_sync,
				'max_begin_sync'=>$max_begin_sync,
				'c_pd_baru'=>$c_pd_baru,
				'c_ptk_baru'=>$c_ptk_baru,
				'total_sync_sucess'=>$total_sync_sucess
				)
		);
		
		if ($result['halt']) {
			$this->halt($result['error_desc']);
		}
		$result = $result['data'];
		$end_sync = $result['end_sync'];
		$message = $result['message'];
		$queries = $result['queries'];

		$count_table = $result['count_table'];
		$pengguna_id = $this->pengguna_id;
		
		@header_remove('Set-Cookie');
		@session_start();
		unset($_SESSION[LOGIN]['send_all']);
		unset($_SESSION[LOGIN]['get_all']);
		session_write_close();
	
		if (sizeof($queries)  > 0 OR !empty($queries)) {
					$this->executeQueries($queries);
		}

		
		if($start){
			if($this->instalasi){
				$id_instalasi = $this->instalasi['id_instalasi'];
				$cek = $this->conn->GetOne("select 1 from instalasi where id_instalasi = '$id_instalasi'");
				if(!$cek){
					$sql_insert = $this->insertSql("instalasi",$this->instalasi);
					$this->conn->Execute($sql_insert);
				}
			}

			$this->InsertBeginSync(1);	
		}
			$this->InsertEndSync($end_sync);
		
			$this->countTable($count_table,$message);
			
			$this->lastMessage($message);
			
			if($this->error_sql){
				$this->sendLogFile();
			}
		
	}

    function encodeKoreg($kodereg){
	return strtoupper(base_convert($kodereg,10,32));
    }
    function decodeKoreg($kodereg){
        return base_convert($kodereg,32,10);
    }

    
	
}
