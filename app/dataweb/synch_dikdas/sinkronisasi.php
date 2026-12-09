<?php
$param_12 = ' In computer security, a hacker is someone who focuses on security mechanisms of computer and network systems. While including those who endeavor to strengthen such mechanisms, it is more often used by the mass media and popular culture to refer to those who seek access despite these security measures. That is, the media portrays the  hacker  as a villain. Nevertheless, parts of the subculture see their aim in correcting security problems and use the word in a positive sense. White hat is the name given to ethical computer hackers, who utilize hacking in a helpful way. White hats are becoming a necessary part of the information security field.[7] They operate under a code, which acknowledges that breaking into other peoples computers is bad, but that discovering and exploiting security mechanisms and breaking into computers is still an interesting activity that can be done ethically and legally. Accordingly, the term bears strong connotations that are favorable or pejorative, depending on the context.

The subculture around such hackers is termed network hacker subculture, hacker scene or computer underground. It initially developed in the context of phreaking during the 1960s and the microcomputer BBS scene of the 1980s. It is implicated with 2600: The Hacker Quarterly and the alt.2600 newsgroup.

In 1980, an article in the August issue of Psychology Today (with commentary by Philip Zimbardo) used the term "hacker" in its title: "The Hacker Papers". It was an excerpt from a Stanford Bulletin Board discussion on the addictive nature of computer use. In the 1982 film Tron, Kevin Flynn (Jeff Bridges) describes his intentions to break into ENCOMs computer system, saying "Ive been doing a little hacking here". CLU is the software he uses for this. By 1983, hacking in the sense of breaking computer security had already been in use as computer jargon,[8] but there was no public awareness about such activities.[9] However, the release of the film WarGames that year, featuring a computer intrusion into NORAD, raised the public belief that computer security hackers (especially teenagers) could be a threat to national security. This concern became real when, in the same year, a gang of teenage hackers in Milwaukee, Wisconsin, known as The 414s, broke into computer systems throughout the United States and Canada, including those of Los Alamos National Laboratory, Sloan-Kettering Cancer Center and Security Pacific Bank.[10] The case quickly grew media attention,[10][11] and 17-year-old Neal Patrick emerged as the spokesman for the gang, including a cover story in Newsweek entitled "Beware: Hackers at play", with Patrick s photograph on the cover.[12] The Newsweek article appears to be the first use of the word hacker by the mainstream media in the pejorative sense.

Pressured by media coverage, congressman Dan Glickman called for an investigation and began work on new laws against computer hacking.[13][14] Neal Patrick testified before the U.S. House of Representatives on September 26, 1983, about the dangers of computer hacking, and six bills concerning computer crime were introduced in the House that year.[14] As a result of these laws against computer criminality, white hat, grey hat and black hat hackers try to distinguish themselves from each other, depending on the legality of their activities. These moral conflicts are expressed in The Mentor s "The Hacker Manifesto", published 1986 in Phrack.

Use of the term hacker meaning computer criminal was also advanced by the title "Stalking the Wily Hacker", an article by Clifford Stoll in the May 1988 issue of the Communications of the ACM. Later that year, the release by Robert Tappan Morris, Jr. of the so-called Morris worm provoked the popular media to spread this usage. The popularity of Stoll s book The Cuckoo s Egg, published one year later, further entrenched the term in the public s consciousness.

Classifications
Several subgroups of the computer underground with different attitudes use different terms to demarcate themselves from each other, or try to exclude some specific group with whom they do not agree.

Eric S. Raymond, author of The New Hacker s Dictionary, advocates that members of the computer underground should be called crackers. Yet, those people see themselves as hackers and even try to include the views of Raymond in what they see as a wider hacker culture, a view that Raymond has harshly rejected. Instead of a hacker/cracker dichotomy, they emphasize a spectrum of different categories, such as white hat, grey hat, black hat and script kiddie. In contrast to Raymond, they usually reserve the term cracker for more malicious activity.

According to Ralph D. Clifford, a cracker or cracking is to "gain unauthorized access to a computer in order to commit another crime such as destroying information contained in that system".[15] These subgroups may also be defined by the legal status of their activities.[16]

White hat
Main article: White hat
A white hat hacker breaks security for non-malicious reasons, either to test their own security system, perform penetration tests or vulnerability assessments for a client - or while working for a security company which makes security software. The term is generally synonymous with ethical hacker, and the EC-Council,[17] among others, have developed certifications, courseware, classes, and online training covering the diverse arena of ethical hacking.[16]

