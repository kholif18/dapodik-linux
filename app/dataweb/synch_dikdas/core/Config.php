<?php
/**
 * Config Class
 * Application configuration and constants
 */

class Config {
	// Database configuration
	public static $server = 'localhost:5437';
	public static $driver = 'postgres8';
	public static $database = 'pendataan';
	public static $schema = 'public';
	public static $resu = 'postgres';
	public static $drowssap = ''; // Will be set from encrypted file
	public static $zip = '';
	
	// Server configuration
	public static $ipDikdas = '';
	public static $server_url = '';
	public static $last_update_url = '';
	public static $dynamic_server_url = '';
	public static $port = 3030;
	public static $portDikdas = 80;
	
	// Connection settings
	public static $returntransfer = true;
	public static $connecttimeout = 5;
	// Harus > 120 detik: server membatalkan query macet di 120 detik dan
	// merespons error_code=1; client perlu sempat menerima respons itu.
	public static $timeout = 300;
	
	// Iteration settings
	public static $iterasi = 2;
	public static $iterasi_timeout = 6;
	public static $iterasi_internal_error = 3;
	public static $iterasi_get_parent = 5;
	public static $sleep = 15;
}
