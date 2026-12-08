<?php

namespace DataDikdas\Model\om;

use \BasePeer;
use \Criteria;
use \PDO;
use \PDOStatement;
use \Propel;
use \PropelException;
use \PropelPDO;
use DataDikdas\Model\LoggedActions;
use DataDikdas\Model\LoggedActionsPeer;
use DataDikdas\Model\map\LoggedActionsTableMap;

/**
 * Base static class for performing query and update operations on the 'audit.logged_actions' table.
 *
 * 
 *
 * @package propel.generator.DataDikdas.Model.om
 */
abstract class BaseLoggedActionsPeer
{

    /** the default database name for this class */
    const DATABASE_NAME = 'pendataan';

    /** the table name for this class */
    const TABLE_NAME = 'audit.logged_actions';

    /** the related Propel class for this table */
    const OM_CLASS = 'DataDikdas\\Model\\LoggedActions';

    /** the related TableMap class for this table */
    const TM_CLASS = 'LoggedActionsTableMap';

    /** The total number of columns. */
    const NUM_COLUMNS = 17;

    /** The number of lazy-loaded columns. */
    const NUM_LAZY_LOAD_COLUMNS = 0;

    /** The number of columns to hydrate (NUM_COLUMNS - NUM_LAZY_LOAD_COLUMNS) */
    const NUM_HYDRATE_COLUMNS = 17;

    /** the column name for the event_id field */
    const EVENT_ID = 'audit.logged_actions.event_id';

    /** the column name for the schema_name field */
    const SCHEMA_NAME = 'audit.logged_actions.schema_name';

    /** the column name for the table_name field */
    const TABLE_NAME = 'audit.logged_actions.table_name';

    /** the column name for the relid field */
    const RELID = 'audit.logged_actions.relid';

    /** the column name for the session_user_name field */
    const SESSION_USER_NAME = 'audit.logged_actions.session_user_name';

    /** the column name for the action_tstamp_tx field */
    const ACTION_TSTAMP_TX = 'audit.logged_actions.action_tstamp_tx';

    /** the column name for the action_tstamp_stm field */
    const ACTION_TSTAMP_STM = 'audit.logged_actions.action_tstamp_stm';

    /** the column name for the action_tstamp_clk field */
    const ACTION_TSTAMP_CLK = 'audit.logged_actions.action_tstamp_clk';

    /** the column name for the transaction_id field */
    const TRANSACTION_ID = 'audit.logged_actions.transaction_id';

    /** the column name for the application_name field */
    const APPLICATION_NAME = 'audit.logged_actions.application_name';

    /** the column name for the client_addr field */
    const CLIENT_ADDR = 'audit.logged_actions.client_addr';

    /** the column name for the client_port field */
    const CLIENT_PORT = 'audit.logged_actions.client_port';

    /** the column name for the client_query field */
    const CLIENT_QUERY = 'audit.logged_actions.client_query';

    /** the column name for the action field */
    const ACTION = 'audit.logged_actions.action';

    /** the column name for the row_data field */
    const ROW_DATA = 'audit.logged_actions.row_data';

    /** the column name for the changed_fields field */
    const CHANGED_FIELDS = 'audit.logged_actions.changed_fields';

    /** the column name for the statement_only field */
    const STATEMENT_ONLY = 'audit.logged_actions.statement_only';

    /** The default string format for model objects of the related table **/
    const DEFAULT_STRING_FORMAT = 'YAML';

    /**
     * An identiy map to hold any loaded instances of LoggedActions objects.
     * This must be public so that other peer classes can access this when hydrating from JOIN
     * queries.
     * @var        array LoggedActions[]
     */
    public static $instances = array();