Black hat
Main article: Black hat
A "black hat" hacker is a hacker who "violates computer security for little reason beyond maliciousness or for personal gain" (Moore, 2005).[18] The term was coined by Richard Stallman, to contrast the maliciousness of a criminal hacker versus the spirit of playfulness and exploration in hacker culture, or the ethos of the white hat hacker who performs hacking duties to identify places to repair or as a means of legitimate employment.[19] Black hat hackers form the stereotypical, illegal hacking groups often portrayed in popular culture, and are "the epitome of all that the public fears in a computer criminal".[20]

Grey hat
Main article: Grey hat
A grey hat hacker lies between a black hat and a white hat hacker. A grey hat hacker may surf the Internet and hack into a computer system for the sole purpose of notifying the administrator that their system has a security defect, for example. They may then offer to correct the defect for a fee.[20] Grey hat hackers sometimes find the defect of a system and publish the facts to the world instead of a group of people. Even though grey hat hackers may not necessarily perform hacking for their personal gain, unauthorized access to a system can be considered illegal and unethical.

Elite hacker
A social status among hackers, elite is used to describe the most skilled. Newly discovered exploits circulate among these hackers. Elite groups such as Masters of Deception conferred a kind of credibility on their members.[21]

Script kiddie
A script kiddie (also known as a skid or skiddie) is an unskilled hacker who breaks into computer systems by using automated tools written by others (usually by other black hat hackers), hence the term script (i.e. a prearranged plan or set of activities) kiddie (i.e. kid, child—an individual lacking knowledge and experience, immature),[22] usually with little understanding of the underlying concept.

Neophyte
A neophyte ("newbie", or "noob") is someone who is new to hacking or phreaking and has almost no knowledge or experience of the workings of technology and hacking.[20]

Blue hat
A blue hat hacker is someone outside computer security consulting firms who is used to bug-test a system prior to its launch, looking for exploits so they can be closed. Microsoft also uses the term BlueHat to represent a series of security briefing events.[23][24][25]

Hacktivist
A hacktivist is a hacker who utilizes technology to publicize a social, ideological, religious or political message.

Hacktivism can be divided into two main groups:

Cyberterrorism — Activities involving website defacement or denial-of-service attacks; and,
Freedom of information — Making information that is not public, or is public in non-machine-readable formats, accessible to the public.
Nation state
Intelligence agencies and cyberwarfare operatives of nation states.[26]

Organized criminal gangs
Groups of hackers that carry out organized criminal activities for profit.[26] ';


/**
 * Dapodik Synchronization Configuration and Utilities
 * 
 * This file initializes session, configuration, and utility functions for Dapodik sync.
 * It uses the modular architecture with bootstrap.php loading:
 * - core/Config.php
 * - core/Factory.php  
 * - core/Helpers.php
 * - core/Sync.php (with integrated traits)
 */

header_remove('Set-Cookie');
if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

// Check DEBUG environment variable
$debugEnv = strtolower(getenv('DEBUG'));
$isDebugMode = ($debugEnv === 'true' || $debugEnv === '1');
// $isDebugMode = 1;

// Configure PHP error reporting based on DEBUG mode
if ($isDebugMode) {
	ini_set('display_errors', '1');
	ini_set('display_startup_errors', '1');
	error_reporting(E_ALL);
} else {
	ini_set('display_errors', '0');
	error_reporting(E_ERROR | E_WARNING | E_PARSE);
}

date_default_timezone_set('Asia/Jakarta');

define('SYNC', 'SYNC');
define('DEBUG', $isDebugMode ? 1 : 0);
define('LOGIN', 'LOGIN');
define('VERSI', '922');
define('LOG_FILE', 'log_' . date('Y-m-d__H-i-s') . '.txt');

// Load modular architecture
require_once('bootstrap.php');
require_once('core/SyncTestSession.php');

use Defuse\Crypto\Crypto;
use Defuse\Crypto\Key;
use Defuse\Crypto\File;

set_time_limit(-1);

// Error reporting configuration (DEBUG constant from Config.php)
if (DEBUG) {
	error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);
	ini_set('display_errors', 'On');
	$data['success'] = 0;
	$data['failed'] = 0;
} else {
	error_reporting(0);
	ini_set('display_errors', 'Off');
}

