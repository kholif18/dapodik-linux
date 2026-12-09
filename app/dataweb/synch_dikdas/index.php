<?php

ob_implicit_flush(1);
set_time_limit(0);

@session_start();
$earlyAct = isset($_REQUEST['act']) ? $_REQUEST['act'] : '';
$syncKey = defined('SYNC') ? SYNC : 'SYNC';
if (!isset($_SESSION[$syncKey]) || !is_array($_SESSION[$syncKey])) {
	$_SESSION[$syncKey] = array();
}
$syncProfileEnabled = ((isset($_GET['perf']) && $_GET['perf'] === '1') || getenv('SYNC_PROFILE_INDEX') === '1');
$syncProfileStart = microtime(true);
$syncProfileLast = $syncProfileStart;
$syncProfileMarks = array();
$syncProfileLogDir = __DIR__.DIRECTORY_SEPARATOR.'log';
$syncProfileMark = function($label) use (&$syncProfileEnabled, &$syncProfileStart, &$syncProfileLast, &$syncProfileMarks) {
	if (!$syncProfileEnabled) {
		return;
	}
	$now = microtime(true);
	$syncProfileMarks[] = array(
		'label' => (string)$label,
		'elapsed_ms' => round(($now - $syncProfileStart) * 1000, 2),
		'delta_ms' => round(($now - $syncProfileLast) * 1000, 2),
		'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
	);
	$syncProfileLast = $now;
};

if ($syncProfileEnabled) {
	register_shutdown_function(function() use (&$syncProfileStart, &$syncProfileMarks, &$syncProfileLogDir) {
		$now = microtime(true);
		$summary = array(
			'ts' => date('Y-m-d H:i:s'),
			'uri' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '',
			'method' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '',
			'total_ms' => round(($now - $syncProfileStart) * 1000, 2),
			'marks' => $syncProfileMarks,
		);
		if (!is_dir($syncProfileLogDir)) {
			@mkdir($syncProfileLogDir);
		}
		@file_put_contents($syncProfileLogDir.DIRECTORY_SEPARATOR.'index_perf_'.date('Y-m-d').'.log', json_encode($summary).PHP_EOL, FILE_APPEND | LOCK_EX);
	});
}

// Jalur ultra-awal: endpoint ringan tanpa bootstrap penuh.
if ($earlyAct === 'cekValidasi') {
	while (ob_get_level() > 0) {
		ob_end_clean();
	}
	if (!headers_sent()) {
		header('Content-Type: application/json; charset=UTF-8');
	}
	$syncSession = isset($_SESSION[$syncKey]) && is_array($_SESSION[$syncKey]) ? $_SESSION[$syncKey] : array();

	$validationDone = !empty($syncSession['validation_done']);
	$validationInvalid = isset($syncSession['validation_invalid']) ? (int)$syncSession['validation_invalid'] : 0;
	$syncStatus = isset($syncSession['status']) ? (string)$syncSession['status'] : '';

	if ($validationDone) {
		unset($_SESSION[$syncKey]['validation_done']);
	}

	echo json_encode(array(
		'success' => $validationDone,
		'validation_done' => $validationDone,
		'validation_invalid' => $validationInvalid,
		'status' => $syncStatus,
	));
	exit();
}

if (isset($_GET['partial']) && $_GET['partial'] === 'changes') {
	while (ob_get_level() > 0) {
		ob_end_clean();
	}
	if (!headers_sent()) {
		header('Content-Type: text/html; charset=UTF-8');
	}
	include_once __DIR__.'/includes/views/sync-helpers.php';
	$dataLog = array();
	if (isset($_SESSION[$syncKey]['cache_data_log']['data']) && is_array($_SESSION[$syncKey]['cache_data_log']['data'])) {
		$dataLog = $_SESSION[$syncKey]['cache_data_log']['data'];
	}
	$page_changes = isset($_GET['pc']) ? (int)$_GET['pc'] : 1;
	renderChangeLogBlock($dataLog, $page_changes, 5, $_GET);
	exit();
}

require('sinkronisasi.php');
require_once('core/SyncClientConfig.php');
require_once('core/SyncTestSession.php');
include_once __DIR__.'/includes/views/sync-helpers.php';
$syncProfileMark('requires-loaded');
// Dokumentasi maintenance: lihat DOKUMENTASI_SINKRONISASI.md

$sync = new Sync();
@session_start();

if (!isset($_SESSION[LOGIN]) || !is_array($_SESSION[LOGIN])) {
	$_SESSION[LOGIN] = array();
}
if (!isset($_SESSION[SYNC]) || !is_array($_SESSION[SYNC])) {
	$_SESSION[SYNC] = array();
}

$_SESSION[LOGIN] = array_merge(array(
	'sekolah_id' => '',
	'pengguna_id' => '',
	'kode_registrasi' => '',
	'id_instalasi' => '',
	'peran_id' => 0,
	'username' => '',
	'isLogin' => 0,
	'message' => '',
), $_SESSION[LOGIN]);

$_SESSION[SYNC] = array_merge(array(
	'status' => '',
	'err' => null,
	'token' => '',
	'prefilled' => false,
	'synced' => false,
	'time_sync' => '',
	'info_data' => array(),
), $_SESSION[SYNC]);

@unlink('dataAll');
$conn = Factory::getConn();
$syncProfileMark('db-connection-ready');

$picSync = false;

// Proses 1: Persiapan direktori log bila request aktif
if (!empty($_REQUEST) && !file_exists("log")) {
	mkdir("log");
}

// Proses 2: Routing aksi utama dari request
$act = isset($_REQUEST['act']) ? (string)$_REQUEST['act'] : '';
$integrasiRequested = isset($_REQUEST['integrasi']) && (string)$_REQUEST['integrasi'] === '1';

// Guard anti-hang: halaman biasa tidak boleh berjalan tanpa batas waktu.
$longRunningActs = array('tarikData', 'syncALL', 'sync1', 'push', 'prefill', 'updateVersi', 'registrasi', 'register', 'dataOffline');
if (!in_array($act, $longRunningActs, true)) {
	set_time_limit(60);
}

if (empty($act) || $integrasiRequested) {
	unset($_SESSION[SYNC]['synced']);
}

// Proses 3: Jalankan mode integrasi bila diminta
if ($integrasiRequested) {
	$sync->integrasi();
}

/*****************************************************************************************************
*********************************guard mode test session**********************************************
******************************************************************************************************/
logSyncTestSessionModeWarnings();
$enableTestSession = isSyncTestSessionEnabled();

/*****************************************************************************************************
*********************************untuk keperluan test*************************************************
******************************************************************************************************/

if($enableTestSession){
	$syncTestFixture = getSyncTestSessionFixture();
	$_SESSION['sekolah_id'] 	= $_SESSION[LOGIN]['sekolah_id'] = $syncTestFixture['sekolah_id'];
	$_SESSION['pengguna_id'] 	= $_SESSION[LOGIN]['pengguna_id'] = $syncTestFixture['pengguna_id'];
	$kode_registrasi 			= $_SESSION[LOGIN]['kode_registrasi'] = $syncTestFixture['kode_registrasi'];
	$id_instalasi 				= $_SESSION[LOGIN]['id_instalasi'] = $syncTestFixture['id_instalasi'];
	
	$sekolah_id 				= $_SESSION[LOGIN]['sekolah_id'];
	$pengguna_id 				= $_SESSION['pengguna_id'];
	if(!isset($_SESSION[SYNC]['status'])){
		$_SESSION[SYNC]['status'] = '';
	}
	$_SESSION[LOGIN]['pengguna'] = $_SESSION[LOGIN]['username'] = $syncTestFixture['username'];
	$_SESSION[LOGIN]['isLogin'] = 1;
}


/*****************************************************************************************************
*********************************Akhir keperluan test*************************************************
******************************************************************************************************/

