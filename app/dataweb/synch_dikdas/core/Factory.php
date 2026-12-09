<?php
/**
 * Factory Class
 * Database connection singleton pattern (matches original sink_factory.php)
 */

class Factory {
	private static $conn = null;
	private static $pdo = null;
	
	public static function getConn() {
		if (self::$conn == null) {
			self::$conn = self::createConn();
		}
		return self::$conn;
	}
	
	private static function createConn() {
        // Load ADOdb
        if(file_exists('includes/adodb/adodb.inc.php')) {
            require_once('includes/adodb/adodb.inc.php');
		    require_once('includes/adodb/adodb-exceptions.inc.php');
        }
        if(file_exists('../includes/adodb/adodb.inc.php')) {
            require_once('../includes/adodb/adodb.inc.php');
		    require_once('../includes/adodb/adodb-exceptions.inc.php');
        }
		
		
		// Use Config class properties (set from sinkronisasi.php)
		$conn = ADONewConnection(Config::$driver);
		
		// Connect using Config properties
		if(!$conn->Connect(Config::$server, Config::$resu, Config::$drowssap, Config::$database)){
			die("<p>Error : Tidak bisa melakukan koneksi dengan database </p>");
		}
		
		$conn->SetFetchMode(ADODB_FETCH_ASSOC);
		
		return $conn;
	}
	
	public static function getPDO() {
		if (self::$pdo == null) {
			// Extract connection details from Config
			$server_parts = explode(':', Config::$server);
			$host = $server_parts[0];
			$port = isset($server_parts[1]) ? $server_parts[1] : '5432';
			
			$dsn = "pgsql:host=$host;port=$port;dbname=" . Config::$database;
			self::$pdo = new PDO($dsn, Config::$resu, Config::$drowssap);
		}
		return self::$pdo;
	}
	
	public static function close() {
		if (self::$conn) {
			self::$conn->Close();
			self::$conn = null;
		}
		self::$pdo = null;
	}
}