/**
 * Check domain redirect
 * @param string $url URL to check
 * @return string Final redirected domain
 */
function checkRedirect($url)
{
	$ch = curl_init();

	// Set cURL options
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
	curl_setopt($ch, CURLOPT_HEADER, true);
	curl_setopt($ch, CURLOPT_NOBODY, true);

	// Execute the request
	curl_exec($ch);

	// Check for errors
	if (curl_errno($ch)) {
		// echo "cURL error: " . curl_error($ch);
		error_log('cURL error: ' . curl_error($ch));
		curl_close($ch);
		return '';
	}

	// Get information about the last redirect
	$info = curl_getinfo($ch);
	curl_close($ch);

	$hasil = str_replace('https://', '', str_replace('http://', '', $info['url'] . PHP_EOL));
	$akhir = substr($hasil, 0, strpos($hasil, '/'));

	return $akhir;
}

// Get configuration paths
$path_document = $_SERVER["DOCUMENT_ROOT"];
$path = str_replace("/html", "", str_replace("dataweb/synch_dikdas", "config", $path_document));
$pathconfig = $path;

// Fix path for mod_sied.so in Docker environment
// In Docker: /var/www/mod_sied.so, Document root: /var/www/html
if (file_exists("/var/www/mod_sied.so")) {
	$pathsatad = "/var/www/mod_sied.so";
} else {
	$pathsatad = str_replace("dataweb/synch_dikdas", "webserver/modules/mod_sied.so", $path_document);
}

// Load install.ini configuration
if (file_exists("$path/install.ini")) {
	$conf = parse_ini_file("$path/install.ini");
} else {
	die('Setingan konfigurasi tidak benar !!');
}

// Decrypt database password from mod_sied.so
if (!file_exists($pathsatad)) {
	die('Setingan konfigurasi tidak benar !!');
}

$satad = file_get_contents($pathsatad);
if (empty($satad)) {
	die('Setingan konfigurasi tidak benar !!');
}

$aynatad = explode("==", $satad);
if (count($aynatad) < 2 || empty($aynatad[0]) || empty($aynatad[1])) {
	die('Setingan konfigurasi tidak benar !!');
}

$aynatad = explode("==", $satad);
$yek = $aynatad[0];
$atad = $aynatad[1];

$icnuk = Key::loadFromAsciiSafeString($yek);
$drowssap = Crypto::decrypt($atad, $icnuk, $raw_binary = false);

// Available sync servers
try {
	$icnuk = Key::loadFromAsciiSafeString($yek);
	$drowssap = Crypto::decrypt($atad, $icnuk, $raw_binary = false);
} catch (Exception $e) {
	die('Setingan konfigurasi tidak benar !!');
}

if (getenv('DOCKER') && getenv('WS_SYNC')) {
	$ws = [getenv('WS_SYNC')];
} else {
	// Available sync servers
	$ws = array(
		"sync1.kemendikdasmen.go.id",
		"sync2.kemendikdasmen.go.id",
		"sync3.kemendikdasmen.go.id",
		"sync4.kemendikdasmen.go.id",
		"sync5.kemendikdasmen.go.id",
		"sync1.datadik.id",
		"sync2.datadik.id",
		"sync3.datadik.id",
		"sync4.datadik.id",
		"sync5.datadik.id",
		"sync1.syncdapo.com",
		"sync2.syncdapo.com",
		"sync3.syncdapo.com",
		"sync4.syncdapo.com",
		"sync5.syncdapo.com"
	);
}

$versi_sync = '';
$portw = $conf['SyncPortDikdas'];
$port = $conf['WebPort'];

$defaultSyncHost = 'sync2.datadik.id';
$defaultSyncVersionPath = '';
$requestedAct = isset($_REQUEST['act']) ? (string)$_REQUEST['act'] : '';
$hostProbeActs = array('tarikData', 'syncALL', 'sync1', 'push', 'prefill', 'updateVersi', 'registrasi', 'register', 'dataOffline');
$shouldProbeSyncHost = in_array($requestedAct, $hostProbeActs, true);
$hostProbeCacheKey = 'cache_sync_host_probe';
$hostProbeCacheTtl = 1800;



