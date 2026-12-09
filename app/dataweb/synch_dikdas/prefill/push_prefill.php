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

$hash_data = "94bc6261-eaad-4a4d-8057-f2c5c7fc212d=94bc6261-eaad-4a4d-8057-f2c5c7fc212d";
	
function doEncrypt($string) {
	global $hash_data;
	
		$str = str_rot13($string);
		$token = $hash_data;
		$key = substr($token,0,1).substr($token,10,11).substr($token,20,21);
		$str = doCooking($string, 1, $key);
		return $str;
	}

function doCooking($text, $crypt, $secret_key, $alg='aes-128-ctr') {
	global $hash_data;
	
		$output = false;

		$secret_iv = $hash_data;
		$key = hash('sha256', $secret_key,true);
		$iv = substr(hash('sha256', $secret_iv), 0, 16);

		$output = openssl_encrypt($text, $alg, $key, 0, $iv);

		return $output;
	}

require_once('../sinkronisasi.php');
$sync = new Sync();
// $salt = "D3V<-202G@!!!P3rj03ngAnM45!Hb3l03mB3r4khiR54y4nK!!!@P@UDD45M3N->";
$salt = "PR0D<-2027@!!!P3rj03ngAnM45!Hb3l03mB3r4khiR54y4nK!!!@P@UDD45M3N->";
$prefsync = false; // jika setelah reg selesai langsung sync >> true

$kode_registrasi = $_GET['kode_registrasi'];
$username = trim($_GET['username']);
$password = md5(trim($_GET['password']));
$password_new = doEncrypt(trim($_GET['password']));
$kode_decode = base_convert($kode_registrasi,32,10);

$err[51] = "File prefill tidak ditemukan.";
$err[52] = "Terdapat kesalahan dalam mengekstrak file.";
$err[12] = "Terdapat kesalahan dalam koneksi database.";
$err[15] = "Gagal dalam membuat file temporary.";
$err[7] = "Proses registrasi tidak sempurna, silakan login dan cek konsistensi data.";
$err[8] = "Aplikasi sudah pernah diregistrasi.";

$pushpref = push_dataPrefill($kode_decode,$username,$password,$password_new);

if ($pushpref === true) {
	$is_connect = $sync->isConnect();
	if($is_connect && $prefsync){
		#AUDIT 3
		header_remove('Set-Cookie');
		session_start();
		if(setSession($kode_decode) && $prefsync){
			$sekolah_id = $_SESSION[LOGIN]['sekolah_id'];
			$kode_registrasi = $_SESSION[LOGIN]['kode_registrasi'];
			$pengguna_id = $_SESSION[LOGIN]['pengguna_id'];
			
			unset($_SESSION[SYNC]['is_end']);
			
			$sync->sekolah_id = $sekolah_id;
			$sync->kode_registrasi = $kode_registrasi;
			$sync->pengguna_id = $pengguna_id;
		
			$sync->prolog();	
			$sync->ref2local();
			$sync->server2local();
			$sync->epilog();
			
			unset($_SESSION[LOGIN]);
			unset($_SESSION[SYNC]);
			exit();
		}
	}
	$sync->lastMessage("Registrasi selesai");
	exit();
}else{
	$message = $err[$pushpref];
	$sync->halt($message);
}


function setSession($kode_registrasi){
    $conn = Factory::getConn();
	if($kode_registrasi) {
		$rsSekolah = $conn->getRow("select * from sekolah where kode_registrasi = '$kode_registrasi'");
		if($rsSekolah['sekolah_id'] != '')
		{
			$rsPengguna = $conn->getRow("select * from man_akses.pengguna where sekolah_id = '$rsSekolah[sekolah_id]'");
			if(!$rsPengguna){
				$rsPengguna['pengguna_id'] = 'E0159E0F-2CF5-E011-B8EB-0BEBCB8974BA';
				$rsPengguna['username'] = 'Prefill';
			}
			$_SESSION[LOGIN]['sekolah_id'] 	= strtolower($rsSekolah['sekolah_id']);
			$_SESSION[LOGIN]['nama_sekolah'] 	= $rsSekolah['nama'];
			$_SESSION[LOGIN]['kode_registrasi'] = $kode_registrasi;
			$_SESSION[LOGIN]['pengguna_id'] 	= $rsPengguna['pengguna_id'];
			$_SESSION[LOGIN]['username'] 		= $rsPengguna['username'];	
			$_SESSION[LOGIN]['pengguna']		= $_SESSION[LOGIN]['username'];
			$_SESSION[LOGIN]['nama_pengguna'] 		= $rsPengguna['nama'];	
			$kode_registrasi			= $kode_registrasi;
			$sekolah_id					= $rsSekolah['sekolah_id'];
			return true;
		}
	}
	return false;
}

