<?php declare(strict_types=1); namespace IR\App\Models\Mailbox; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          H1 <h1@live.fi>
 * @date            2019
 * @name            GsuiteUser.php	
 */

# orm 
use IR\Orm\ActiveRecord as ActiveRecord;

# helpers 
use IR\App\Helpers\AuditLog as AuditLog;
use IR\App\Helpers\Api as Api;

# utilities
use IR\Utils\Types\Objects as Objects;

/**
 * @name GsuiteUser
 * @description GsuiteUser Model
 */
class GsuiteUser extends ActiveRecord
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
    protected $_table = 'gsuite_users';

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
     * @length 200 
     */
    protected $_account_name;
	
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
     * @type text
     * @nullable false
     * @length 200
     */
    protected $_email;
	
	/**
     * @column
     * @readwrite
     * @type text
     * @nullable false
     * @length 200
     */
    protected $_password;

    /**
     * @column
     * @readwrite
     * @type text
     * @nullable false
     * @length 200
     */
    protected $_created_by;

    /**
     * @column
     * @readwrite
     * @type text
     * @nullable true
     * @length 200
     */
    protected $_last_updated_by;

    /**
     * @column
     * @readwrite
     * @type date
     * @nullable false
     * @length 
     */
    protected $_created_date;

    /**
     * @column
     * @readwrite
     * @type date
     * @nullable true
     * @length 
     */
    protected $_last_updated_date;
	
	/**
     * @name delete
     * @description creates a query object, only if the primary key property value is not empty, and executes the query’s delete() method.
     * @access public
     * @return integer
     */
    public function delete() : int
    {
        # register audit log
        AuditLog::registerLog($this->_id,"GSUITEUser {$this->_id}",Objects::getInstance()->getName($this),'Delete');

        # stop process if still in progress
        Api::callGsuite('Gsuite','deleteUserAction',['users-ids' => [$this->_id]]); 
        
        return parent::delete();
    }
}