if (isSyncTestSessionEnabled()) {
	// Pilih host sinkronisasi secara ringan (hindari ping multi-host di setiap request halaman).
	$envSyncHost = 'syncdev.datadik.id';
	$envSyncVersionPath = '';
} else {
	// Hindari ping multi-host pada request halaman biasa; cukup probe saat aksi sinkronisasi aktif.
	$envSyncHost = false;
	$cachedProbe = null;
	if (isset($_SESSION[SYNC][$hostProbeCacheKey]) && is_array($_SESSION[SYNC][$hostProbeCacheKey])) {
		$cache = $_SESSION[SYNC][$hostProbeCacheKey];
		if (isset($cache['ts']) && (time() - (int)$cache['ts'] <= $hostProbeCacheTtl) && isset($cache['host']) && trim((string)$cache['host']) !== '') {
			$cachedProbe = $cache;
		}
	}
	if ($shouldProbeSyncHost) {
		if ($cachedProbe !== null) {
			$envSyncHost = (string)$cachedProbe['host'];
		} else {
			$envSyncHost = curl_ping($ws);
			if ($envSyncHost !== false && trim((string)$envSyncHost) !== '') {
				$_SESSION[SYNC][$hostProbeCacheKey] = array(
					'ts' => time(),
					'host' => trim((string)$envSyncHost),
				);
			}
		}
	}
	$envSyncVersionPath = '';
}


if ($envSyncHost !== false && trim($envSyncHost) !== '') {
	$_SESSION["wsipdas"] = trim($envSyncHost);
} elseif (empty($_SESSION["wsipdas"])) {
	$_SESSION["wsipdas"] = $defaultSyncHost;
}

if ($envSyncVersionPath !== false && $envSyncVersionPath !== null) {
	$versi_sync = trim($envSyncVersionPath);
} else {
	$versi_sync = $defaultSyncVersionPath;
}

// Debug/Testing server configurations (commented out for production)
// $_SESSION["wsipdas"] = '10.1.9.198'; 	$versi_sync = '/pauddasmen_2023_dev';
// $_SESSION["wsipdas"] = 'localhost'; 	$versi_sync = '/pauddasmen_2025';
// $_SESSION["wsipdas"] = 'localhost'; 	$versi_sync = '';
// $_SESSION["wsipdas"] = checkRedirect('http://10.1.9.197/sync');
// $_SESSION["wsipdas"] = 'sync2.syncdapo.com'; 	$versi_sync = '';
// $_SESSION["wsipdas"] = 'sync1.datadik.id'; 	$versi_sync = '';
if (empty($_SESSION["wsipdas"])) {
	$_SESSION["wsipdas"] = $defaultSyncHost;
}
if ($versi_sync === null || $versi_sync === '') {
	$versi_sync = $defaultSyncVersionPath;
}
// $_SESSION["wsipdas"] = 'sync1.datadik.id'; 	$versi_sync = ''; // >>>> pakai ini
// $_SESSION["wsipdas"] = 'franken.syncdapo.com'; 	$versi_sync = '';
// $_SESSION["wsipdas"] = '118.98.166.248'; 	$versi_sync = ''; // jardiknas
// $_SESSION["wsipdas"] = '202.43.72.196'; 	$versi_sync = ''; // interlink
// $_SESSION["wsipdas"] = 'localhost:3820';
// $_SESSION["wsipdas"] = '10.101.0.91';
// $_SESSION["wsipdas"] = '10.101.1.141'; 	$versi_sync = ''; // kubernetes
// $_SESSION["wsipdas"] = 'syncdev.datadik.id'; 	$versi_sync = '';
// $_SESSION["wsipdas"] = '10.100.0.34'; 	$versi_sync = ''; // jardiknas

// $_SESSION["wsipdas"] = 'syncdev.datadik.id';
// $versi_sync = '';

if (DEBUG) $_SESSION["wsipdas"] = 'syncdev.datadik.id';
if (getenv('DOCKER') && getenv('WS_SYNC')) $_SESSION["wsipdas"] = str_replace('http://', '', getenv('WS_SYNC'));

// $_SESSION["wsipdas"] = 'sync2.syncdapo.com'; 	$versi_sync = ''; // >>>> pakai ini
// $_SESSION["wsipdas"] = 'sync2.datadik.id'; 	$versi_sync = ''; // >>>> pakai ini
// $_SESSION["wsipdas"] = '"sync2.kemendikdasmen.go.id";	$versi_sync = ''; // >>>> pakai ini
// $_SESSION["wsipdas"] = '10.1.9.198'; 	$versi_sync = '/pauddasmen_2023_dev';