    /**
     * holds an array of fieldnames
     *
     * first dimension keys are the type constants
     * e.g. LoggedActionsPeer::$fieldNames[LoggedActionsPeer::TYPE_PHPNAME][0] = 'Id'
     */
    protected static $fieldNames = array (
        BasePeer::TYPE_PHPNAME => array ('EventId', 'SchemaName', 'TableName', 'Relid', 'SessionUserName', 'ActionTstampTx', 'ActionTstampStm', 'ActionTstampClk', 'TransactionId', 'ApplicationName', 'ClientAddr', 'ClientPort', 'ClientQuery', 'Action', 'RowData', 'ChangedFields', 'StatementOnly', ),
        BasePeer::TYPE_STUDLYPHPNAME => array ('eventId', 'schemaName', 'tableName', 'relid', 'sessionUserName', 'actionTstampTx', 'actionTstampStm', 'actionTstampClk', 'transactionId', 'applicationName', 'clientAddr', 'clientPort', 'clientQuery', 'action', 'rowData', 'changedFields', 'statementOnly', ),
        BasePeer::TYPE_COLNAME => array (LoggedActionsPeer::EVENT_ID, LoggedActionsPeer::SCHEMA_NAME, LoggedActionsPeer::TABLE_NAME, LoggedActionsPeer::RELID, LoggedActionsPeer::SESSION_USER_NAME, LoggedActionsPeer::ACTION_TSTAMP_TX, LoggedActionsPeer::ACTION_TSTAMP_STM, LoggedActionsPeer::ACTION_TSTAMP_CLK, LoggedActionsPeer::TRANSACTION_ID, LoggedActionsPeer::APPLICATION_NAME, LoggedActionsPeer::CLIENT_ADDR, LoggedActionsPeer::CLIENT_PORT, LoggedActionsPeer::CLIENT_QUERY, LoggedActionsPeer::ACTION, LoggedActionsPeer::ROW_DATA, LoggedActionsPeer::CHANGED_FIELDS, LoggedActionsPeer::STATEMENT_ONLY, ),
        BasePeer::TYPE_RAW_COLNAME => array ('EVENT_ID', 'SCHEMA_NAME', 'TABLE_NAME', 'RELID', 'SESSION_USER_NAME', 'ACTION_TSTAMP_TX', 'ACTION_TSTAMP_STM', 'ACTION_TSTAMP_CLK', 'TRANSACTION_ID', 'APPLICATION_NAME', 'CLIENT_ADDR', 'CLIENT_PORT', 'CLIENT_QUERY', 'ACTION', 'ROW_DATA', 'CHANGED_FIELDS', 'STATEMENT_ONLY', ),
        BasePeer::TYPE_FIELDNAME => array ('event_id', 'schema_name', 'table_name', 'relid', 'session_user_name', 'action_tstamp_tx', 'action_tstamp_stm', 'action_tstamp_clk', 'transaction_id', 'application_name', 'client_addr', 'client_port', 'client_query', 'action', 'row_data', 'changed_fields', 'statement_only', ),
        BasePeer::TYPE_NUM => array (0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, )
    );

    /**
     * holds an array of keys for quick access to the fieldnames array
     *
     * first dimension keys are the type constants
     * e.g. LoggedActionsPeer::$fieldNames[BasePeer::TYPE_PHPNAME]['Id'] = 0
     */
    protected static $fieldKeys = array (
        BasePeer::TYPE_PHPNAME => array ('EventId' => 0, 'SchemaName' => 1, 'TableName' => 2, 'Relid' => 3, 'SessionUserName' => 4, 'ActionTstampTx' => 5, 'ActionTstampStm' => 6, 'ActionTstampClk' => 7, 'TransactionId' => 8, 'ApplicationName' => 9, 'ClientAddr' => 10, 'ClientPort' => 11, 'ClientQuery' => 12, 'Action' => 13, 'RowData' => 14, 'ChangedFields' => 15, 'StatementOnly' => 16, ),
        BasePeer::TYPE_STUDLYPHPNAME => array ('eventId' => 0, 'schemaName' => 1, 'tableName' => 2, 'relid' => 3, 'sessionUserName' => 4, 'actionTstampTx' => 5, 'actionTstampStm' => 6, 'actionTstampClk' => 7, 'transactionId' => 8, 'applicationName' => 9, 'clientAddr' => 10, 'clientPort' => 11, 'clientQuery' => 12, 'action' => 13, 'rowData' => 14, 'changedFields' => 15, 'statementOnly' => 16, ),
        BasePeer::TYPE_COLNAME => array (LoggedActionsPeer::EVENT_ID => 0, LoggedActionsPeer::SCHEMA_NAME => 1, LoggedActionsPeer::TABLE_NAME => 2, LoggedActionsPeer::RELID => 3, LoggedActionsPeer::SESSION_USER_NAME => 4, LoggedActionsPeer::ACTION_TSTAMP_TX => 5, LoggedActionsPeer::ACTION_TSTAMP_STM => 6, LoggedActionsPeer::ACTION_TSTAMP_CLK => 7, LoggedActionsPeer::TRANSACTION_ID => 8, LoggedActionsPeer::APPLICATION_NAME => 9, LoggedActionsPeer::CLIENT_ADDR => 10, LoggedActionsPeer::CLIENT_PORT => 11, LoggedActionsPeer::CLIENT_QUERY => 12, LoggedActionsPeer::ACTION => 13, LoggedActionsPeer::ROW_DATA => 14, LoggedActionsPeer::CHANGED_FIELDS => 15, LoggedActionsPeer::STATEMENT_ONLY => 16, ),
        BasePeer::TYPE_RAW_COLNAME => array ('EVENT_ID' => 0, 'SCHEMA_NAME' => 1, 'TABLE_NAME' => 2, 'RELID' => 3, 'SESSION_USER_NAME' => 4, 'ACTION_TSTAMP_TX' => 5, 'ACTION_TSTAMP_STM' => 6, 'ACTION_TSTAMP_CLK' => 7, 'TRANSACTION_ID' => 8, 'APPLICATION_NAME' => 9, 'CLIENT_ADDR' => 10, 'CLIENT_PORT' => 11, 'CLIENT_QUERY' => 12, 'ACTION' => 13, 'ROW_DATA' => 14, 'CHANGED_FIELDS' => 15, 'STATEMENT_ONLY' => 16, ),
        BasePeer::TYPE_FIELDNAME => array ('event_id' => 0, 'schema_name' => 1, 'table_name' => 2, 'relid' => 3, 'session_user_name' => 4, 'action_tstamp_tx' => 5, 'action_tstamp_stm' => 6, 'action_tstamp_clk' => 7, 'transaction_id' => 8, 'application_name' => 9, 'client_addr' => 10, 'client_port' => 11, 'client_query' => 12, 'action' => 13, 'row_data' => 14, 'changed_fields' => 15, 'statement_only' => 16, ),
        BasePeer::TYPE_NUM => array (0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, )
    );