function push_dataPrefill($kode,$username, $password, $password_new){
	global $salt,$sync;
	$sync->statusProgress("Mempersiapkan proses registrasi");

	$conn = Factory::getConn();
	
	$sekolah_id = $conn->GetOne("select sekolah_id from sekolah where kode_registrasi='$kode'");
	
	if($sekolah_id){
		$id_instalasi = $conn->GetOne("select id_instalasi from instalasi where sekolah_id = '{$sekolah_id}'");
	}
	
	if($id_instalasi){
		$cek_data = $conn->GetOne("select count(1) 
		from sync_log 
		where id_instalasi = '{$id_instalasi}'");
		
		if($cek_data){
			return 8;
		}
		
	}
	
	
	
	$data   = array();
	$encode = md5($kode.$salt.$username.$salt.$password).".prf";
	$encode_new = md5($kode.$salt.$username.$salt.$password_new).".prf";
	
	$getPrefillPath = get_prefill_path($encode);
	$getPrefillPath_new = get_prefill_path($encode_new);
	if ($getPrefillPath == 51 and $getPrefillPath_new == 51) {
		return $getPrefillPath;
		
	}
	
	if ($getPrefillPath == 51){
		$filee =  '"'.$getPrefillPath_new.'"';
		$getPrefillPath = $getPrefillPath_new;
	}
	if ($getPrefillPath_new == 51){
		$filee =  '"'.$getPrefillPath.'"';
		$getPrefillPath = $getPrefillPath;
	}

	$pass = md5($salt.$kode);
	
	$time_start = microtime(true);
	$time_end = microtime(true);
	$time = $time_end - $time_start; 
	
	$path = dirname(__FILE__);
	$cmd = "\"".dirname(__FILE__)."\\7za.exe\" e $filee  -p$pass -so > \"".dirname(__FILE__)."\\data.txt\"";

	system($cmd);

	$sync->statusProgress("Memulai proses registrasi");

	$f = $path."\\data.txt";
	
	$push = PushDataLokal($f);
	
	unlink($f);
	
	if($push === true){
		unlink($getPrefillPath);
	}
	$time_end_q = microtime(true);
	$time_q = round($time_end_q - $time_start);
	$sync->statusProgress("Mengakhiri proses registrasi");
	return $push;
}

function PushDataLokal($file)
{
	global $sync,$pathconfig;
	
	ini_set('memory_limit', '-1');
	$ret = true;
	$respon = array();
	
	$conn = Factory::getConn();
	
	if(file_exists("$pathconfig/install.ini")){ 
			$conf = parse_ini_file("$pathconfig/install.ini"); 
	}else{
			$sync->halt('Setingan konfigurasi tidak benar !');
	}

	$appID = $conf['appid'];

	if (!$conn) {
	  return 12;
	}

//menghitung jumlah data	
	$sync->statusProgress("Pengecekan file prefill");
	$linecount = 0;
	$handle = fopen($file, "r");
	while(!feof($handle)){
	  $line = fgets($handle);
	  $linecount++;
	}
	fclose($handle);
	
	if (($fh = @fopen($file,'rb')) !== false) {
		$i=0;
		while (!feof($fh) ) {
			$get = fgets($fh);
			if($get){
				$query = gzinflate(base64_decode($get));
				$query = mb_convert_encoding($query, "UTF-8", "Windows-1252");

				$tb = str_replace('WITH upsert AS (UPDATE','',$query);
				$tb = strstr($tb,'SET',true);
				$table = trim($tb);
				
				//test
				if($table == 'public.sync_log' or $table == 'public.table_sync_log')
				{
					$query = str_replace('id_instalasi=null', "id_instalasi='".$appID."' ", $query);
					$query = str_replace("and id_instalasi=''", "", $query);
					$query = str_replace("id_instalasi='' and", "", $query);
					$query = str_replace(", id_instalasi)", ")", $query);
					$query = str_replace(", null ", "", $query);
					$query = str_replace("SELECT '", "SELECT '".$appID."', '", $query);
					$query = str_replace('{', '', $query);
					$query = str_replace('}', '', $query);
					
				}
				elseif($table == 'public.instalasi' or $table == 'instalasi' or empty($table) or $table == ''){
					$ket_link = $conn->GetOne("select  uuid_generate_v4(); ");
					$query = str_replace('uuid_generate_v4()',$ket_link, $query);
				}
				//test
				
				$result1 = $conn->Execute($query);
				$error = $conn->ErrorMsg();
				$errorno = $conn->ErrorNo();
				
				$i++;
				if(($i%100)==0){
					$table = str_replace('ref.','',str_replace('public.', '', $table));
					if($table == '')
						$table = 'File Konfigurasi';
					//echo 'Memproses data '.round($i/$linecount*100).'% ['.ucwords(str_replace('_',' ',$table)).'] ';
					$sync->statusProgress('Memproses data '.round($i/$linecount*100).'% ['.ucwords(str_replace('_',' ',$table)).'] ');
					$sync->logSync("Data ke $i");
				}
					
				if(stripos($query,'UPDATE man_akses.pengguna'))
					continue;
					
				if(stripos($error,'closed the connection'))
					continue;
					
				if($errorno and !(stripos(strtolower($table),'dwal'))){
						$ret = 7;
						$respon[$table]['id_failed'][]=1;
						$err_msg = $error."\n".$query;
						$sync->logSync($err_msg);
				}else{
					$respon[$table]['id_success'][]=1;
				}
			}
		}
		fclose($fh);
	}else{
		return 15;
	}
	
	$_SESSION[SYNC]['info_data']['prefill']=$respon;
	
	return $ret;
}

function get_prefill_path($prefill_name){

	$drives=str_replace("Drives: ","",shell_exec("fsutil fsinfo drives"));
	$drives=str_replace(':\\',",",$drives);
	$drives=(!$drives)?'c':$drives;
	$arr_drives=array_reverse(explode(",",$drives));
	foreach($arr_drives as $drive){
		$drive=trim($drive);
		if($drive!=""){
			$root_folder=$drive.":\\prefill_dapodik\\";
			if(file_exists($root_folder)){
				$it=new RecursiveDirectoryIterator($root_folder);
				foreach(new RecursiveIteratorIterator($it) as $file){
					$part_file=explode("\\",$file);
					if(in_array($prefill_name,$part_file))
					{
						return $file;
					}
				}
			}
		}
	}
	return 51;
}