// Server configuration
$_SESSION["wsport"] = $wsport = '80';
// $_SESSION["wsport"] = $wsport = '3030';
// $_SESSION["wsport"] = $wsport = '443';
$htpp = 'http';

// echo $_SESSION["wsipdas"];
// Set database port and paths
$port = $conf['DefDBPort'];
$server = getenv('DOCKER') && getenv('POSTGRES_HOST') ?
	getenv('POSTGRES_HOST') . ':' . getenv('POSTGRES_PORT') :
	'localhost:' . $port;
$path_7za = str_replace('config', '', $path) . 'php/7za.exe';

// Update Config class with dynamic values (matching original eval() config)
Config::$server = $server;
Config::$driver = 'postgres8';
Config::$database = getEnv('DOCKER') && getenv('DB_NAME_APP') ? getenv('DB_NAME_APP') : 'pendataan';
Config::$schema = 'public';
Config::$resu = getEnv('DOCKER') && getenv('POSTGRES_USER') ? getenv('POSTGRES_USER') : 'postgres';
Config::$drowssap = getEnv('DOCKER') && getenv('POSTGRES_PASSWORD') ? getenv('POSTGRES_PASSWORD') : $drowssap;
Config::$zip = $path_7za;
Config::$port = $wsport;
Config::$ipDikdas = $_SESSION["wsipdas"];
//Config::$server_url = $htpp . '://' . $_SESSION["wsipdas"] . '/sync';
Config::$server_url = $htpp . '://' . $_SESSION["wsipdas"] . $versi_sync . '/newsyncserver.php';
Config::$last_update_url = $htpp . '://' . $_SESSION["wsipdas"] . '/last_update.php';
Config::$portDikdas = $wsport;
Config::$returntransfer = true;
Config::$connecttimeout = 5;
Config::$timeout = 300; // harus > 120 (server membatalkan query macet di 120 detik)
Config::$iterasi = 2;
Config::$iterasi_timeout = 6;
Config::$iterasi_internal_error = 3;
Config::$iterasi_get_parent = 5;
Config::$sleep = 15;
Config::$dynamic_server_url = Config::$server_url;

// Create log directory if it doesn't exist
if (!file_exists('log')) {
	mkdir('log');
}

/**
 * ============================================================================
 * UTILITY FUNCTIONS
 * ============================================================================
 */

/**
 * Encode kode registrasi
 * @param string $kodereg Registration code
 * @return string Encoded registration code
 */
function encodeKoreg($kodereg)
{
	return strtoupper(base_convert($kodereg, 10, 32));
}

/**
 * Decode kode registrasi
 * @param string $kodereg Encoded registration code
 * @return string Decoded registration code
 */
function decodeKoreg($kodereg)
{
	return base_convert($kodereg, 32, 10);
}

/**
 * Format date to Indonesian format
 * @param string $ymd Date in Y-m-d format
 * @param bool $full Full day name or short
 * @param bool $dmy Return in d-m-Y format
 * @param string $delim Delimiter
 * @param bool $withtime Include time
 * @return string Formatted date
 */
function xFormatDateInd($ymd, $full = true, $dmy = false, $delim = '-', $withtime = false)
{
	if ($ymd == '') return '';
	$tm = '';
	if ($withtime) {
		$aDate = explode(' ', $ymd);
		$ymd = $aDate[0];
		$tm = isset($aDate[1]) ? $aDate[1] : '';
	}

	$aInd = explode($delim, $ymd);
	if ($dmy) {
		$tgl = $aInd[2] . ' ' . xIndoMonth($aInd[1], $full) . ' ' . $aInd[0];
	} else {
		$tgl = $aInd[0] . ' ' . xIndoMonth($aInd[1], $full) . ' ' . $aInd[2];
	}

	if ($withtime) $tgl .= ' ' . $tm;
	return $tgl;
}

/**
 * Get Indonesian day name
 * @param int $nhari Day number (1-7)
 * @param bool $full Full name or short
 * @return string Day name
 */
function xIndoDay($nhari, $full = true)
{
	if ($full) {
		$hari = array(
			1 => 'Senin',
			'Selasa',
			'Rabu',
			'Kamis',
			'Jumat',
			'Sabtu',
			'Minggu'
		);
	} else {
		$hari = array(
			1 => 'Sen',
			'Sel',
			'Rab',
			'Kam',
			'Jum',
			'Sab',
			'Min'
		);
	}
	return $hari[$nhari];
}

