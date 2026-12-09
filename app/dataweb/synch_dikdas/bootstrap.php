<?php
/**
 * Bootstrap File
 * Application entry point - loads all core components
 */

// Define constants (if not already defined)
if(!defined('SYNC')) define('SYNC', 'SYNC');
if(!defined('DEBUG')) define('DEBUG', 1);
if(!defined('LOGIN')) define('LOGIN', 'LOGIN');
if(!defined('VERSI')) define('VERSI', '914');
if(!defined('LOG_FILE')) define('LOG_FILE', 'log_' . date('Y-m-d__H-i-s') . '.txt');

// Load Defuse Crypto library
if(!class_exists('Defuse\Crypto\Crypto')) {
	require_once('includes/js/defuse-crypto.phar');
}

// Load core classes
require_once('core/Config.php');
require_once('core/Factory.php');
require_once('core/Helpers.php');
require_once('core/SqlGetdate.php');

// Load traits
require_once('core/SyncDatabase.php');
require_once('core/SyncCommunication.php');
require_once('core/SyncLogger.php');

// Load main Sync class
require_once('core/Sync.php');

// Set error handler
if(!DEBUG) {
	error_reporting(0);
	ini_set('display_errors', 'Off');
}