    /**
     * Translates a fieldname to another type
     *
     * @param      string $name field name
     * @param      string $fromType One of the class type constants BasePeer::TYPE_PHPNAME, BasePeer::TYPE_STUDLYPHPNAME
     *                         BasePeer::TYPE_COLNAME, BasePeer::TYPE_FIELDNAME, BasePeer::TYPE_NUM
     * @param      string $toType   One of the class type constants
     * @return string          translated name of the field.
     * @throws PropelException - if the specified name could not be found in the fieldname mappings.
     */
    public static function translateFieldName($name, $fromType, $toType)
    {
        $toNames = LoggedActionsPeer::getFieldNames($toType);
        $key = isset(LoggedActionsPeer::$fieldKeys[$fromType][$name]) ? LoggedActionsPeer::$fieldKeys[$fromType][$name] : null;
        if ($key === null) {
            throw new PropelException("'$name' could not be found in the field names of type '$fromType'. These are: " . print_r(LoggedActionsPeer::$fieldKeys[$fromType], true));
        }

        return $toNames[$key];
    }

    /**
     * Returns an array of field names.
     *
     * @param      string $type The type of fieldnames to return:
     *                      One of the class type constants BasePeer::TYPE_PHPNAME, BasePeer::TYPE_STUDLYPHPNAME
     *                      BasePeer::TYPE_COLNAME, BasePeer::TYPE_FIELDNAME, BasePeer::TYPE_NUM
     * @return array           A list of field names
     * @throws PropelException - if the type is not valid.
     */
    public static function getFieldNames($type = BasePeer::TYPE_PHPNAME)
    {
        if (!array_key_exists($type, LoggedActionsPeer::$fieldNames)) {
            throw new PropelException('Method getFieldNames() expects the parameter $type to be one of the class constants BasePeer::TYPE_PHPNAME, BasePeer::TYPE_STUDLYPHPNAME, BasePeer::TYPE_COLNAME, BasePeer::TYPE_FIELDNAME, BasePeer::TYPE_NUM. ' . $type . ' was given.');
        }

        return LoggedActionsPeer::$fieldNames[$type];
    }

    /**
     * Convenience method which changes table.column to alias.column.
     *
     * Using this method you can maintain SQL abstraction while using column aliases.
     * <code>
     *		$c->addAlias("alias1", TablePeer::TABLE_NAME);
     *		$c->addJoin(TablePeer::alias("alias1", TablePeer::PRIMARY_KEY_COLUMN), TablePeer::PRIMARY_KEY_COLUMN);
     * </code>
     * @param      string $alias The alias for the current table.
     * @param      string $column The column name for current table. (i.e. LoggedActionsPeer::COLUMN_NAME).
     * @return string
     */
    public static function alias($alias, $column)
    {
        return str_replace(LoggedActionsPeer::TABLE_NAME.'.', $alias.'.', $column);
    }

