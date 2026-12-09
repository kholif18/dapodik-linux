<?php
/**
 * Helpers Class
 * Common utility functions
 */

class Helpers {
	/**
	 * Debug print variable
	 */
	public static function debug($var, $label = '') {
		if(DEBUG) {
			echo "<pre>";
			if($label) echo "<strong>$label:</strong>\n";
			print_r($var);
			echo "</pre>";
		}
	}
	
	/**
	 * Log message to file
	 */
	public static function log($message, $file = null) {
		if($file === null) {
			$file = LOG_FILE;
		}
		$timestamp = date('Y-m-d H:i:s');
		$logMessage = "[$timestamp] $message\n";
		file_put_contents("log/$file", $logMessage, FILE_APPEND);
	}
	
	/**
	 * Format number with thousand separator
	 */
	public static function formatNumber($number) {
		return number_format($number, 0, ',', '.');
	}
	
	/**
	 * Sanitize string for SQL
	 */
	public static function sanitize($string) {
		return addslashes(trim($string));
	}

}