// Cache pengecekan koneksi agar tidak fsockopen di setiap request halaman
$isConnectCacheTtl = 30; // detik
$isConnect = null;
if (isset($_SESSION[SYNC]['cache_is_connect']) && is_array($_SESSION[SYNC]['cache_is_connect'])) {
	$cachedConn = $_SESSION[SYNC]['cache_is_connect'];
	if (isset($cachedConn['ts']) && (time() - (int)$cachedConn['ts'] <= $isConnectCacheTtl) && isset($cachedConn['value'])) {
		$isConnect = (bool)$cachedConn['value'];
	}
}
if ($isConnect === null) {
	if ($act === 'selesai') {
		$isConnect = true;
	} else {
		$isConnect = $sync->isConnect();
	}
	$_SESSION[SYNC]['cache_is_connect'] = array(
		'ts' => time(),
		'value' => $isConnect ? 1 : 0,
	);
}
$syncProfileMark('connect-check-ready');
$_SESSION['sekolah_id'] = $_SESSION[LOGIN]['sekolah_id'];
$pengguna_id 			= $_SESSION['pengguna_id'] = $_SESSION[LOGIN]['pengguna_id'];
$sekolah_id 			= $_SESSION[LOGIN]['sekolah_id'];
$kode_registrasi 		= $_SESSION[LOGIN]['kode_registrasi'];
$id_instalasi 			= $_SESSION[LOGIN]['id_instalasi'];
$peran 					= $_SESSION[LOGIN]['peran_id'];
if(!isset($_SESSION[SYNC]['status'])){
	$_SESSION[SYNC]['status'] = '';
}
$_SESSION[LOGIN]['pengguna'] = $_SESSION[LOGIN]['username'];
$kirim =  0;

if(empty(pg_escape_string($_REQUEST['kirim'])) || pg_escape_string($_REQUEST['kirim']) == '0'){
	$kirim =  0;
}else{
	$kirim = pg_escape_string($_REQUEST['kirim']);
}

if(empty($_SESSION[LOGIN]['pengguna_id'])){
	$_SESSION[LOGIN]['registrasi_pengguna']=true;
}else{
	$_SESSION[LOGIN]['registrasi_pengguna']=false;
}
$err='';
$invalid = 0;
$rsSekolah = array(
	'sekolah_id' => '',
	'npsn' => '',
	'nama' => '',
	'alamat_jalan' => '',
	'desa_kelurahan' => '',
	'pengguna_id' => '',
);
//variable-variable yang di set
if($kode_registrasi) {
	$sekolahCacheKey = 'cache_rs_sekolah_'.(string)$kode_registrasi;
	$rsSekolah = isset($_SESSION[LOGIN][$sekolahCacheKey]) && is_array($_SESSION[LOGIN][$sekolahCacheKey])
		? $_SESSION[LOGIN][$sekolahCacheKey]
		: array();
	if (empty($rsSekolah)) {
		$rsSekolah = $conn->getRow("SELECT sekolah_id,npsn,nama,alamat_jalan,desa_kelurahan FROM sekolah WHERE kode_registrasi = '$kode_registrasi'");
		if (is_array($rsSekolah) && !empty($rsSekolah['sekolah_id'])) {
			$_SESSION[LOGIN][$sekolahCacheKey] = $rsSekolah;
		}
	}
	if(!empty($rsSekolah['sekolah_id']))
    {

	$_SESSION[LOGIN]['sekolah_id'] 			= strtolower($rsSekolah['sekolah_id']);
	$_SESSION[LOGIN]['nama_sekolah'] 		= $rsSekolah['nama'];
	$_SESSION[LOGIN]['kode_registrasi'] 	= $kode_registrasi;
	$_SESSION[LOGIN]['pengguna_id'] 		= $pengguna_id;
	$_SESSION[LOGIN]['pengguna']			= $_SESSION[LOGIN]['username'];
	$_SESSION[LOGIN]['nama_pengguna'] 		= '';	
	$kode_registrasi						= $kode_registrasi;
	$sekolah_id								= $rsSekolah['sekolah_id'];
    }
}

// Proses 4: Handler aksi sinkronisasi dan autentikasi
if($act == 'registrasi'){
	// Awal proses: registrasi perangkat/aplikasi
	$sync->registrasi();
	die();
}elseif ($act == 'tarikData') {
	unset($_SESSION[SYNC]['conflict_summary']);
	// Awal proses: tarik data dari server
	if (!$sekolah_id || !$kode_registrasi ) {
		exit('Sekolah dan Kode Registrasi belum didefinisikan');
	}
	
	$time_start = microtime(true);
	session_start();
	$_SESSION[SYNC]['status'] = "Proses Tarik Data";
	session_write_close();
		
	
	try{
		$err = $sync->tarikData($sekolah_id, $kode_registrasi, $pengguna_id);
	}catch(exception $e){
		$errors_db = "[".date("Y-m-d H:i:s")."]"."\n".$e->getTraceAsString()."\n\n";
		file_put_contents("log/errors_db.log", $errors_db, FILE_APPEND | LOCK_EX);
		$err = 122;
	}
	exit();
}elseif ($act == 'syncALL') {
	// Awal proses: sinkronisasi dua arah
	unset($_SESSION[SYNC]['conflict_summary']);
	if (!$sekolah_id || !$kode_registrasi ) {
		exit('Sekolah dan Kode Registrasi belum didefinisikan');
	}

	$time_start = microtime(true);
	session_start();
	$_SESSION[SYNC]['status'] = "Proses Sinkronisasi";
	session_write_close();
		
	
	try{
		$err = $sync->sinkronisasi($sekolah_id, $kode_registrasi, $pengguna_id);
	}catch(exception $e){
		$errors_db = "[".date("Y-m-d H:i:s")."]"."\n".$e->getTraceAsString()."\n\n";
		file_put_contents("log/errors_db.log", $errors_db, FILE_APPEND | LOCK_EX);
		$err = 122;
	}
	exit();
}elseif ($act == 'sync1') {
	// Awal proses: sinkronisasi mode khusus (main_temp)
	include "function/main_temp.php";
	if (!$sekolah_id || !$kode_registrasi) {
		exit('Sekolah dan Kode Registrasi belum didefinisikan');
	}
	
	$time_start = microtime(true);
	session_start();
	$_SESSION[SYNC]['status'] = "Proses Sinkronisasi";
	session_write_close();
		
	try{
		$err = $sync->sinkronisasi($sekolah_id, $kode_registrasi, $pengguna_id);
	}catch(exception $e){
		$errors_db = "[".date("Y-m-d H:i:s")."]"."\n".$e->getTraceAsString()."\n\n";
		file_put_contents("log/errors_db.log", $errors_db, FILE_APPEND | LOCK_EX);
		$err = 122;
	}
	
	exit();
}
elseif($act == 'reregister') {
	// Awal proses: reset status registrasi pengguna
	$_SESSION[LOGIN]['registrasi_pengguna']=true;
	$_SESSION[SYNC]['reregistrasi']=true;
}
elseif($act == 'login') {
	// Awal proses: login ulang (saat ini diarahkan ke logout)
	//$sync->login();
	$sync->logout();
}
elseif($act == 'dataOffline') {
	// Awal proses: mode data offline
	$sync->dataOffline();
}
elseif($act == 'register'){
	// Awal proses: registrasi akun/token
	$sync->register();
}
elseif($act == 'logout') {
	// Awal proses: logout pengguna
	$sync->logout();
}
elseif($act == 'prefill') {
	// Awal proses: prefill data
	$sync->prefill();
}
elseif($act == 'push') {
	// Awal proses: push data lokal ke server
	$sync->push();
}
elseif($act == 'selesai'){
	// Awal proses: finalisasi hasil sinkronisasi
	if(!empty($_SESSION[SYNC]['message_126'])){
		$ListErr[126] = $_SESSION[SYNC]['message_126'];
	}
	$err = isset($_SESSION[SYNC]['err']) ? $_SESSION[SYNC]['err'] : null;
	if($err==125 && !empty($_SESSION[SYNC]['message_125'])){
		$ListErr[125] = str_replace('enam jam',$_SESSION[SYNC]['message_125'],$ListErr[125]);
	}
}
elseif($act == 'updateVersi'){
	// Awal proses: update versi file sinkronisasi
	getupdate();
}
$syncProfileMark('action-routing-ready');