    /**
     * Add all the columns needed to create a new object.
     *
     * Note: any columns that were marked with lazyLoad="true" in the
     * XML schema will not be added to the select list and only loaded
     * on demand.
     *
     * @param      Criteria $criteria object containing the columns to add.
     * @param      string   $alias    optional table alias
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function addSelectColumns(Criteria $criteria, $alias = null)
    {
        if (null === $alias) {
            $criteria->addSelectColumn(LoggedActionsPeer::EVENT_ID);
            $criteria->addSelectColumn(LoggedActionsPeer::SCHEMA_NAME);
            $criteria->addSelectColumn(LoggedActionsPeer::TABLE_NAME);
            $criteria->addSelectColumn(LoggedActionsPeer::RELID);
            $criteria->addSelectColumn(LoggedActionsPeer::SESSION_USER_NAME);
            $criteria->addSelectColumn(LoggedActionsPeer::ACTION_TSTAMP_TX);
            $criteria->addSelectColumn(LoggedActionsPeer::ACTION_TSTAMP_STM);
            $criteria->addSelectColumn(LoggedActionsPeer::ACTION_TSTAMP_CLK);
            $criteria->addSelectColumn(LoggedActionsPeer::TRANSACTION_ID);
            $criteria->addSelectColumn(LoggedActionsPeer::APPLICATION_NAME);
            $criteria->addSelectColumn(LoggedActionsPeer::CLIENT_ADDR);
            $criteria->addSelectColumn(LoggedActionsPeer::CLIENT_PORT);
            $criteria->addSelectColumn(LoggedActionsPeer::CLIENT_QUERY);
            $criteria->addSelectColumn(LoggedActionsPeer::ACTION);
            $criteria->addSelectColumn(LoggedActionsPeer::ROW_DATA);
            $criteria->addSelectColumn(LoggedActionsPeer::CHANGED_FIELDS);
            $criteria->addSelectColumn(LoggedActionsPeer::STATEMENT_ONLY);
        } else {
            $criteria->addSelectColumn($alias . '.event_id');
            $criteria->addSelectColumn($alias . '.schema_name');
            $criteria->addSelectColumn($alias . '.table_name');
            $criteria->addSelectColumn($alias . '.relid');
            $criteria->addSelectColumn($alias . '.session_user_name');
            $criteria->addSelectColumn($alias . '.action_tstamp_tx');
            $criteria->addSelectColumn($alias . '.action_tstamp_stm');
            $criteria->addSelectColumn($alias . '.action_tstamp_clk');
            $criteria->addSelectColumn($alias . '.transaction_id');
            $criteria->addSelectColumn($alias . '.application_name');
            $criteria->addSelectColumn($alias . '.client_addr');
            $criteria->addSelectColumn($alias . '.client_port');
            $criteria->addSelectColumn($alias . '.client_query');
            $criteria->addSelectColumn($alias . '.action');
            $criteria->addSelectColumn($alias . '.row_data');
            $criteria->addSelectColumn($alias . '.changed_fields');
            $criteria->addSelectColumn($alias . '.statement_only');
        }
    }

    /**
     * Returns the number of rows matching criteria.
     *
     * @param      Criteria $criteria
     * @param      boolean $distinct Whether to select only distinct columns; deprecated: use Criteria->setDistinct() instead.
     * @param      PropelPDO $con
     * @return int Number of matching rows.
     */
    public static function doCount(Criteria $criteria, $distinct = false, PropelPDO $con = null)
    {
        // we may modify criteria, so copy it first
        $criteria = clone $criteria;

        // We need to set the primary table name, since in the case that there are no WHERE columns
        // it will be impossible for the BasePeer::createSelectSql() method to determine which
        // tables go into the FROM clause.
        $criteria->setPrimaryTableName(LoggedActionsPeer::TABLE_NAME);

        if ($distinct && !in_array(Criteria::DISTINCT, $criteria->getSelectModifiers())) {
            $criteria->setDistinct();
        }

        if (!$criteria->hasSelectClause()) {
            LoggedActionsPeer::addSelectColumns($criteria);
        }

        $criteria->clearOrderByColumns(); // ORDER BY won't ever affect the count
        $criteria->setDbName(LoggedActionsPeer::DATABASE_NAME); // Set the correct dbName

        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_READ);
        }
        // BasePeer returns a PDOStatement
        $stmt = BasePeer::doCount($criteria, $con);

        if ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $count = (int) $row[0];
        } else {
            $count = 0; // no rows returned; we infer that means 0 matches.
        }
        $stmt->closeCursor();

        return $count;
    }
    /**
     * Selects one object from the DB.
     *
     * @param      Criteria $criteria object used to create the SELECT statement.
     * @param      PropelPDO $con
     * @return                 LoggedActions
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function doSelectOne(Criteria $criteria, PropelPDO $con = null)
    {
        $critcopy = clone $criteria;
        $critcopy->setLimit(1);
        $objects = LoggedActionsPeer::doSelect($critcopy, $con);
        if ($objects) {
            return $objects[0];
        }

        return null;
    }
    /**
     * Selects several row from the DB.
     *
     * @param      Criteria $criteria The Criteria object used to build the SELECT statement.
     * @param      PropelPDO $con
     * @return array           Array of selected Objects
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function doSelect(Criteria $criteria, PropelPDO $con = null)
    {
        return LoggedActionsPeer::populateObjects(LoggedActionsPeer::doSelectStmt($criteria, $con));
    }
    /**
     * Prepares the Criteria object and uses the parent doSelect() method to execute a PDOStatement.
     *
     * Use this method directly if you want to work with an executed statement directly (for example
     * to perform your own object hydration).
     *
     * @param      Criteria $criteria The Criteria object used to build the SELECT statement.
     * @param      PropelPDO $con The connection to use
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     * @return PDOStatement The executed PDOStatement object.
     * @see        BasePeer::doSelect()
     */
    public static function doSelectStmt(Criteria $criteria, PropelPDO $con = null)
    {
        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_READ);
        }

        if (!$criteria->hasSelectClause()) {
            $criteria = clone $criteria;
            LoggedActionsPeer::addSelectColumns($criteria);
        }

        // Set the correct dbName
        $criteria->setDbName(LoggedActionsPeer::DATABASE_NAME);

        // BasePeer returns a PDOStatement
        return BasePeer::doSelect($criteria, $con);
    }
    /**
     * Adds an object to the instance pool.
     *
     * Propel keeps cached copies of objects in an instance pool when they are retrieved
     * from the database.  In some cases -- especially when you override doSelect*()
     * methods in your stub classes -- you may need to explicitly add objects
     * to the cache in order to ensure that the same objects are always returned by doSelect*()
     * and retrieveByPK*() calls.
     *
     * @param      LoggedActions $obj A LoggedActions object.
     * @param      string $key (optional) key to use for instance map (for performance boost if key was already calculated externally).
     */
    public static function addInstanceToPool($obj, $key = null)
    {
        if (Propel::isInstancePoolingEnabled()) {
            if ($key === null) {
                $key = (string) $obj->getEventId();
            } // if key === null
            LoggedActionsPeer::$instances[$key] = $obj;
        }
    }

    /**
     * Removes an object from the instance pool.
     *
     * Propel keeps cached copies of objects in an instance pool when they are retrieved
     * from the database.  In some cases -- especially when you override doDelete
     * methods in your stub classes -- you may need to explicitly remove objects
     * from the cache in order to prevent returning objects that no longer exist.
     *
     * @param      mixed $value A LoggedActions object or a primary key value.
     *
     * @return void
     * @throws PropelException - if the value is invalid.
     */
    public static function removeInstanceFromPool($value)
    {
        if (Propel::isInstancePoolingEnabled() && $value !== null) {
            if (is_object($value) && $value instanceof LoggedActions) {
                $key = (string) $value->getEventId();
            } elseif (is_scalar($value)) {
                // assume we've been passed a primary key
                $key = (string) $value;
            } else {
                $e = new PropelException("Invalid value passed to removeInstanceFromPool().  Expected primary key or LoggedActions object; got " . (is_object($value) ? get_class($value) . ' object.' : var_export($value,true)));
                throw $e;
            }

            unset(LoggedActionsPeer::$instances[$key]);
        }
    } // removeInstanceFromPool()

    /**
     * Retrieves a string version of the primary key from the DB resultset row that can be used to uniquely identify a row in this table.
     *
     * For tables with a single-column primary key, that simple pkey value will be returned.  For tables with
     * a multi-column primary key, a serialize()d version of the primary key will be returned.
     *
     * @param      string $key The key (@see getPrimaryKeyHash()) for this instance.
     * @return   LoggedActions Found object or null if 1) no instance exists for specified key or 2) instance pooling has been disabled.
     * @see        getPrimaryKeyHash()
     */
    public static function getInstanceFromPool($key)
    {
        if (Propel::isInstancePoolingEnabled()) {
            if (isset(LoggedActionsPeer::$instances[$key])) {
                return LoggedActionsPeer::$instances[$key];
            }
        }

        return null; // just to be explicit
    }
    
    /**
     * Clear the instance pool.
     *
     * @return void
     */
    public static function clearInstancePool($and_clear_all_references = false)
    {
      if ($and_clear_all_references)
      {
        foreach (LoggedActionsPeer::$instances as $instance)
        {
          $instance->clearAllReferences(true);
        }
      }
        LoggedActionsPeer::$instances = array();
    }
    
    /**
     * Method to invalidate the instance pool of all tables related to audit.logged_actions
     * by a foreign key with ON DELETE CASCADE
     */
    public static function clearRelatedInstancePool()
    {
    }

    /**
     * Retrieves a string version of the primary key from the DB resultset row that can be used to uniquely identify a row in this table.
     *
     * For tables with a single-column primary key, that simple pkey value will be returned.  For tables with
     * a multi-column primary key, a serialize()d version of the primary key will be returned.
     *
     * @param      array $row PropelPDO resultset row.
     * @param      int $startcol The 0-based offset for reading from the resultset row.
     * @return string A string version of PK or null if the components of primary key in result array are all null.
     */
    public static function getPrimaryKeyHashFromRow($row, $startcol = 0)
    {
        // If the PK cannot be derived from the row, return null.
        if ($row[$startcol] === null) {
            return null;
        }

        return (string) $row[$startcol];
    }

    /**
     * Retrieves the primary key from the DB resultset row
     * For tables with a single-column primary key, that simple pkey value will be returned.  For tables with
     * a multi-column primary key, an array of the primary key columns will be returned.
     *
     * @param      array $row PropelPDO resultset row.
     * @param      int $startcol The 0-based offset for reading from the resultset row.
     * @return mixed The primary key of the row
     */
    public static function getPrimaryKeyFromRow($row, $startcol = 0)
    {

        return (string) $row[$startcol];
    }
    
    /**
     * The returned array will contain objects of the default type or
     * objects that inherit from the default.
     *
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function populateObjects(PDOStatement $stmt)
    {
        $results = array();
    
        // set the class once to avoid overhead in the loop
        $cls = LoggedActionsPeer::getOMClass();
        // populate the object(s)
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $key = LoggedActionsPeer::getPrimaryKeyHashFromRow($row, 0);
            if (null !== ($obj = LoggedActionsPeer::getInstanceFromPool($key))) {
                // We no longer rehydrate the object, since this can cause data loss.
                // See http://www.propelorm.org/ticket/509
                // $obj->hydrate($row, 0, true); // rehydrate
                $results[] = $obj;
            } else {
                $obj = new $cls();
                $obj->hydrate($row);
                $results[] = $obj;
                LoggedActionsPeer::addInstanceToPool($obj, $key);
            } // if key exists
        }
        $stmt->closeCursor();

        return $results;
    }
    /**
     * Populates an object of the default type or an object that inherit from the default.
     *
     * @param      array $row PropelPDO resultset row.
     * @param      int $startcol The 0-based offset for reading from the resultset row.
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     * @return array (LoggedActions object, last column rank)
     */
    public static function populateObject($row, $startcol = 0)
    {
        $key = LoggedActionsPeer::getPrimaryKeyHashFromRow($row, $startcol);
        if (null !== ($obj = LoggedActionsPeer::getInstanceFromPool($key))) {
            // We no longer rehydrate the object, since this can cause data loss.
            // See http://www.propelorm.org/ticket/509
            // $obj->hydrate($row, $startcol, true); // rehydrate
            $col = $startcol + LoggedActionsPeer::NUM_HYDRATE_COLUMNS;
        } else {
            $cls = LoggedActionsPeer::OM_CLASS;
            $obj = new $cls();
            $col = $obj->hydrate($row, $startcol);
            LoggedActionsPeer::addInstanceToPool($obj, $key);
        }

        return array($obj, $col);
    }

    /**
     * Returns the TableMap related to this peer.
     * This method is not needed for general use but a specific application could have a need.
     * @return TableMap
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function getTableMap()
    {
        return Propel::getDatabaseMap(LoggedActionsPeer::DATABASE_NAME)->getTable(LoggedActionsPeer::TABLE_NAME);
    }

    /**
     * Add a TableMap instance to the database for this peer class.
     */
    public static function buildTableMap()
    {
      $dbMap = Propel::getDatabaseMap(BaseLoggedActionsPeer::DATABASE_NAME);
      if (!$dbMap->hasTable(BaseLoggedActionsPeer::TABLE_NAME)) {
        $dbMap->addTableObject(new LoggedActionsTableMap());
      }
    }

    /**
     * The class that the Peer will make instances of.
     *
     *
     * @return string ClassName
     */
    public static function getOMClass()
    {
        return LoggedActionsPeer::OM_CLASS;
    }

    /**
     * Performs an INSERT on the database, given a LoggedActions or Criteria object.
     *
     * @param      mixed $values Criteria or LoggedActions object containing data that is used to create the INSERT statement.
     * @param      PropelPDO $con the PropelPDO connection to use
     * @return mixed           The new primary key.
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function doInsert($values, PropelPDO $con = null)
    {
        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_WRITE);
        }

        if ($values instanceof Criteria) {
            $criteria = clone $values; // rename for clarity
        } else {
            $criteria = $values->buildCriteria(); // build Criteria from LoggedActions object
        }

        if ($criteria->containsKey(LoggedActionsPeer::EVENT_ID) && $criteria->keyContainsValue(LoggedActionsPeer::EVENT_ID) ) {
            throw new PropelException('Cannot insert a value for auto-increment primary key ('.LoggedActionsPeer::EVENT_ID.')');
        }


        // Set the correct dbName
        $criteria->setDbName(LoggedActionsPeer::DATABASE_NAME);

        try {
            // use transaction because $criteria could contain info
            // for more than one table (I guess, conceivably)
            $con->beginTransaction();
            $pk = BasePeer::doInsert($criteria, $con);
            $con->commit();
        } catch (PropelException $e) {
            $con->rollBack();
            throw $e;
        }

        return $pk;
    }

    /**
     * Performs an UPDATE on the database, given a LoggedActions or Criteria object.
     *
     * @param      mixed $values Criteria or LoggedActions object containing data that is used to create the UPDATE statement.
     * @param      PropelPDO $con The connection to use (specify PropelPDO connection object to exert more control over transactions).
     * @return int             The number of affected rows (if supported by underlying database driver).
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function doUpdate($values, PropelPDO $con = null)
    {
        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_WRITE);
        }

        $selectCriteria = new Criteria(LoggedActionsPeer::DATABASE_NAME);

        if ($values instanceof Criteria) {
            $criteria = clone $values; // rename for clarity

            $comparison = $criteria->getComparison(LoggedActionsPeer::EVENT_ID);
            $value = $criteria->remove(LoggedActionsPeer::EVENT_ID);
            if ($value) {
                $selectCriteria->add(LoggedActionsPeer::EVENT_ID, $value, $comparison);
            } else {
                $selectCriteria->setPrimaryTableName(LoggedActionsPeer::TABLE_NAME);
            }

        } else { // $values is LoggedActions object
            $criteria = $values->buildCriteria(); // gets full criteria
            $selectCriteria = $values->buildPkeyCriteria(); // gets criteria w/ primary key(s)
        }

        // set the correct dbName
        $criteria->setDbName(LoggedActionsPeer::DATABASE_NAME);

        return BasePeer::doUpdate($selectCriteria, $criteria, $con);
    }

    /**
     * Deletes all rows from the audit.logged_actions table.
     *
     * @param      PropelPDO $con the connection to use
     * @return int             The number of affected rows (if supported by underlying database driver).
     * @throws PropelException
     */
    public static function doDeleteAll(PropelPDO $con = null)
    {
        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_WRITE);
        }
        $affectedRows = 0; // initialize var to track total num of affected rows
        try {
            // use transaction because $criteria could contain info
            // for more than one table or we could emulating ON DELETE CASCADE, etc.
            $con->beginTransaction();
            $affectedRows += BasePeer::doDeleteAll(LoggedActionsPeer::TABLE_NAME, $con, LoggedActionsPeer::DATABASE_NAME);
            // Because this db requires some delete cascade/set null emulation, we have to
            // clear the cached instance *after* the emulation has happened (since
            // instances get re-added by the select statement contained therein).
            LoggedActionsPeer::clearInstancePool();
            LoggedActionsPeer::clearRelatedInstancePool();
            $con->commit();

            return $affectedRows;
        } catch (PropelException $e) {
            $con->rollBack();
            throw $e;
        }
    }

    /**
     * Performs a DELETE on the database, given a LoggedActions or Criteria object OR a primary key value.
     *
     * @param      mixed $values Criteria or LoggedActions object or primary key or array of primary keys
     *              which is used to create the DELETE statement
     * @param      PropelPDO $con the connection to use
     * @return int The number of affected rows (if supported by underlying database driver).  This includes CASCADE-related rows
     *				if supported by native driver or if emulated using Propel.
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
     public static function doDelete($values, PropelPDO $con = null)
     {
        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_WRITE);
        }

        if ($values instanceof Criteria) {
            // invalidate the cache for all objects of this type, since we have no
            // way of knowing (without running a query) what objects should be invalidated
            // from the cache based on this Criteria.
            LoggedActionsPeer::clearInstancePool();
            // rename for clarity
            $criteria = clone $values;
        } elseif ($values instanceof LoggedActions) { // it's a model object
            // invalidate the cache for this single object
            LoggedActionsPeer::removeInstanceFromPool($values);
            // create criteria based on pk values
            $criteria = $values->buildPkeyCriteria();
        } else { // it's a primary key, or an array of pks
            $criteria = new Criteria(LoggedActionsPeer::DATABASE_NAME);
            $criteria->add(LoggedActionsPeer::EVENT_ID, (array) $values, Criteria::IN);
            // invalidate the cache for this object(s)
            foreach ((array) $values as $singleval) {
                LoggedActionsPeer::removeInstanceFromPool($singleval);
            }
        }

        // Set the correct dbName
        $criteria->setDbName(LoggedActionsPeer::DATABASE_NAME);

        $affectedRows = 0; // initialize var to track total num of affected rows

        try {
            // use transaction because $criteria could contain info
            // for more than one table or we could emulating ON DELETE CASCADE, etc.
            $con->beginTransaction();
            
            $affectedRows += BasePeer::doDelete($criteria, $con);
            LoggedActionsPeer::clearRelatedInstancePool();
            $con->commit();

            return $affectedRows;
        } catch (PropelException $e) {
            $con->rollBack();
            throw $e;
        }
    }

    /**
     * Validates all modified columns of given LoggedActions object.
     * If parameter $columns is either a single column name or an array of column names
     * than only those columns are validated.
     *
     * NOTICE: This does not apply to primary or foreign keys for now.
     *
     * @param      LoggedActions $obj The object to validate.
     * @param      mixed $cols Column name or array of column names.
     *
     * @return mixed TRUE if all columns are valid or the error message of the first invalid column.
     */
    public static function doValidate($obj, $cols = null)
    {
        $columns = array();

        if ($cols) {
            $dbMap = Propel::getDatabaseMap(LoggedActionsPeer::DATABASE_NAME);
            $tableMap = $dbMap->getTable(LoggedActionsPeer::TABLE_NAME);

            if (! is_array($cols)) {
                $cols = array($cols);
            }

            foreach ($cols as $colName) {
                if ($tableMap->hasColumn($colName)) {
                    $get = 'get' . $tableMap->getColumn($colName)->getPhpName();
                    $columns[$colName] = $obj->$get();
                }
            }
        } else {

        }

        return BasePeer::doValidate(LoggedActionsPeer::DATABASE_NAME, LoggedActionsPeer::TABLE_NAME, $columns);
    }

    /**
     * Retrieve a single object by pkey.
     *
     * @param      string $pk the primary key.
     * @param      PropelPDO $con the connection to use
     * @return LoggedActions
     */
    public static function retrieveByPK($pk, PropelPDO $con = null)
    {

        if (null !== ($obj = LoggedActionsPeer::getInstanceFromPool((string) $pk))) {
            return $obj;
        }

        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_READ);
        }

        $criteria = new Criteria(LoggedActionsPeer::DATABASE_NAME);
        $criteria->add(LoggedActionsPeer::EVENT_ID, $pk);

        $v = LoggedActionsPeer::doSelect($criteria, $con);

        return !empty($v) > 0 ? $v[0] : null;
    }

    /**
     * Retrieve multiple objects by pkey.
     *
     * @param      array $pks List of primary keys
     * @param      PropelPDO $con the connection to use
     * @return LoggedActions[]
     * @throws PropelException Any exceptions caught during processing will be
     *		 rethrown wrapped into a PropelException.
     */
    public static function retrieveByPKs($pks, PropelPDO $con = null)
    {
        if ($con === null) {
            $con = Propel::getConnection(LoggedActionsPeer::DATABASE_NAME, Propel::CONNECTION_READ);
        }

        $objs = null;
        if (empty($pks)) {
            $objs = array();
        } else {
            $criteria = new Criteria(LoggedActionsPeer::DATABASE_NAME);
            $criteria->add(LoggedActionsPeer::EVENT_ID, $pks, Criteria::IN);
            $objs = LoggedActionsPeer::doSelect($criteria, $con);
        }

        return $objs;
    }

} // BaseLoggedActionsPeer

// This is the static code needed to register the TableMap for this table with the main Propel class.
//
BaseLoggedActionsPeer::buildTableMap();

