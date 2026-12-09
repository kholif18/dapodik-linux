<?php
/**
 * SyncDatabase Trait
 * Database operations for synchronization
 */

trait SyncDatabase {
	/**
	 * Execute multiple SQL queries
	 */
	protected function executeQueries($queries) {
		$success = 0;
		$failed = 0;
		
		foreach($queries as $query) {
            if (empty(trim($query))) {
                continue;
            }
			try {
				$this->conn->Execute($query);
				$success++;
			} catch(Exception $e) {
				$failed++;
				$this->logSync("Query Error: " . $e->getMessage());
			}
		}
		
		return array('success' => $success, 'failed' => $failed);
	}
	
	/**
	 * Generate SQL INSERT statement
	 */
	protected function generateSql($table, $data) {
		$columns = array_keys($data);
		$values = array_values($data);
		
		$sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (";
		$sql .= implode(', ', array_map(function($v) {
			return $this->conn->qstr($v);
		}, $values));
		$sql .= ")";
		
		return $sql;
	}
}