$isLogin = !empty($_SESSION[LOGIN]['isLogin']);

// Halaman hasil (?act=selesai) dibuka lewat redirect browser tepat setelah proses
// sinkronisasi/tarik data yang berjalan lama selesai. Sesi PHP bawaan terbukti bisa
// basi saat dibaca dari request lain (lihat SyncLogger::snapshotProgress()), jadi
// utamakan file snapshot progres (jika ada dan lebih baru) untuk info_data, waktu
// proses, dan pesan hasil akhir supaya halaman ini tidak menampilkan info yang
// ketinggalan zaman dari percobaan sebelumnya.
if ($act === 'selesai' && session_id()) {
	$resultProgressFile = 'log/progress/progress_' . session_id() . '.json';
	if (file_exists($resultProgressFile)) {
		$rawResultJson = @file_get_contents($resultProgressFile);
		$resultSnapshot = $rawResultJson !== false ? json_decode($rawResultJson, true) : null;
		if (is_array($resultSnapshot)) {
			if (isset($resultSnapshot['info_data']) && is_array($resultSnapshot['info_data'])) {
				$_SESSION[SYNC]['info_data'] = $resultSnapshot['info_data'];
			}
			if (isset($resultSnapshot['time_sync'])) {
				$_SESSION[SYNC]['time_sync'] = $resultSnapshot['time_sync'];
			}
			if (isset($resultSnapshot['_login_message'])) {
				$_SESSION[LOGIN]['message'] = $resultSnapshot['_login_message'];
			}
		}
		// Sudah dipakai untuk memuat halaman hasil kali ini; session sekarang jadi
		// sumber kebenaran (dan sudah kita jaga agar tidak terhapus saat reload --
		// lihat blok "info_data" di bawah), jadi file sementara ini aman dibersihkan.
		@unlink($resultProgressFile);
	}
}

// Proses 5: Hitung data perubahan (menggunakan cache session)
$dataLog = getSyncChangeLogData($sync, $sekolah_id, $act);

// Data hasil sinkronisasi diprioritaskan dari session agar tidak membaca file log berat di setiap request.
$logSync = (isset($_SESSION[SYNC]['info_data']) && is_array($_SESSION[SYNC]['info_data'])) ? $_SESSION[SYNC]['info_data'] : array();
$has_sync_data = is_array($logSync) && count($logSync);
$syncProfileMark('sync-data-ready');
// echo "<pre>".print_r($logSync,true)."</pre>";

// Proses 6: Normalisasi error sinkronisasi di session
if(!empty($_SESSION[SYNC]['err'])){
	if($act != 'syncALL'){
		unset($_SESSION[SYNC]['err']);
	} else {
		$err = 124;
		unset($_SESSION[SYNC]['err']);
	}
}

// Helper function untuk logging error
function logError($exception) {
	$errors_db = "[".date("Y-m-d H:i:s")."]\n".$exception->getTraceAsString()."\n\n";
	file_put_contents("log/errors_db.log", $errors_db, FILE_APPEND | LOCK_EX);
}

// Proses 8: Muat helper sinkronisasi untuk formatting, tabel, dan pagination
include_once __DIR__.'/includes/views/sync-helpers.php';
$syncProfileMark('render-start');
?>
<html>
<head>
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<title>SINKRONISASI</title>
<!--- --->
<link rel="preload" href="includes/fonts/glyphicons-halflings-regular.woff" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" type="text/css" href="includes/css/bootstrap.css">
<link rel="stylesheet" type="text/css" href="includes/css/style.css">
<script type="text/javascript" src="includes/js/jquery.js"></script>
<script type="text/javascript" src="includes/js/easyui.js"></script>
<link rel="stylesheet" type="text/css" href="includes/css/sync-modern.css">