/**
 * Get Indonesian month name
 * @param int $nbulan Month number (1-12)
 * @param bool $full Full name or short
 * @return string Month name
 */
function xIndoMonth($nbulan, $full = true)
{
	if ($full) {
		$bulan = array(
			1 => 'Januari',
			'Februari',
			'Maret',
			'April',
			'Mei',
			'Juni',
			'Juli',
			'Agustus',
			'September',
			'Oktober',
			'November',
			'Desember'
		);
	} else {
		$bulan = array(
			1 => 'Jan',
			'Feb',
			'Mar',
			'Apr',
			'Mei',
			'Jun',
			'Jul',
			'Agu',
			'Sep',
			'Okt',
			'Nov',
			'Des'
		);
	}
	return $bulan[(int)$nbulan];
}

/**
 * Get Unix timestamp with microseconds
 * @param string $format Date format
 * @param float $utimestamp Unix timestamp
 * @return string Formatted date with microseconds
 */
function udate($format = 'u', $utimestamp = null)
{
	if (is_null($utimestamp))
		$utimestamp = microtime(true);

	$timestamp = floor($utimestamp);
	$milliseconds = round(($utimestamp - $timestamp) * 1000000);

	return date(preg_replace('`(?<!\\\\)u`', $milliseconds, $format), $timestamp);
}

/**
 * Ping multiple servers and return fastest one
 * @param array $arr_url Array of server URLs
 * @return string Fastest server URL
 */
function curl_ping($arr_url)
{
	$master = curl_multi_init();
	$curl_arr = array();

	for ($i = 0; $i < count($arr_url); $i++) {
		$curl_arr[$i] = curl_init('http://' . $arr_url[$i] . '/cek.png');
		curl_setopt($curl_arr[$i], CURLOPT_RETURNTRANSFER, true);
		curl_setopt($curl_arr[$i], CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($curl_arr[$i], CURLOPT_USERAGENT, 'Mozilla/5.001 (windows; U; NT4.0; en-US; rv:1.0) Gecko/25250101');
		curl_setopt($curl_arr[$i], CURLOPT_TIMEOUT, 5);
		curl_multi_add_handle($master, $curl_arr[$i]);
	}

	do {
		curl_multi_exec($master, $running);
	} while ($running > 0);

	return curl_pilih($curl_arr);
}

/**
 * Select fastest server from curl array
 * @param array $curl_arr Array of curl handles
 * @return string Fastest server URL
 */
function curl_pilih($curl_arr)
{
	$min_time = 100;
	$min_ip = '';

	for ($i = 0; $i < count($curl_arr); $i++) {
		$info = curl_getinfo($curl_arr[$i], CURLINFO_TOTAL_TIME);
		$info1 = curl_getinfo($curl_arr[$i], CURLINFO_RESPONSE_CODE);
		$alamat = curl_getinfo($curl_arr[$i], CURLINFO_EFFECTIVE_URL);
		$alamat = str_ireplace("/", '', str_ireplace('http://', '', $alamat));

		if ($min_time > $info and $info1 == '200') {
			$min_time = $info;
			$min_ip = $alamat;
		}
	}
	return str_replace('cek.png', '', $min_ip);
}

/**
 * Check validation from local API
 * @param string $npsn NPSN code
 * @param string $jenis_validasi Validation type
 * @param string $email Email address
 * @return mixed Validation result
 */
function cek_validasi($npsn, $jenis_validasi, $email)
{
	$curl = curl_init();

	curl_setopt_array($curl, array(
		CURLOPT_URL => "http://localhost:5774/WebService/getValidation?npsn=$npsn&jenis_validasi=$jenis_validasi&email=$email",
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => "",
		CURLOPT_MAXREDIRS => 10,
		CURLOPT_TIMEOUT => 300000,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_CUSTOMREQUEST => "GET",
		CURLOPT_POSTFIELDS => "",
		CURLOPT_HTTPHEADER => array(
			"Authorization: Bearer eb96e950-7579-4fd1-82b8-9534a7df9e3f",
			"Postman-Token: b1460eae-f348-4d2f-86c8-7ac2a396d3bb",
			"cache-control: no-cache"
		),
	));

	$response = curl_exec($curl);
	$err = curl_error($curl);

	curl_close($curl);

	if ($err) {
		return "cURL Error #:" . $err;
	} else {
		$hasil = json_decode($response, 1);

		return $hasil['jumlah_invalid'];
	}
}
