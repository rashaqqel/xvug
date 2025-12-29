<?php declare(strict_types=1); namespace IR\App\Models\Mailbox; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');

# orm 
use IR\Orm\ActiveRecord as ActiveRecord;

# helpers 
use IR\App\Helpers\AuditLog as AuditLog;
use IR\App\Helpers\Api as Api;

# utilities
use IR\Utils\Types\Objects as Objects;

/**
 * @name GsuiteUserProcess
 * @description GsuiteUserProcess Model
 */
class GsuiteUserProcess extends ActiveRecord
{
    /**
     * @database
     * @readwrite
     */
    protected $_databaseKey = 'system';

    /**
     * @schema
     * @readwrite
     */
    protected $_schema = 'mailbox';

    /**
     * @table
     * @readwrite
     */
    protected $_table = 'gsuite_user_processes';

    # columns

    /**
     * @column
     * @readwrite
     * @primary
     * @indexed
     * @autoincrement
     * @type integer
     * @nullable false
     * @length 
     */
    protected $_id;
    
    /**
     * @column
     * @readwrite
     * @indexed
     * @type text
     * @nullable false
     * @length 20
     */
    protected $_status;

    /**
     * @column
     * @readwrite
     * @indexed
     * @type text
     * @nullable true
     * @length 20
     */
    protected $_process_id;
    
    /**
     * @column
     * @readwrite
     * @indexed
     * @type integer
     * @nullable false
     * @length
     */
    protected $_account_id;
    
    /**
     * @column
     * @readwrite
     * @type text
     * @nullable false
     * @length 100
     */
    protected $_account_name;
    
    /**
     * @column
     * @readwrite
     * @type integer
     * @nullable false
     * @length
     */
	 
    protected $_nb_users;
	
	/**
     * @column
     * @readwrite
     * @type text
     * @nullable false
     * @length 100
     */
    protected $_domain_name;
	
	/**
     * @column
     * @readwrite
     * @type text
     * @nullable false
     * @length 500
     */
    protected $_admin_users;
	
	/**
     * @column
     * @readwrite
     * @type text
     * @nullable false
     * @length 10
     */
    protected $_progress;

    /**
     * @column
     * @readwrite
     * @type integer
     * @nullable true
     * @length
     */
    protected $_users_created;
	
	/**
     * @column
     * @readwrite
     * @type timestamp
     * @nullable false
     * @length 
     */
    protected $_start_time;
    
    /**
     * @column
     * @readwrite
     * @type timestamp
     * @nullable true
     * @length 
     */
    protected $_finish_time;
	
	/**
     * @name insert 
     * @description creates a record base on the primary key
     * @access public
     * @return integer
     * @throws DatabaseException
     */
    public function insert() : int
    {
        $this->_id = parent::insert();
        
        # register audit log
        AuditLog::registerLog($this->_id,'GsuiteUser','Users Creation','Start'); 
        
        return $this->_id;
    }
}