</head>
<body>
		<?php 
		$msgLogin = '';
		if (empty($_SESSION[SYNC]['token'])) {
		?>
		<div id="tab1">
		  <form name="interface" id="interface" method="post" enctype="multipart/form-data">
		    <? if(!$isLogin and $msgLogin == '') { ?>
		    <div class="col-lg-12">
		      <div class="table-info"><i class="glyphicon glyphicon-log-in"></i> DATA SEKOLAH TIDAK LENGKAP</div>
		      		<h4 style='color:#dc2626; text-align:center'> Silahkan relogin aplikasi Anda, karena waktu sesi Anda sudah habis. <br/>
		          		Proses sinkronisasi dihentikan !</h4>
		    </div>
		    <? } elseif($isLogin and $msgLogin == '') { ?>
		    <div style="clear:both"></div>
		    <div class="col-lg-8">
		      <div class="school-info-card"><div class="school-info-header"><i class="glyphicon glyphicon-home"></i><span>Identitas Sekolah</span></div><div class="school-info-body"><div class="school-logo"><img src="includes/images/LOGO DAPODIK MANUAL( Transparant)-01.png" alt="Logo Dapodik"></div><div class="school-details">
		      <div class="detail-row"><div class="detail-label">NPSN Sekolah</div><div class="detail-value"><?= $rsSekolah['npsn']?></div></div><div class="detail-row"><div class="detail-label">Nama Sekolah</div><div class="detail-value"><?= $rsSekolah['nama']?></div></div><div class="detail-row"><div class="detail-label">Alamat Sekolah</div><div class="detail-value"><?= $rsSekolah['alamat_jalan']?></div></div><div class="detail-row"><div class="detail-label">Desa Kelurahan</div><div class="detail-value"><?= $rsSekolah['desa_kelurahan']?></div></div></div></div></div>
		    </div>
		    <? } elseif($msgLogin != '') { ?>
		    <div class="col-lg-8">
			    <table width="100%">
			      <tr>
			        <td class="cloud"><?= $msgLogin?></td>
			      </tr>
			    </table>
			</div>
		    <? } ?>
		    <?  if($isLogin) { ?>
		    <div class="col-lg-4">
		      <div  <? if($isConnect) { ?>class="alert alert-success"<? } else { ?> class="alert alert-danger" <? } ?>style="font-size: 15px;" >&nbsp;&nbsp;&nbsp;<i class="glyphicon glyphicon-transfer"></i>  KONEKSI DENGAN SERVER :
		        <? if($isConnect) { ?>
		        <b style="color: #059669; font-size: 15px; padding: 0px 3px; border-radius: 3px 3px 3px 3px; text-shadow: 0 0 3px white;">TERHUBUNG</b>
		        <? } else { ?>
		        <b style="color: #dc2626; font-size: 15px; padding: 0px 3px; border-radius: 3px 3px 3px 3px; text-shadow: 0 0 3px white;">BELUM TERHUBUNG</b>
		        <? } ?>
		      </div>
		      <div class="panel-body">
		        <center>
		        <? if(($rsSekolah['pengguna_id'])<>($_SESSION[LOGIN]['pengguna_id']) && $picSync===true){ ?>
		        <h4 style='color:#dc2626; text-align:center'> Yang berhak untuk melakukan sinkronisasi hanya Kepala sekolah. <br/>
		          Anda tidak berhak untuk melakukan sinkronisasi !</h4>
		        <?php
			  }else{
			  	if($_SESSION[SYNC]['synced'] === true) {
					if($err < 11 && $err !== null  && $err !== false){?>
		        		Data telah diperbarui <?= xFormatDateInd(date('Y-m-d'))?>
		    	<? 		}
		    	}else{
				$lastSyncCacheKey = 'cache_last_sync_'.(string)$id_instalasi;
				$last_sync = isset($_SESSION[SYNC][$lastSyncCacheKey]) ? $_SESSION[SYNC][$lastSyncCacheKey] : null;
				if ($last_sync === null) $last_sync = '';
				if(!empty($last_sync)){
					echo "<br>Sinkronisasi terakhir dilakukan pada <b>".xFormatDateInd($last_sync,true,'','-',true)."</b><br/>";
				}?>
				<?PHP
						$invalid = 0;
						$counter = 0;
						$peran = 10;
						/**/
						$cek_akun_kepsek = 0;
						$kepsek_email = 0;
						// Query validasi ini berat dan tidak diperlukan saat render halaman normal.
						$skipHeavyValidationQueries = false;

						if(!$skipHeavyValidationQueries){
						$cek_akun_kepsek = $conn->GetOne("select COUNT(1)
										from tugas_tambahan
										join ptk on tugas_tambahan.ptk_id = ptk.ptk_id
										join ptk_terdaftar on ptk.ptk_id = ptk_terdaftar.ptk_id
										join sekolah on ptk_terdaftar.sekolah_id = sekolah.sekolah_id
										join ref.jenis_ptk jp  on jp.jenis_ptk_id = ptk_terdaftar.jenis_ptk_id
										join ref.jabatan_tugas_ptk  jtp  on tugas_tambahan.jabatan_ptk_id = jtp.jabatan_ptk_id
										left join man_akses.pengguna pg  on pg.ptk_id = ptk.ptk_id
										left join man_akses.role_pengguna rp  on pg.pengguna_id = rp.pengguna_id
										left join man_akses.peran  on rp.peran_id = peran.peran_id
										where
											tugas_tambahan.soft_delete = 0
											and tugas_tambahan.sekolah_id = ptk_terdaftar.sekolah_id
											and tugas_tambahan.tst_tambahan is null
											and ptk.soft_delete = 0
											and ptk_terdaftar.jenis_keluar_id is null
											and ptk_terdaftar.soft_delete = 0
											and sekolah.sekolah_id = '$sekolah_id'
											and ((ptk_terdaftar.jenis_ptk_id = 91 and tugas_tambahan.jabatan_ptk_id in (2, 151, 152, 253)) or tugas_tambahan.jabatan_ptk_id = 33)
											and ptk_terdaftar.tahun_ajaran_id >= 2019");

						$peran = $conn->GetOne("select peran_id from man_akses.role_pengguna where pengguna_id = '$pengguna_id' and peran_id in (10,71)");
						$kepsek_email = $conn->GetOne("select COUNT(1)
										from tugas_tambahan
										join ptk on tugas_tambahan.ptk_id = ptk.ptk_id
										join ptk_terdaftar on ptk.ptk_id = ptk_terdaftar.ptk_id
										join sekolah on ptk_terdaftar.sekolah_id = sekolah.sekolah_id
										join ref.jenis_ptk jp  on jp.jenis_ptk_id = ptk_terdaftar.jenis_ptk_id
										join ref.jabatan_tugas_ptk  jtp  on tugas_tambahan.jabatan_ptk_id = jtp.jabatan_ptk_id
										left join man_akses.pengguna pg  on pg.ptk_id = ptk.ptk_id
										left join man_akses.role_pengguna rp  on pg.pengguna_id = rp.pengguna_id
										left join man_akses.peran  on rp.peran_id = peran.peran_id
										where
											tugas_tambahan.soft_delete = 0
											and tugas_tambahan.sekolah_id = ptk_terdaftar.sekolah_id
											and tugas_tambahan.tst_tambahan is null
											and ptk.soft_delete = 0
											and ptk_terdaftar.jenis_keluar_id is null
											and ptk_terdaftar.soft_delete = 0
											and sekolah.sekolah_id = '$sekolah_id'
											and pg.username = '".$_SESSION[LOGIN]['username']."'
											and ((ptk_terdaftar.jenis_ptk_id = 91 and tugas_tambahan.jabatan_ptk_id in (2, 151, 152, 253)) or tugas_tambahan.jabatan_ptk_id = 33)
											and ptk_terdaftar.tahun_ajaran_id >= 2019");

						//## Cek apakah validasi sudah dilakukan
						// Endpoint untuk cek validasi via AJAX
							// $invalid = 0;
							// $counter = 0;
						
						// ## setting sync atau tarik data
							// $kirim = 0;
						
							@session_start();
							
							$npsn = $conn->GetOne("select npsn from sekolah where sekolah_id = '$sekolah_id'");
							$params = array("sekolah","prasarana","ptk","peserta_didik", "rombongan_belajar", "pembelajaran", "nilai");
							$total_params = count($params);

							//### harus di buka produksi
							// Update session untuk AJAX
								@session_start();
								$_SESSION[SYNC]['status'] = "Mengecek validasi data ";
								session_write_close();
							if($kirim == 1 AND !$enableTestSession){
								foreach ($params as $param) {
									$counter++;
									$progress = round(($counter / $total_params) * 100);
									$param_name = strtoupper(str_replace('_', ' ', $param));
																	
									$cek_validasi = cek_validasi($npsn, $param, $_SESSION[LOGIN]['username']);
									
									if($cek_validasi != 0){
										$invalid++;
										break;
									}
								}	
							}
							
							
							// Clear session status setelah selesai
							$_SESSION[SYNC]['status'] = '';
							$_SESSION[SYNC]['validation_done'] = true;
							$_SESSION[SYNC]['validation_invalid'] = $invalid;
							session_write_close();
							
						//## menentukan tombol yang akan ditampilkan
						// tarik data atau sinkronisasi
						$is_sync = 0;
						if ($invalid != 0 or ($peran == 10 AND $cek_akun_kepsek == 0)) {
							if($kepsek_email != 0 AND $invalid == 0){
								$is_sync = 1;
							}else{
								$is_sync = 0;
							}


						}else{
							$is_sync = 1;
						}
					}
						
// echo "invalid : ".$invalid;
// echo "<br>cek_akun_kepsek : ".$cek_akun_kepsek;
// echo "<br>kepsek_email : ".$kepsek_email.", username : ".$_SESSION[LOGIN]['username'];
// echo "<br>is_sync : ".$is_sync;
// echo "<br>peran : ".$peran;
/************************
 * 
 * untuk mementukan sync atau tarik data
 * 
 * *******************************/	
						// if($enableTestSession){
						// 	$is_sync = 1;
						// 	$kirim = 1;
						// 	$peran = 71;
						// }
						
// echo "<br>invalid : ".$invalid;
// echo "<br>cek_akun_kepsek : ".$cek_akun_kepsek;	
// echo "<br>kepsek_email : ".$kepsek_email.", username : ".$_SESSION[LOGIN]['username'];
// echo "<br>is_sync : ".$is_sync;
// echo "<br>peran : ".$peran;
							$buton = 'class="btn btn-info"';
							if( DEV != false )
								{ $buton = 'class="btn btn-danger"';}
							else
								{ $buton = 'class="btn btn-info"';}
						
				?>
				<?PHP 
				$prefill_time = $conn->GetOne("SELECT MAX(begin_sync) waktu
											FROM sync_log a 
											JOIN instalasi b ON a.id_instalasi = b.id_instalasi
											WHERE alamat_ip = 'PREFILL'
											AND end_sync IS NOT NULL
											AND sekolah_id = '$sekolah_id'");
				$tarik_time = $conn->GetOne("SELECT MAX(begin_sync) waktu
											FROM sync_log a 
											JOIN instalasi b ON a.id_instalasi = b.id_instalasi
											WHERE alamat_ip = 'TARIK'
											AND end_sync IS NOT NULL
											AND sekolah_id = '$sekolah_id'");
				$sinkron_time = $conn->GetOne("SELECT MAX(begin_sync) waktu
											FROM sync_log a 
											JOIN instalasi b ON a.id_instalasi = b.id_instalasi
											WHERE alamat_ip NOT IN ('TARIK', 'PREFILL')
											AND end_sync IS NOT NULL
											AND sekolah_id =  '$sekolah_id'");
				?>
				 <div style="clear:both"></div>
		    		<div class="col-lg-12 col-md-12 col-sm-12">
						<div class="school-info-card">
							<div class="school-details">
								<div style="text-align:center">
				<?PHP
						if($peran == 10 or $peran == 71 OR $peran == 86){
										if ($is_sync == 0 OR $kirim == 0 OR $peran == 10) {
						?>
										<button style="font-size: 15px;" <?PHP echo $buton;?> onClick="TarikData()" type="button" id="tomboltarikdata" name="nextpros" title="TarikData"><i class="glyphicon glyphicon-download-alt"></i> TARIK DATA</button>
						<?PHP			
									}
									else{
						?>
										<button style="font-size: 15px;" <?PHP echo $buton;?> onClick="SyncALL()" type="button" id="tombolsinkronisasi" name="nextpros" title="Sinkronisasi"><i class="glyphicon glyphicon-refresh"></i> SINKRONISASI</button>
						<?PHP			
									}	
								}	
				}}?>		
								</div>
						<small><hr></small>	
								
				<?PHP							
				if($prefill_time != ""){
					echo '<div class="detail-row"><div class="detail-label" style="font-size:10px">Prefill : </div><div class="detail-value" style="font-size:10px">'.xFormatDateInd($prefill_time,true,'','-',true)."</div></div>";
				}
				if($tarik_time != ""){
					echo '<div class="detail-row"><div class="detail-label"  style="font-size:10px">Tarik Data Terakhir : </div><div class="detail-value" style="font-size:10px">'.xFormatDateInd($tarik_time,true,'','-',true)."</div></div>";
				}
				if($sinkro<n_time != ""){
					echo '<div class="detail-row"><div class="detail-label"  style="font-size:10px">Sinkronisasi Terakhir : </div><div class="detail-value" style="font-size:10px">'.xFormatDateInd($sinkron_time,true,'','-',true)."</div></div>";
				}
				
				?>
						</div>
					</div>
				</div>
		        </center>
		      </div>
		    </div>
		    <? } ?>
			<div style="clear:both"></div>
			<div>
		    <center>
			<h2 class="info_sync">
		        <?php echo $_SESSION[SYNC]['time_sync'];?>
		      </h2>
		      <h3 class="info_sync">
		        <?php echo $_SESSION[LOGIN]['message'];
				?>
		      </h3>
		    <?php
		    $conflictSummary = isset($_SESSION[SYNC]['conflict_summary']) && is_array($_SESSION[SYNC]['conflict_summary'])
		    	? $_SESSION[SYNC]['conflict_summary']
		    	: array();
		    $conflictCount = isset($conflictSummary['count']) ? (int)$conflictSummary['count'] : 0;
		    $conflictResolved = isset($conflictSummary['resolved']) ? (int)$conflictSummary['resolved'] : 0;
		    $conflictUnresolved = isset($conflictSummary['unresolved']) ? (int)$conflictSummary['unresolved'] : 0;
		    $conflictItems = isset($conflictSummary['items']) && is_array($conflictSummary['items']) ? $conflictSummary['items'] : array();
		    $conflictTables = isset($conflictSummary['tables']) && is_array($conflictSummary['tables']) ? $conflictSummary['tables'] : array();
		    ?>
		    <?php if($conflictCount > 0): ?>
		    <div class="col-lg-12" id="conflict-summary-area">
		      <div class="modern-card" style="border-left:5px solid #f59e0b; background:#fffbeb;">
		        <div class="modern-card-header" style="background:#fef3c7; color:#92400e; border-bottom:1px solid rgba(245,158,11,.25);">
		          <i class="glyphicon glyphicon-warning-sign"></i>
		          <span>Ringkasan Konflik Data</span>
		          <span class="badge" style="float:right; background:#fde68a; color:#92400e;"><?= number_format($conflictCount, 0, '.', '.') ?> kasus</span>
		        </div>
		        <div class="modern-card-body">
		          <p style="margin-bottom:10px;">
		            Dari <strong><?= number_format($conflictCount, 0, '.', '.') ?></strong> kasus konflik data pada
		            <strong><?= number_format(count($conflictTables), 0, '.', '.') ?></strong> tabel:
		            <span style="color:#065f46;"><strong><?= number_format($conflictResolved, 0, '.', '.') ?></strong> ditangani otomatis oleh sistem</span>,
		            <span style="color:#991b1b;"><strong><?= number_format($conflictUnresolved, 0, '.', '.') ?></strong> perlu pengecekan manual</span>.
		          </p>
		          <?php if(!empty($conflictTables)): ?>
		          <div class="table-responsive" style="margin-bottom:12px;">
		            <table class="table table-condensed table-bordered" style="margin-bottom:0;">
		              <thead>
		                <tr>
		                  <th>Tabel</th>
		                  <th class="text-right" width="90">Total</th>
		                  <th class="text-right" width="120">Ditangani Otomatis</th>
		                  <th class="text-right" width="120">Perlu Dicek</th>
		                </tr>
		              </thead>
		              <tbody>
		              <?php foreach($conflictTables as $tableKey => $tableStat): ?>
		                <tr>
		                  <td><?= htmlspecialchars(isset($tableStat['label']) ? $tableStat['label'] : formatTableDisplayName($tableKey)) ?></td>
		                  <td class="text-right"><?= number_format(isset($tableStat['count']) ? (int)$tableStat['count'] : 0, 0, '.', '.') ?></td>
		                  <td class="text-right"><?= number_format(isset($tableStat['resolved']) ? (int)$tableStat['resolved'] : 0, 0, '.', '.') ?></td>
		                  <td class="text-right"><?= number_format(isset($tableStat['unresolved']) ? (int)$tableStat['unresolved'] : 0, 0, '.', '.') ?></td>
		                </tr>
		              <?php endforeach; ?>
		              </tbody>
		            </table>
		          </div>
		          <?php endif; ?>
		          <div class="table-responsive">
		            <table class="table table-striped table-condensed" style="margin-bottom:0;">
		              <thead>
		                <tr>
		                  <th>Keterangan data konflik terakhir</th>
		                </tr>
		              </thead>
		              <tbody>
		              <?php foreach(array_slice($conflictItems, -5) as $conflictItem):
		                $conflictTableLabel = isset($conflictItem['table_label']) && $conflictItem['table_label'] !== '' ? $conflictItem['table_label'] : '-';
		                $conflictIdentifier = isset($conflictItem['identifier']) ? trim((string)$conflictItem['identifier']) : '';
		                $conflictRawMsg = isset($conflictItem['message']) ? $conflictItem['message'] : 'Konflik data';
		                $akPos = strpos($conflictRawMsg, "already exists");
		                $conflictMsg = $akPos !== false ? substr($conflictRawMsg, 0, $akPos) : $conflictRawMsg;
		                $conflictMsg = str_replace("ERROR: duplicate key value violates unique constraint ", "", $conflictMsg);
		                $conflictMsg = str_replace('"email_unique" DETAIL: Key (username)=', "Email terdaftar ganda : ", $conflictMsg);
		                $conflictResolvedItem = !empty($conflictItem['resolved']);
		              ?>
		                <tr>
							<td>
			                    <div>
			                      <strong>Tabel:</strong> <?= htmlspecialchars($conflictTableLabel) ?>
			                      <?php if ($conflictIdentifier !== ''): ?>
			                      <span style="color:#9ca3af;">(<?= htmlspecialchars($conflictIdentifier) ?>)</span>
			                      <?php endif; ?>
			                      <span class="badge" style="float:right; background:<?= $conflictResolvedItem ? '#d1fae5' : '#fee2e2' ?>; color:<?= $conflictResolvedItem ? '#065f46' : '#991b1b' ?>;">
			                        <?= $conflictResolvedItem ? 'Ditangani otomatis' : 'Perlu pengecekan' ?>
			                      </span>
			                    </div>
		                    <div style="color:#6b7280;"><?= htmlspecialchars($conflictMsg) ?></div>
		                  </td>
		                </tr>
		              <?php endforeach; ?>
		              </tbody>
		            </table>
		          </div>
		        </div>
		      </div>
		    </div>
		    <?php endif; ?>
		    </center>
			</div>
			<?php
			// Proses 7: Tentukan visibilitas panel progress global
			$sync_status = isset($_SESSION[SYNC]['status']) ? trim($_SESSION[SYNC]['status']) : '';
			$is_sync_running = (!$has_sync_data) && ($sync_status !== '') && (
				stripos($sync_status, 'proses') !== false ||
				stripos($sync_status, 'mengecek') !== false ||
				stripos($sync_status, 'sinkron') !== false ||
				stripos($sync_status, 'tarik') !== false
			);
			$show_global_progress = $is_sync_running || ($invalid === -1) || ($act == 'selesai' && !$has_sync_data);
			?>
			<?php if($enableTestSession): ?>
			<div class="alert alert-warning" style="font-size: 25px; margin: 20px; text-align: center; color: #92400e; border-color: #fde68a; background-color: #fff3cd;">
				<p style="text-align: center;">
					<strong>Mode Debugging Aktif (DEV)</strong>
					<marquee>>>>> Untuk Keperluan debugging !!! <<<<</marquee>
				</p>
			</div>
			<?php endif; ?>
			<!-- Modal Progress Sinkronisasi -->
			<div class="modal fade" id="syncProgressModal" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false" aria-labelledby="syncProgressModalLabel" aria-hidden="true">
			  <div class="modal-lg modal-dialog" role="document">
			    <div class="modal-content" style="border-radius: 15px; border: none; box-shadow: 0 10px 40px rgba(0,0,0,0.2);">
			      <div class="modal-header" style="background: #ffffff; color: #3730a3; border-radius: 5px 0 5px 0; padding: 20px 30px; border-top: 2px solid #4f46e5;">
			        <h4 class="modal-title" id="syncProgressModalLabel" style="font-weight: 600; margin: 0;">
			          <span id="modal-progress-title"> Proses Sinkronisasi</span>
			        </h4>
			      </div>
			      <div class="modal-body" style="padding: 30px; background: #f8f9fa;">
			        <!-- Status Bar -->
		        <div class="phase-status-bar" style="background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
			          <div style="display: flex; align-items: center; gap: 15px;">
			            <span class="phase-status-icon" id="global-progress-icon" style="font-size: 32px; animation: pulse 0.6s ease-in-out infinite;">&#128228;</span>
			            <div style="flex: 1;">
			              <span class="phase-status-text" id="global-progress-msg" style="font-size: 16px; font-weight: 500; color: #333; display: block;">
			                <?php if($sync_status !== '') echo htmlspecialchars(strip_tags($sync_status)); else echo 'Memulai proses sinkronisasi...'; ?>
			              </span>
			              <div style="display: flex; align-items: center; gap: 10px; margin-top: 8px;">
			                <div class="phase-mini-spinner" style="width: 16px; height: 16px; border: 2px solid #c7d2fe; border-top: 2px solid #4f46e5; border-radius: 50%; animation: spin 0.8s linear infinite;"></div>
			                <span id="progress-percentage" style="font-size: 14px; color: #4f46e5; font-weight: 600;">0%</span>
			              </div>
			            </div>
			          </div>
			        </div>

			        <!-- Progress Bar -->
			        <div class="phase-progress-overall" style="margin-bottom: 25px;">
			          <div class="phase-progress-bg" style="height: 30px; background: #e9ecef; border-radius: 15px; overflow: hidden; position: relative; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);">
			            <div class="phase-progress-fill" id="global-progress-fill" style="height: 100%; background: #a5b4fc; width: 0%; transition: width 0.3s ease, background 0.3s ease; position: relative; display: flex; align-items: center; justify-content: flex-end; color: #3730a3; font-weight: 600; font-size: 14px; box-shadow: 0 2px 10px rgba(129, 140, 248, 0.35);">
			              <span id="progress-fill-text" style="position: absolute; left: 50%; transform: translateX(-50%);"></span>
				          <div class="progress-ball">📁</div>
			            </div>
			          </div>
			        </div>

			        <!-- Statistics Cards -->
			        <!-- <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 20px;">
			          <div class="stat-card" style="background: #e4e7fb; padding: 15px; border-radius: 10px; text-align: center; color: #3730a3; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
			            <div style="font-size: 24px; font-weight: 700; margin-bottom: 5px;" id="stat-total">0</div>
			            <div style="font-size: 12px; opacity: 0.9;">Total Data</div>
			          </div>
			          <div class="stat-card" style="background: #d1fae5; padding: 15px; border-radius: 10px; text-align: center; color: #065f46; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
			            <div style="font-size: 24px; font-weight: 700; margin-bottom: 5px;" id="stat-success">0</div>
			            <div style="font-size: 12px; opacity: 0.9;">Berhasil</div>
			          </div>
			          <div class="stat-card" style="background: #fee2e2; padding: 15px; border-radius: 10px; text-align: center; color: #991b1b; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
			            <div style="font-size: 24px; font-weight: 700; margin-bottom: 5px;" id="stat-failed">0</div>
			            <div style="font-size: 12px; opacity: 0.9;">Gagal</div>
			          </div>
			        </div> -->
			        
			        <!-- Table List -->
			        <!-- <div class="phase-table-list" id="global-progress-list" style="background: white; border-radius: 10px; padding: 15px; max-height: 300px; overflow-y: auto; box-shadow: 0 2px 10px rgba(0,0,0,0.05);"></div> -->
			        
			        <!-- Time Elapsed -->
			        <div style="text-align: center; margin-top: 15px; padding: 10px; background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
			          <small style="color: #6c757d;">
			            <i class="glyphicon glyphicon-time"></i> 
			            Waktu: <span id="elapsed-time" style="font-weight: 600; color: #667eea;">0:00</span>
			          </small>
			        </div>
			      </div>
			    </div>
			  </div>
			</div>
			<style>
			/* Modal & Backdrop */
			.modal {
			  position: fixed;
			  top: 0;
			  right: 0;
			  bottom: 0;
			  left: 0;
			  display: none;
			  overflow-x: auto;
			  overflow-y: auto;
			  outline: 0;
			  padding-right: 0 !important;
			}
			.modal.in {
			  position: fixed;
				top: 0;
				left: 0;
				width: 100vw;
				height: 100vh;
			
				z-index: 1000; /* Ensure it sits on top of everything */
				background-color: rgba(0, 0, 0, 0.5); /* Dimmed background */
			
			}
			.modal-dialog {
			  justify-content: center; 
			  align-items: center;    
			  padding: 0 !important; 

			  width: 900px;
			  max-width: 90%;
			}
			.modal-backdrop {
			  position: relative;
			  top: 0;
			  right: 0;
			  bottom: 0;
			  left: 0;

			  background-color: #000;
			}
			.modal-backdrop.fade {
			  opacity: 0;
			}
			.modal-backdrop.in {
			  opacity: 0.5;
			}
			@media (min-width: 768px) {
			  .modal-dialog {
			    width: 600px;
			  }
			  .modal-lg {
			    width: 900px;
			    max-width: 90%;
			  }
			}
			@media (max-width: 767px) {
			  .modal-dialog {
			    margin: 10px;
			  }
			}
			
			@keyframes spin {
			  0% { transform: rotate(0deg); }
			  100% { transform: rotate(360deg); }
			}
			@keyframes pulse {
			  0%, 100% { transform: scale(1); opacity: 1; }
			  50% { transform: scale(1.1); opacity: 0.8; }
			}
			.stat-card {
			  transition: transform 0.3s ease, box-shadow 0.3s ease;
			}
			.stat-card:hover {
			  transform: translateY(-3px);
			  box-shadow: 0 6px 20px rgba(0,0,0,0.15) !important;
			}
			#global-progress-list::-webkit-scrollbar {
			  width: 6px;
			}
			#global-progress-list::-webkit-scrollbar-track {
			  background: #f1f1f1;
			  border-radius: 10px;
			}
			#global-progress-list::-webkit-scrollbar-thumb {
			  background: #a5b4fc;
			  border-radius: 10px;
			}
			#global-progress-list::-webkit-scrollbar-thumb:hover {
			  background: #818cf8;
			}
			</style>
			<?php if($has_sync_data):
		      $rcap_ss=0; $rcap_sf=0; $rcap_stbl=count($logSync['local2server']??[]);
		      foreach(($logSync['local2server']??[]) as $rcv){ $rcap_ss+=count($rcv['id_success']); $rcap_sf+=count($rcv['id_failed']); }
		      $rcap_rs=0; $rcap_rf=0; $rcap_rtbl=count($logSync['server2local']??[]);
		      foreach(($logSync['server2local']??[]) as $rcv){ $rcap_rs+=count($rcv['id_success']); $rcap_rf+=count($rcv['id_failed']); }
		      foreach(($logSync['nilai2local']??[]) as $rcv){ $rcap_rs+=count($rcv['id_success']); $rcap_rf+=count($rcv['id_failed']); }
		      $rcap_fs=0; $rcap_ff=0; $rcap_ftbl=count($logSync['ref2local']??[]);
		      foreach(($logSync['ref2local']??[]) as $rcv){ $rcap_fs+=count($rcv['id_success']); $rcap_ff+=count($rcv['id_failed']); }
		      $rcap_tots = $rcap_ss+$rcap_rs+$rcap_fs;
		      $rcap_totf = $rcap_sf+$rcap_rf+$rcap_ff;
		      $rcap_tot  = $rcap_tots+$rcap_totf;
		      $rcap_tottbl = $rcap_stbl+$rcap_rtbl+$rcap_ftbl;
		      $rcap_time = $_SESSION[SYNC]['time_sync'];
		    ?>
		    <div class="col-lg-12" style="margin-top:12px;" id="recap-summary-area">
		      <div class="recap-bar">
		        <span class="rb-icon">&#9989;</span>
		        <div>
		          <div class="rb-title">Sinkronisasi Selesai</div>
		          <?php if($rcap_time): ?><div class="rb-time"><?= htmlspecialchars($rcap_time) ?></div><?php endif; ?>
		        </div>
		        <span class="recap-badge"><?= $rcap_tottbl ?> tabel diproses</span>
		        <div class="rb-phases">
		          <div class="rb-phase">
		            <span class="rb-phase-num"><?= number_format($rcap_ss+$rcap_sf,0,'.','.') ?></span>
		            <span class="rb-phase-label">&#128228; Dikirim</span>
		          </div>
		          <div class="rb-phase">
		            <span class="rb-phase-num"><?= number_format($rcap_rs+$rcap_rf,0,'.','.') ?></span>
		            <span class="rb-phase-label">&#128229; Diterima</span>
		          </div>
		          <div class="rb-phase">
		            <span class="rb-phase-num"><?= number_format($rcap_fs+$rcap_ff,0,'.','.') ?></span>
		            <span class="rb-phase-label">&#128218; Referensi</span>
		          </div>
		        </div>
		        <div class="rb-totals">
		          <div class="rb-tot-item">
		            <span class="rb-tot-num"><?= number_format($rcap_tot,0,'.','.') ?></span>
		            <span class="rb-tot-lbl">Total</span>
		          </div>
		          <div class="rb-tot-item">
		            <span class="rb-tot-num" style="color:#059669"><?= number_format($rcap_tots,0,'.','.') ?></span>
		            <span class="rb-tot-lbl">Sukses</span>
		          </div>
		          <div class="rb-tot-item">
		            <span class="rb-tot-num" style="color:#dc2626"><?= number_format($rcap_totf,0,'.','.') ?></span>
		            <span class="rb-tot-lbl">Gagal</span>
		          </div>
		        </div>
		      </div>
		    </div>
		    <?php endif; ?>
			
		    <?  if($isLogin and !($_SESSION[SYNC]['prefilled'])) { ?>
		    <div class="clearfix"></div>
		    <div class="col-lg-12">
		      <div class="modern-card">
		        <div class="modern-card-header header-changes">
		          <i class="glyphicon glyphicon-edit"></i>
		          <span>Data Yang Mengalami Perubahan</span>
		        </div>
		        <div class="modern-card-body">
		          <?php
		          $change_per_page = 5;
		          $change_total_rows = count($dataLog);
		          $change_total_pages = max(1, (int)ceil($change_total_rows / $change_per_page));
		          $page_changes = isset($_GET['pc']) ? (int)$_GET['pc'] : 1;
		          if($page_changes < 1) $page_changes = 1;
		          if($page_changes > $change_total_pages) $page_changes = $change_total_pages;
		          $change_rows = array_slice($dataLog, ($page_changes - 1) * $change_per_page, $change_per_page, true);
		          $change_start_index = (($page_changes - 1) * $change_per_page) + 1;
				$changePageUrl = function($targetPage) {
			    	$params = $_GET;
			    	$params['pc'] = $targetPage;
			    	$params['partial'] = 'changes';
			    	return '?'.http_build_query($params);
				};
		          ?>
			          <div id="change-log-container">
			          <table class="table table-hover table-bordered" width="100%">
		            <thead>
		              <tr>
		                <td width="10" align="center"><b>No.</b></td>
		                <td align="center"><b>Nama Data</b></td>
		                <td width="80" align="center"><b>Jumlah</b></td>
		              </tr>
		            </thead>
		            <tbody>
		              <? if($change_total_rows > 0) { ?>
		              <? $i = $change_start_index;?>
		              <? $total = 0;
					  foreach($change_rows as $table => $jumlah) {
						$total+=$jumlah;?>
		              <tr>
		                <td align="center" scope="row"><?=$i++?></td>
			                <td><?= formatTableDisplayName($table) ?></td>
		                <td align="right"><?= number_format($jumlah,0,'.','.');?></td>
		              </tr>
		              <? } ?>
		              <? } else { ?>
		              <tr>
		                <td align="center" colspan="3">Tidak ada data yang mengalami perubahan</td>
		              </tr>
		              <? } ?>
		            </tbody>
		            <? if($change_total_rows > 0) { ?>
		            <tfoot>
		              <tr>
		                <td colspan="2" align="right"><b>TOTAL</b></td>
		                <td align="right"><b><?= number_format($total,0,'.','.')?></b></td>
		              </tr>
		            </tfoot>
		            <? } ?>
		          </table>
		          <?php if($change_total_pages > 1): ?>
		          <div class="text-center" style="margin-top:12px;" id="change-log-pagination">
		            <ul class="pagination pagination-sm" style="margin:0;">
		              <li<?php if($page_changes <= 1) echo ' class="disabled"'; ?>><a class="change-log-page-link" href="<?php echo ($page_changes > 1) ? htmlspecialchars($changePageUrl($page_changes - 1)) : '#'; ?>">&laquo;</a></li>
		              <?php
		              $change_window = 5;
		              $change_start = max(1, $page_changes - (int)floor($change_window / 2));
		              $change_end = min($change_total_pages, $change_start + $change_window - 1);
		              $change_start = max(1, $change_end - $change_window + 1);
		              if ($change_start > 1) {
		                echo '<li><a class="change-log-page-link" href="'.htmlspecialchars($changePageUrl(1)).'">1</a></li>';
		                echo '<li class="disabled"><a href="#">...</a></li>';
		              }
		              for ($p = $change_start; $p <= $change_end; $p++) {
		                echo '<li'.($p == $page_changes ? ' class="active"' : '').'><a class="change-log-page-link" href="'.htmlspecialchars($changePageUrl($p)).'">'.$p.'</a></li>';
		              }
		              if ($change_end < $change_total_pages) {
		                echo '<li class="disabled"><a href="#">...</a></li>';
		                echo '<li><a class="change-log-page-link" href="'.htmlspecialchars($changePageUrl($change_total_pages)).'">'.$change_total_pages.'</a></li>';
		              }
		              ?>
		              <li<?php if($page_changes >= $change_total_pages) echo ' class="disabled"'; ?>><a class="change-log-page-link" href="<?php echo ($page_changes < $change_total_pages) ? htmlspecialchars($changePageUrl($page_changes + 1)) : '#'; ?>">&raquo;</a></li>
		            </ul>
		          </div>
		          <?php endif; ?>
		          </div>
		        </div>
		      </div>
		    </div>
		    <? }  $total = 0;?>
		    <?  if($isLogin and $_SESSION[SYNC]['prefilled']) { ?>
		    <div class="col-lg-12">
		      <div class="modern-card">
		        <div class="modern-card-header header-sent">
		          <i class="glyphicon glyphicon-edit"></i>
		          <span>Data Yang Dimasukkan</span>
		        </div>
		        <div class="modern-card-body">
		          <table class="table table-hover table-bordered" width="100%">
		            <thead>
		              <tr>
		                <td width="10" align="center"><b>No.</b></td>
		                <td align="center"><b>Nama Data</b></td>
		                <td width="80" align="center"><b>Jumlah Data</b></td>
		              </tr>
		            </thead>
		            <tbody>
		              <? $i = 1; ?>
		              <? if(count($log_data_masuk) > 0 ) { ?>
		              <? foreach($log_data_masuk as $table => $jumlah) { ?>
		              <tr>
		                <td align="center"><?=$i++;?></td>
			                <td align="left"><?= formatTableDisplayName($table) ?></td>
		                <td align="right"><?=$jumlah;?></td>
		              </tr>
		              <? } ?>
		              <? } else { ?>
		              <tr>
		                <td align="center" colspan="3">Tidak ada data yang dimasukkan</td>
		              </tr>
		              <? } ?>
		            </tbody>
		          </table>
		        </div>
		      </div>
		    </div>
		    <? } ?>
<?php 
		    $allowed_tabs = array('tab-sent', 'tab-received', 'tab-reference');
		    $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'tab-sent';
		    if(!in_array($active_tab, $allowed_tabs)) $active_tab = 'tab-sent';
		    $per_page = 10;
		    $pager_window = 7;
		    $page_sent = isset($_GET['ps']) ? (int)$_GET['ps'] : 1;
		    $page_received = isset($_GET['pr']) ? (int)$_GET['pr'] : 1;
		    $page_reference = isset($_GET['pf']) ? (int)$_GET['pf'] : 1;
		    if($page_sent < 1) $page_sent = 1;
		    if($page_received < 1) $page_received = 1;
		    if($page_reference < 1) $page_reference = 1;
		    $q_act = isset($_GET['act']) ? '&act='.urlencode($_GET['act']) : '';
		    ?>
		    
		    <?php include __DIR__.'/includes/views/sync-results-tabs.php'; ?>
		    
		  

		    <?php
			if(!$has_sync_data) {
				unset($_SESSION[LOGIN]['message']); 
				unset($_SESSION[SYNC]['time_sync']);
				unset($_SESSION[SYNC]['info_data']);
			}
			

			if($has_sync_data) {
				if (!isset($_SESSION[SYNC]) || !is_array($_SESSION[SYNC])) {
					$_SESSION[SYNC] = array();
				}
				unset($_SESSION[LOGIN]['message']);
				unset($_SESSION[SYNC]['time_sync']);

				// Jangan hapus info_data selama masih di halaman hasil (act=selesai) --
				// sebelumnya info_data langsung dihapus pada render pertama sehingga
				// refresh/kembali ke halaman hasil membuat rekap tampak kosong padahal
				// datanya sebenarnya masih ada. Hanya bersihkan saat pengguna benar-benar
				// meninggalkan halaman hasil (act lain / dashboard).
				if ($act !== 'selesai' && !(isset($_GET['ps']) && isset($_GET['pr']) && isset($_GET['pf']))) {
					unset($_SESSION[SYNC]['info_data']);
				}


				$_SESSION[SYNC]['is_end'] = '';
				$_SESSION[SYNC]['status'] = '';
				$_SESSION[SYNC]['tables_progress'] = array();
				$_SESSION[SYNC]['current_phase'] = '';
		    } 

			?>
			
			
		    <input type="hidden" id="act" name="act"/>

		  </form>
		  <?php if($isLogin && $isConnect){?>

		  <!-- -->

		  <div style="text-align: center;">
		  				<!-- <button type="button" class="btn btn-small btn-info" style="margin-left:20px" onclick="updateVersi()" id="update_versi">Update Versi Sinkronisasi</button>  -->
		  	          <b><p style='color:grey; font-size:11px; margin:0px; padding:0px;'><?PHP echo "VERSI SYNC : ".str_replace('pauddasmen', '', str_replace('prod', '', (str_replace('_', '', $versi_sync)))).'.'.VERSI;?></p></b>
		  </div>
		  <br/>
		  <div></div>
		  <?php }?>
		</div>
		<?php }else{?>
		<script>$(function(){getMsg();});</script>
		<?php }?>
		<?php
		// Proses 9: Sumber terpusat endpoint client untuk SYNC_CONFIG
		$syncClientUrls = getSyncClientUrls();
		$syncProfileMark('render-end');
		?>
	
</body>
<?php include __DIR__.'/includes/views/sync-client-scripts.php'; ?>
</html>

<?php

//tambahan
function getupdate() {

	$url = Config::last_update_url;

	$sukses_update = 0;

    $params['sekolah_id'] = $_SESSION['LOGIN']['sekolah_id'];
    $params['pengguna_id'] = $_SESSION['LOGIN']['pengguna_id'];
	
	$param_str = 'p='.prepare_send($params);

    $ch = curl_init();

    curl_setopt($ch,CURLOPT_URL, $url);
    curl_setopt($ch,CURLOPT_RETURNTRANSFER,1);
	curl_setopt($ch,CURLOPT_CONNECTTIMEOUT, 60);
    curl_setopt($ch,CURLOPT_TIMEOUT, 600);
    curl_setopt($ch,CURLOPT_POST, 1);
    curl_setopt($ch,CURLOPT_POSTFIELDS, $param_str);
	$result = curl_exec($ch);
	
	$result = prepare_receive($result);

	$info = curl_getinfo($ch);

	if(curl_errno($ch)) {
		die('Error Network');
	}

    curl_close($ch);


    if ($info['http_code'] != '200') {
		die('Error Network');
    }
	 foreach ($result as $file => $isifile) {
  
	    if (strlen($isifile) > 1000) {
	        $fp = fopen($file, 'w');
	        fwrite($fp, $isifile);
	        fclose($fp);
	        
	        $sukses_update = 1;
	    }
	    else {
	    	$sukses_update = 0;
	        
	    }
	}

	if($sukses_update){
		die('File terbaru berhasil di-update');
	}else{
		die('File gagal terupdate');
	}
}

function prepare_send($str) {
	return rawurlencode(base64_encode(gzcompress(encrypt(serialize($str)))));
}

function prepare_receive($str) {
	return unserialize(decrypt(gzuncompress(base64_decode(rawurldecode($str)))));
}

function encrypt($str) {
    return $str;
}

function decrypt($str) {
    return $str;
}


?>


