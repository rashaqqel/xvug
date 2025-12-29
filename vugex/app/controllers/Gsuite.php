<?php declare(strict_types=1); namespace IR\App\Controllers; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          H1 <h1@live.fi>
 * @date            2023
 * @name            Gsuite.php	
 */

# core 
use IR\Core\Application as Application;

# mvc 
use IR\Mvc\Controller as Controller;

# models
use IR\App\Models\Mailbox\GsuiteAccount as GsuiteAccount;
use IR\App\Models\Mailbox\GsuiteUser as GsuiteUser;
use IR\App\Models\Mailbox\GsuiteProcess as GsuiteProcess;
use IR\App\Models\Affiliate\AffiliateNetwork as AffiliateNetwork;
use IR\App\Models\Affiliate\Offer as Offer;
use IR\App\Models\Affiliate\FromName as FromName;
use IR\App\Models\Affiliate\Subject as Subject;
use IR\App\Models\Production\Header as Header;
use IR\App\Models\Admin\Isp as Isp;
use IR\App\Models\Lists\DataProvider as DataProvider;
use IR\App\Models\Affiliate\Vertical as Vertical;
use IR\App\Models\Production\Team as Team;
use IR\App\Models\Production\TeamAuthorisation as TeamAuthorisation;
use IR\App\Models\Admin\User as User;
use IR\App\Models\Lists\DataList as DataList;

# http 
use IR\Http\Request as Request;

# helpers 
use IR\App\Helpers\Authentication as Authentication;
use IR\App\Helpers\Page as Page;
use IR\App\Helpers\Api as Api;
use IR\App\Helpers\DataTable as DataTable;
use IR\App\Helpers\Permissions as Permissions;

# exceptions
use IR\Exceptions\Types\PageException as PageException;

/**
 * @name Gsuite
 * @description Gsuite Controller
 */
class Gsuite extends Controller
{
    /**
     * @app
     * @readwrite
     */
    protected $app;
    
    /**
     * @app
     * @readwrite
     */
    protected $authenticatedUser;

    /**
     * @name init
     * @description initializing process before the action method executed
     * @once
     * @protected
     */
    public function init() 
    {
        # set the current application to a local variable
        $this->app = Application::getCurrent();
        
        # connect to the database 
        $this->app->database('system')->connect();
        
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::redirect($this->app->http->request->getBaseURL() . RDS . 'auth' . RDS . 'login.' . DEFAULT_EXTENSION);
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # get the authenticated user
        $this->authenticatedUser = Authentication::getAuthenticatedUser();
    }
       
    /**
     * @name addAccount
     * @description the add action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function add() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'gsuite_accounts_add' => 'true'
        ]);
    }
	
	/**
     * @name main
     * @description the main action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function main() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }

        # preparing the columns array to create the list
        $columnsArray = [
            'id',
            'account_name',
            'status',
            'created_by',
            'created_date'
        ];
        
        # creating the html part of the list 
        $columns = Page::createTableHeader($columnsArray);
        $filters = Page::createTableFilters($columnsArray);
            
        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'gsuite_accounts_show' => 'true'
        ]);
        
        # set data to the page view
        $this->pageView->set([
            'columns' => $columns,
            'filters' => $filters
        ]);
    }
	
	/**
     * @name get
     * @description the get account Lists action
     * @before init
     * @after closeConnections
     */
    public function get() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'main');

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);

        if(count($data))
        {
            # preparing the columns array to create the list
            $columns = [
                'id' => 'id',
                'account_name' => 'account_name',
                'status' => 'status',
                'created_by' => 'created_by',
                'created_date' => 'created_date'
            ];
        
            # fetching the results to create the ajax list
            die(json_encode(DataTable::init($data,'mailbox.gsuite_account',$columns,new GsuiteAccount(),'gsuite','DESC',null)));
        }
    }
	
	/**
     * @name edit
     * @description the edit action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function edit() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        $arguments = func_get_args(); 
        $id = isset($arguments) && count($arguments) > 0 ? $arguments[0] : null;
        $valid = true;
        
        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'gsuite_accounts_show' => 'true'
        ]);
        
        if(!isset($id) || !is_numeric($id) || intval($id) == 0)
        {
            $valid = false;
        }
        
        $account = GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['id = ?',$id]);
        
        if(count($account) == 0)
        {
            $valid = false;
        }
        
        if($valid == true)
        {

			$columnsArray = [
                'id',
				'email',
				'status',
				'created_by',
				'created_date'
            ];

            $columns = '';
            $filters = '';

            foreach ($columnsArray as $column) 
            {
                if($column != 'id')
                {
                    $columns .= '<th>' . ucwords(str_replace('_',' ',strtolower($column))) . '</th>' . PHP_EOL;

                    if(strpos($column,'_date') > -1 || strpos($column,'_time') > -1)
                    {
                        $filters .= '<td> <div id="' . $column . '_range" class="input-group date-range-picker"> <input type="text" class="form-control form-filter" name="' . $column . '_range"> <span class="input-group-btn"> <button class="btn default date-range-toggle" type="button"> <i class="fa fa-calendar"></i> </button> </span> </div> </td>' . PHP_EOL;
                    }
                    else
                    {
                        if($column == 'status')
                        {
                            $filters .= '<td> <select name="status" class="form-control form-filter input-sm"> <option value="" selected>All</option> <option value="Activated">Activated</option> <option value="Inactivated">Inactivated</option> </select> </td>' . PHP_EOL;
                        }
                        else
                        {
                            $filters .= '<td><input type="text" class="form-control form-filter" name="' . $column . '"></td>' . PHP_EOL;
                        }
                    }
                }
            }
			
			$account['domain_lists'] = str_replace([","],"\n",$this->app->utils->strings->trim($account['domain_lists']));
			
            # set data to the page view
            $this->pageView->set([
                'account' => $account,
				'columns' => $columns,
                'filters' => $filters
            ]); 
        }
        else
        {
            # stores the message in the session 
            Page::registerMessage('error','Invalid gsuite account id !');
            
            # redirect to lists page
            Page::redirect();
        }
    }
	
	/**
     * @name save
     * @description the save action
     * @before init
     * @after closeConnections
     */
    public function save() 
    { 
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);

        $message = 'Internal server error !';
        $flag = 'error';

        if(count($data))
        {  
            $account = new GsuiteAccount();
            $username = $this->authenticatedUser->getEmail();
			$update = false;

            # update case
            if($this->app->utils->arrays->get($data,'id') > 0)
            {
                # check for permissions
                $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'edit');

                if($access == false)
                {
                    throw new PageException('Access Denied !',403);
                }
        
                $update = true;
				$message = 'Record updated succesfully !';
				$account->setId(intval($this->app->utils->arrays->get($data,'id')));
				$account->load();
				$account->setLastUpdatedBy($username);
				$account->setLastUpdatedDate(date('Y-m-d'));
            }
			else
			{
				# check for permissions
				$access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'add');

				if($access == false)
				{
					throw new PageException('Access Denied !',403);
				}
				
				$message = 'Record stored succesfully !';
				$account->setCreatedBy($username);
				$account->setCreatedDate(date('Y-m-d'));
				$account->setLastUpdatedBy($username);
				$account->setLastUpdatedDate(date('Y-m-d'));
			}
			
			$domainNames = array_filter(explode(PHP_EOL,$this->app->utils->arrays->get($data,'domain-names','')));
			$credentials = $this->app->utils->arrays->get($data,'credentials','');
			
			if(count($domainNames) > 0 && $credentials != '')
			{
				$oldCredential = STORAGE_PATH . DS . 'credentials' . DS . 'service_' . ucwords($this->app->utils->arrays->get($data,'account-name')) . '.json';
				
				if(file_exists($oldCredential))
				{
					$this->app->utils->fileSystem->deleteFile($oldCredential);
				}
				
				# save json file
                $this->app->utils->fileSystem->writeFile($oldCredential, $credentials);
				
				$account->setStatus($this->app->utils->arrays->get($data,'status','Activated'));
				$account->setAccountName(ucwords($this->app->utils->arrays->get($data,'account-name')));
				$account->setAdminUsers(ucwords($this->app->utils->arrays->get($data,'admin-users')));
				$account->setDomainLists(implode(',',$domainNames));
				$account->setCredentialsContent($credentials);
				
				$result = $update == false ? $account->insert() : $account->update(); 

				if($result > -1)
				{
					$flag = 'success';
				}
			}
			else
			{
				$message = 'Please enter domain name or credential value !';
				$flag = 'error';
			}
        }

        # stores the message in the session 
        Page::registerMessage($flag, $message);

        # redirect to lists page
        Page::redirect();
    }
		
	/**
     * @name users
     * @description the users action
     * @before init
     * @after closeConnections
     */
    public function users() 
    {
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'edit');

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'gsuite_accounts_show' => 'true'
        ]);
        
        $arguments = func_get_args();
        $page = isset($arguments) && count($arguments) ? $arguments[0] : '';
  
        if(isset($page) && $page != '')
        {
            switch ($page)
            {
                case 'add' :
                {
                    $id = isset($arguments) && count($arguments) > 1 ? intval($arguments[1]) : 0;
                    $this->pageView->setFile(VIEWS_PATH . DS . 'gsuite' . DS . 'users' . DS . 'add.' . DEFAULT_EXTENSION);
                    
                    # set data to the page view
                    $this->pageView->set([
                        'account' => GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['id = ?',$id],['id','account_name'])
                    ]);
                    
                    # check for message 
                    Page::checkForMessage($this);
                    break;
                }
                case 'edit' :
                {
                    $id = isset($arguments) && count($arguments) > 1 ? intval($arguments[1]) : 0;
                    $user = GsuiteUser::first(GsuiteUser::FETCH_ARRAY,['id = ?',$id]); 
                    if(count($user) == 0)
                    {
                        # stores the message in the session 
                        Page::registerMessage('error','Invalid user Id !');

                        # redirect to lists page
                        Page::redirect();
                    }
                    else
                    {
                        # set data to the page view
                        $this->pageView->set([
                            'user' => $user,
                            'account' => GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['id = ?',$user['account_id']])
                        ]);
                    }

                    $this->pageView->setFile(VIEWS_PATH . DS . 'gsuite' . DS . 'users' . DS . 'edit.' . DEFAULT_EXTENSION);
                    
                    # check for message 
                    Page::checkForMessage($this);
                    break;
                }
                case 'save' :
                {
                    # get post data
                    $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);

                    $message = 'Internal server error !';
                    $flag = 'error';
                    //var_dump($data);exit;
                    if(count($data))
                    {        
                        $update = false;
                        
                        $username = Authentication::getAuthenticatedUser()->getEmail();
                        $account = GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['id = ?',intval($this->app->utils->arrays->get($data,'account-id'))],['id','account_name']);
						
                        if(count($account))
                        {
                            # update case
                            if($this->app->utils->arrays->get($data,'id') > 0)
                            {
                                $update = true;
                                $message = 'Record updated succesfully !';
                                $user = new GsuiteUser();
                                $user->setId(intval($this->app->utils->arrays->get($data,'id')));
                                $user->load();
                                $user->setAccountId($this->app->utils->arrays->get($account,'id'));
                                $user->setAccountName($this->app->utils->arrays->get($account,'account_name'));
                                $user->setEmail($this->app->utils->arrays->get($data,'email'));
                                $user->setPassword($this->app->utils->arrays->get($data,'password'));
                                $user->setStatus($this->app->utils->arrays->get($data,'status','Activated'));
                                $user->setLastUpdatedBy($username);
                                $user->setLastUpdatedDate(date('Y-m-d'));
                                $userid = $user->update();
                                
                                if($userid > -1)
                                {
                                    $flag = 'success';
                                }
                            }
                            else
                            {
                                $users = explode(PHP_EOL,$this->app->utils->arrays->get($data,'users-list'));
                                $usersObjects = [];
								
                                if(count($users))
                                {
                                    foreach ($users as $line) 
                                    {
										$user = new GsuiteUser();
										$user->setAccountId($this->app->utils->arrays->get($account,'id'));
										$user->setAccountName($this->app->utils->arrays->get($account,'account_name'));
										$user->setStatus('Activated');
										$user->setEmail($line);
										$user->setPassword('my_password');
										$user->setCreatedBy($username);
										$user->setCreatedDate(date('Y-m-d'));
										$user->setLastUpdatedBy($username);
										$user->setLastUpdatedDate(date('Y-m-d'));
										$usersObjects[] = $user;
                                    }
									
                                    if(count($usersObjects))
                                    {
                                        $ids = GsuiteUser::insertRows($usersObjects,GsuiteUser::OBJECTS_ROWS);
                                        if(count($ids))
                                        {
                                            $flag = 'success';
                                            $message = 'Record(s) stored succesfully !';  
                                        }
                                    }
                                }
                            }
                        }
                    }

                    # stores the message in the session 
                    Page::registerMessage($flag, $message);

                    # redirect to lists page
                    Page::redirect();
                    break;
                }
                case 'get' : 
                {
                    # get post data
                    $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);

                    if(count($data))
                    {
                        $accountId = isset($arguments) && count($arguments) ? intval($arguments[1]) : 0;
                        
                        $columns = [
                            'id',
                            'email',
                            'status',
                            'created_by',
                            'created_date'
                        ];
                        
                        $query = $this->app->database('system')->query()->from('mailbox.gsuite_users',$columns)->where('account_id = ?',$accountId);
                        die(json_encode(DataTable::init($data,'mailbox.gsuite_users',$columns,new GsuiteUser(),'gsuite' . RDS . 'users','DESC',$query)));
                    }
                    
                    break;
                }
            }
        }
    }
	
	/**
     * @name addUsersApi
     * @description the addUsersApi action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function addUsersApi() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'edit');

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
		
		# set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'gsuite_accounts_show' => 'true'
        ]);
		
		$arguments = func_get_args(); 
        $accountId = isset($arguments) && count($arguments) > 0 ? intval($arguments[0]) : 0;
		$valid = true;
		
		if(!isset($accountId) || !is_numeric($accountId) || intval($accountId) == 0)
        {
            $valid = false;
        }
		
		//$account = GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['status = ? and id = ?',['Activated',$accountId]],['id','account_name']);
		$account = GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['id = ?',[$accountId]]);
		if(count($account) == 0)
        {
            $valid = false;
        }
		
		$domainList = array_filter(explode(',',$this->app->utils->strings->trim($account['domain_lists'])));
		
		if($valid == true)
        {
            # set data to the page view
            $this->pageView->set([
                'account' => $account,
                'domainList' => $domainList
            ]); 
        }
        else
        {
            # stores the message in the session 
            Page::registerMessage('error','Invalid account id !');
            
            # redirect to lists page
			Page::redirect($this->app->http->request->getBaseURL() . RDS . 'gsuite');
        }		
    }
	
	/**
     * @name sendProcess
     * @description the sendProcess action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function sendProcess() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        } 

        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'gsuite_drops_send' => 'true'
        ]);
		
		$arguments = func_get_args(); 
        $processType = isset($arguments) && count($arguments) > 0 ? $arguments[0] : null;
        $processId = isset($arguments) && count($arguments) > 1 ? $arguments[1] : null;

        # set data to the page view
        $this->pageView->set([			
            'accounts' => GsuiteAccount::all(GsuiteAccount::FETCH_ARRAY,['status = ?',['Activated']],['id','account_name'],'functions.naturalsort(account_name)','ASC'),
            'affiliateNetworks' => AffiliateNetwork::all(AffiliateNetwork::FETCH_ARRAY,['status = ?','Activated'],['id','name']),
            'headers' => Header::all(Header::FETCH_ARRAY,['created_by = ?',$this->authenticatedUser->getEmail()],['id','name','header'],'functions.naturalsort(name)','ASC'),
            'gsuiteHeader' => $this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'templates' . DS . 'production' . DS . 'gsuite_header.tpl'),
            'isps' => Isp::all(Isp::FETCH_ARRAY,['status = ?','Activated'],['id','name'],'name','ASC'),
            'dataProviders' => DataProvider::all(DataProvider::FETCH_ARRAY,['status = ?','Activated'],['id','name']),
            'verticals' => Vertical::all(Vertical::FETCH_ARRAY,['status = ?','Activated'],['id','name']),
            'processId' => $processId,
            'processType' => $processType
        ]); 
    }
	
	/**
     * @name gsuiteTests
     * @description the gsuiteTests action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function gsuiteTests() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }

        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'tests_monitor_gsuite' => 'true'
        ]);
        
        # get isps 
        $isps = Isp::all(Isp::FETCH_ARRAY,['status = ?','Activated'],['id','name'],'name','ASC');
        
        # preparing the columns array to create the list
        $columnsArray = [
            'id',
            'start_time',
            'mailer',
            'isp_name' => 'isp',
            'accounts',
            'offer',
            'status',
            'total',
            'progress',
            'delivered',
            'bounced',
            'opens',
            'clicks',
            'leads',
            'unsubs'
        ];
        
        $columnsSizes = [
            'start_time' => ' style="width:2%" ',
            'mailer' => ' style="width:7%" ',
            'accounts' => ' style="width:9%" ',
            'isp' => ' style="width: 5.5%" ',
            'offer' => ' style="width:10%" ',
            'status' => ' style="width:3%" ',
            'start' => ' style="width:0.5%" ',
            'total' => ' style="width:0.5%" ',
            'progress' => ' style="width:0.5%" ',
            'delivered' => ' style="width:0.5%" ',
            'bounced' => ' style="width:0.5%" ',
            'opens' => ' style="width:0.5%" ',
            'leads' => ' style="width:0.5%" ',
            'clicks' => ' style="width:0.5%" ',
            'unsubs' => ' style="width:0.5%" '
        ];
        
        # creating the html part of the list 
        $index = 1;
        $columns = '';
        $filters = '';
        $footer = '<th class="ft_' . $index . '"></th>';
     
        foreach ($columnsArray as $column) 
        {
            $footer .= '<th class="ft_' . $index . '"></th>'; $index++;
            
            if($column != 'id')
            {
                $size = key_exists($column,$columnsSizes) ? $columnsSizes[$column] : '';
                
                $columns .= '<th>' . ucwords(str_replace('_',' ',strtolower($column))) . '</th>' . PHP_EOL;
                
                if(strpos($column,'_date') > -1 || strpos($column,'_time') > -1)
                {
                    $filters .= '<td ' . $size . '> <div id="' . $column . '_range" class="input-group date-range-picker"> <input type="text" class="form-control form-filter" name="' . $column . '_range"> <span class="input-group-btn"> <button class="btn default date-range-toggle" type="button"> <i class="fa fa-calendar"></i> </button> </span> </div> </td>' . PHP_EOL;
                }
                else if($column == 'status')
                {
                    $filters .= '<td ' . $size . '> <select name="status" class="form-control form-filter input-sm"> <option value="" selected>All</option> <option value="In Progress">In Progress</option> <option value="Completed">Completed</option> <option value="Paused">Paused</option> <option value="Error">Error</option> <option value="Interrupted">Interrupted</option> </select> </td>' . PHP_EOL;
                }
                else if($column == 'isp')
                {
                    $filters .= '<td ' . $size . '> <select name="isp" class="form-control form-filter input-sm"><option value="" selected>All</option>';
                    
                    foreach ($isps as $isp) 
                    {
                        $filters .= "<option value='{$isp['name']}' selected>{$isp['name']}</option>";
                    }
                    
                    $filters .= '</select> </td>' . PHP_EOL;
                }
                else if($column == 'offer')
                {
                    $filters .= '<td ' . $size . '><input type="text" class="form-control form-filter" name="' . $column . '"></td>' . PHP_EOL;
                }
                else
                {
                    $filters .= '<td ' . $size . '><input type="text" class="form-control form-filter" name="' . $column . '"></td>' . PHP_EOL;
                }
            }
        }
        
        $footer .= '<th class="ft_' . $index . '"></th>';
            
        # set data to the page view
        $this->pageView->set([
            'columns' => $columns,
            'filters' => $filters,
            'footer' => $footer
        ]);
    }
	
	/**
     * @name getGsuiteTests
     * @description the getGsuiteTests action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function getGsuiteTests()
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'gsuiteTests');

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);

        if(count($data))
        {
            # preparing the columns array to create the list
            $columns = [
                't.id' => 'id',
                "to_char(start_time, 'YYYY-MM-DD HH24:MI')" => 'start_time',
                "u.first_name || ' ' || u.last_name" => 'mailer',
                'i.name' => 'isp',
                "'<button style=\"margin-top:-7px\" class=\"btn btn-sm blue-madison show-process-servers\" data-type=\"gt\" title=\"Show Process Servers\" data-id=\"' || t.id || '\"><i class=\"fa fa-globe\"></i></button>' || substring(replace((SELECT string_agg(account_name, ',') FROM mailbox.gsuite_account s WHERE s.id = ANY (string_to_array(t.accounts_ids,',')::int[])),',',' '),1,18)" => 'accounts',
                "'(' || off.production_id || ') ' || off.name" => 'offer',
                't.status' => 'status',
                'COALESCE(t.total_emails,0)' => 'total',
                'COALESCE(t.progress,0)' => 'progress',
                'COALESCE(t.delivered,0)' => 'delivered',
                'COALESCE(t.hard_bounced,0)' => 'bounced',
                "(SELECT COUNT(1) FROM tracking.opens op WHERE op.process_id = t.id)" => 'opens',
                "(SELECT COUNT(1) FROM tracking.clicks cl WHERE cl.process_id = t.id)" => 'clicks',
                "(SELECT COUNT(1) FROM tracking.leads ld WHERE ld.process_id = t.id)" => 'leads',
                "(SELECT COUNT(1) FROM tracking.unsubscribes un WHERE un.process_id = t.id)" => 'unsubs'
            ];
            
            # prepare query 
            $query = $this->app->database('system')->query()->from('mailbox.gsuite_processes t',$columns)
                    ->join('admin.users u','t.user_id = u.id')
                    ->join('admin.isps i','t.isp_id = i.id')
                    ->join('affiliate.offers off','t.offer_id = off.id')
                    ->where("t.process_type NOT LIKE 'drop'",[]);
			
            # fetching the results to create the ajax list
            if(Authentication::getAuthenticatedUser()->getMasterAccess() != 'Enabled')
            {
                $hasAdminRole = Permissions::hasAdminBasedRole(Authentication::getAuthenticatedUser());
				
                if($hasAdminRole == false)
                {
                    $userTeams = [$this->authenticatedUser->getId()];
                    $authorisations = TeamAuthorisation::all(TeamAuthorisation::FETCH_ARRAY,['team_member_id = ?',Authentication::getAuthenticatedUser()->getId()],['team_id']);

                    foreach ($authorisations as $authorisation) 
                    {
                        $userTeams[] = $authorisation['team_id'];
                    }
					
                    if(count($userTeams) != 0)
                    {
                        # check if the user is a team leader 
                        $userIds = [Authentication::getAuthenticatedUser()->getId()];
                        //$teams = Team::all(Team::FETCH_ARRAY,["status = ? and " . $userIds[0] . " = ANY (string_to_array(team_leaders_ids,',')::int[])",['Activated']],['id','name']);
                        $teams = Team::all(Team::FETCH_ARRAY,["status = ? and " . $userIds[0] . " = ANY (string_to_array(team_members_ids,',')::int[])",['Activated']],['id','name']);


                        if(count($teams))
                        {
                            foreach ($teams as $team) 
                            {
                                $members = TeamAuthorisation::all(TeamAuthorisation::FETCH_ARRAY,['team_member_id > 0 AND team_id = ?',$team['id']],['id','team_id','team_member_id']);
                                if(count($members))
                                {
                                    foreach ($members as $member) 
                                    {
                                        $userIds[] = intval($member['team_member_id']); 
                                    }
                                }
                            }
                        }

                        $query->where('t.user_id in ?',[$userIds]);
                    }
                }
            }
            
            die(json_encode(DataTable::init($data,'mailbox.gsuite_processes t',$columns,new GsuiteProcess(),'gsuite' . RDS . 'gsuite-tests','DESC',$query,false)));
        }
    }
	
	/**
     * @name gsuiteDrops
     * @description the gsuiteDrops action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function gsuiteDrops() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }

        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true',
            'drops_monitor_gsuite' => 'true'
        ]);
        
        # get isps 
        $isps = Isp::all(Isp::FETCH_ARRAY,['status = ?','Activated'],['id','name'],'name','ASC');
        
        # preparing the columns array to create the list
        $columnsArray = [			
			'id',
            'start_time',
            'mailer',
            'isp',
            'accounts',
            'affiliate',
            'offer',
            'lists',
            'status',
            'start',
            'total',
            'progress',
            'delivered',
            'bounced',
            'opens',
            'clicks',
            'leads',
            'unsubs',
            'bots'
        ];
        
        $columnsSizes = [
			'start_time' => ' style="width:3%" ',
            'mailer' => ' style="width:7%" ',
            'accounts' => ' style="width:10%" ',
            'isp' => ' style="width: 3%" ',
            'affiliate' => ' style="width:4%" ',
            'offer' => ' style="width:13%" ',
            'status' => ' style="width:3%" ',
            'start' => ' style="width:0.5%" ',
            'lists' => ' style="width:10%" ',
            'total' => ' style="width:0.5%" ',
            'progress' => ' style="width:0.5%" ',
            'delivered' => ' style="width:0.5%" ',
            'bounced' => ' style="width:0.5%" ',
            'opens' => ' style="width:0.5%" ',
            'clicks' => ' style="width:0.5%" ',
            'leads' => ' style="width:0.5%" ',
            'unsubs' => ' style="width:0.5%" ',
            'bots' => ' style="width:0.5%" '
        ];
        
        # creating the html part of the list 
        $index = 1;
        $columns = '';
        $filters = '';
        $footer = '<th class="ft_' . $index . '"></th>';
     
        foreach ($columnsArray as $column) 
        {
            $footer .= '<th class="ft_' . $index . '"></th>'; $index++;
            
            if($column != 'id')
            {
                $size = key_exists($column,$columnsSizes) ? $columnsSizes[$column] : '';
                
                $columns .= '<th>' . ucwords(str_replace('_',' ',strtolower($column))) . '</th>' . PHP_EOL;
                
                if(strpos($column,'_date') > -1 || strpos($column,'_time') > -1)
                {
                    $filters .= '<td ' . $size . '> <div id="' . $column . '_range" class="input-group date-range-picker"> <input type="text" class="form-control form-filter" name="' . $column . '_range"> <span class="input-group-btn"> <button class="btn default date-range-toggle" type="button"> <i class="fa fa-calendar"></i> </button> </span> </div> </td>' . PHP_EOL;
                }
                else if($column == 'status')
                {
                    $filters .= '<td ' . $size . '> <select name="status" class="form-control form-filter input-sm"> <option value="" selected>All</option> <option value="In Progress">In Progress</option> <option value="Scheduled">Scheduled</option> <option value="Completed">Completed</option> <option value="Paused">Paused</option> <option value="Error">Error</option> <option value="Interrupted">Interrupted</option> </select> </td>' . PHP_EOL;
                }
                else if($column == 'isp')
                {
                    $filters .= '<td ' . $size . '> <select name="isp" class="form-control form-filter input-sm"><option value="" selected>All</option>';
                    
                    foreach ($isps as $isp) 
                    {
                        $filters .= "<option value='{$isp['name']}' selected>{$isp['name']}</option>";
                    }
                    
                    $filters .= '</select> </td>' . PHP_EOL;
                }
                else if($column == 'offer')
                {
                    $filters .= '<td ' . $size . '><input type="text" class="form-control form-filter" name="' . $column . '"></td>' . PHP_EOL;
                }
                else
                {
                    $filters .= '<td ' . $size . '><input type="text" class="form-control form-filter" name="' . $column . '"></td>' . PHP_EOL;
                }
            }
        }
        
        $footer .= '<th class="ft_' . $index . '"></th>';
            
        # set data to the page view
        $this->pageView->set([
            'columns' => $columns,
            'filters' => $filters,
            'footer' => $footer
        ]);
    }
    
    /**
     * @name getGsuiteDrops
     * @description the getGsuiteDrops action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function getGsuiteDrops()
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,'gsuiteDrops');

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);

        if(count($data))
        {
            # preparing the columns array to create the list
            $columns = [
                'd.id' => 'id',
                "to_char(start_time, 'YYYY-MM-DD HH24:MI')" => 'start_time',
                "u.first_name || ' ' || u.last_name" => 'mailer',
                'i.name' => 'isp',
                "'<button style=\"margin-top:-7px\" class=\"btn btn-sm blue-madison show-process-servers\" data-type=\"gd\" title=\"Show Process Servers\" data-id=\"' || d.id || '\"><i class=\"fa fa-globe\"></i></button>' || replace((SELECT string_agg(account_name, ',') FROM mailbox.gsuite_account s WHERE s.id = ANY (string_to_array(d.accounts_ids,',')::int[])),',',' ')" => 'accounts',
                //"'<button style=\"margin-top:-7px\" class=\"btn btn-sm blue-madison show-process-servers\" data-type=\"st\" title=\"Show Process Servers\" data-id=\"' || t.id || '\"><i class=\"fa fa-globe\"></i></button>' || substring(replace((SELECT string_agg(account_name, ',') FROM mailbox.gsuite_account s WHERE s.id = ANY (string_to_array(t.accounts_ids,',')::int[])),',',' '),1,18)" => 'accounts',
				"aff.name" => 'affiliate',
                "'(' || off.production_id || ') ' || off.name" => 'offer',
                "'<button style=\"margin-top:-7px\" class=\"btn btn-sm green-dark show-process-lists\" data-type=\"gd\" title=\"Show Process Lists\" data-id=\"' || d.id || '\"><i class=\"fa fa-at\"></i></button>' || replace((SELECT string_agg(name, ',') FROM lists.data_lists dt WHERE dt.id = ANY (string_to_array(d.lists,',')::int[])),',',' ') " => 'lists',
                'd.status' => 'status',
                'COALESCE(d.data_start,0)' => 'start',
                'COALESCE(d.total_emails,0)' => 'total',
                'COALESCE(d.progress,0)' => 'progress',
                "COALESCE((SELECT SUM(ips.delivered) FROM mailbox.gsuite_processes_users ips WHERE ips.process_id = d.id),0)" => 'delivered',
                "COALESCE((SELECT SUM(ips.hard_bounced) FROM mailbox.gsuite_processes_users ips WHERE ips.process_id = d.id),0)" => 'bounced', 
                "(SELECT COUNT(1) FROM tracking.opens op WHERE op.process_id = d.id)" => 'opens',
                "(SELECT COUNT(1) FROM tracking.clicks cl WHERE cl.process_id = d.id)" => 'clicks',
                "(SELECT COUNT(1) FROM tracking.leads ld WHERE ld.process_id = d.id)" => 'leads',
                "(SELECT COUNT(1) FROM tracking.unsubscribes un WHERE un.process_id = d.id)" => 'unsubs',
                "(SELECT COUNT(1) FROM tracking.clicks cl1 WHERE cl1.process_id = d.id AND (is_bot = TRUE OR is_proxy = TRUE OR is_hosting = TRUE))" => 'bots'
            ];
            
            # prepare query 
            $query = $this->app->database('system')->query()->from('mailbox.gsuite_processes d',$columns)
                    ->join('admin.users u','d.user_id = u.id')
                    ->join('admin.isps i','d.isp_id = i.id')
                    ->join('affiliate.affiliate_networks aff','d.affiliate_network_id = aff.id')
                    ->join('affiliate.offers off','d.offer_id = off.id')
                    ->where('d.process_type = ?',['drop']);
            
            # fetching the results to create the ajax list
            if(Authentication::getAuthenticatedUser()->getMasterAccess() != 'Enabled')
            {
                $hasAdminRole = Permissions::hasAdminBasedRole(Authentication::getAuthenticatedUser());
				
                if($hasAdminRole == false)
                {
                    $userTeams = [$this->authenticatedUser->getId()];
                    $authorisations = TeamAuthorisation::all(TeamAuthorisation::FETCH_ARRAY,['team_member_id = ?',Authentication::getAuthenticatedUser()->getId()],['team_id']);

                    foreach ($authorisations as $authorisation) 
                    {
                        $userTeams[] = $authorisation['team_id'];
                    }
					
                    if(count($userTeams) != 0)
                    {
                        # check if the user is a team leader 
                        $userIds = [Authentication::getAuthenticatedUser()->getId()];
                        //$teams = Team::all(Team::FETCH_ARRAY,["status = ? and " . $userIds[0] . " = ANY (string_to_array(team_leaders_ids,',')::int[])",['Activated']],['id','name']);
                        $teams = Team::all(Team::FETCH_ARRAY,["status = ? and " . $userIds[0] . " = ANY (string_to_array(team_members_ids,',')::int[])",['Activated']],['id','name']);
						
                        if(count($teams))
                        {
                            foreach ($teams as $team) 
                            {
                                $members = TeamAuthorisation::all(TeamAuthorisation::FETCH_ARRAY,['team_member_id > 0 AND team_id = ?',$team['id']],['id','team_id','team_member_id']);							
                                if(count($members))
                                {
                                    foreach ($members as $member) 
                                    {
                                        $userIds[] = intval($member['team_member_id']);
                                    }
                                }
                            }
                        }
                        $query->where('d.user_id in ?',[$userIds]);
                    }
                }
            }
            
            die(json_encode(DataTable::init($data,'mailbox.gsuite_processes d',$columns,new GsuiteProcess(),'gsuite' . RDS . 'gsuite-drops','DESC',$query,false)));
        }
    }
	
	/**
     * @name processDetails
     * @description the mta process details action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function processDetails() 
    { 
        $arguments = func_get_args(); 
        $type = isset($arguments) && count($arguments) > 0 ? $arguments[0] : null;
        $id = isset($arguments) && count($arguments) > 1 ? $arguments[1] : null;
        
        # check for permissions
        $method = '';
        
        switch ($type)
        { 
            case 'gt' : $method = 'gsuiteTests'; break; 
            case 'gd' : $method = 'gsuiteDrops'; break; 
        }
        
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,$method);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }

        $valid = true;
        
        # set menu status
        $this->masterView->set([
            'gsuite_api_management' => 'true'
        ]);
        
        if(!isset($id) || !is_numeric($id) || intval($id) == 0)
        {
            $valid = false;
        }
        
        $where = ['id = ?',$id];
        
        if(Authentication::getAuthenticatedUser()->getMasterAccess() != 'Enabled')
        {
            $hasAdminRole = Permissions::hasAdminBasedRole(Authentication::getAuthenticatedUser());
            
            if($hasAdminRole == false)
            {
                # check if the user is a team leader 
                $userIds = [Authentication::getAuthenticatedUser()->getId()];
                $teams = Team::all(Team::FETCH_ARRAY,["status = ? and " . $userIds[0] . " = ANY (string_to_array(team_leaders_ids,',')::int[])",['Activated']],['id','name']);

                if(count($teams))
                {
                    foreach ($teams as $team) 
                    {
                        $members = TeamAuthorisation::all(TeamAuthorisation::FETCH_ARRAY,['team_member_id > 0 AND team_id = ?',$team['id']],['id','team_id','team_member_id']);

                        if(count($members))
                        {
                            foreach ($members as $member) 
                            {
                                $userIds[] = intval($member['team_member_id']);
                            }
                        }
                    }
                }

                $where = ['id = ? AND user_id in ?',[$id,$userIds]];
            }
        }
        
        //$process = $type == 'mt' || $type == 'md' ? MtaProcess::first(MtaProcess::FETCH_ARRAY,$where) : SmtpProcess::first(SmtpProcess::FETCH_ARRAY,$where);
        $process = GsuiteProcess::first(GsuiteProcess::FETCH_ARRAY,$where);
        
        if(count($process) == 0)
        {
            $valid = false;
        }
        
        if($valid == true)
        { 
            $json = json_decode(base64_decode($process['content']),true);
            
            if(count($json) == 0)
            {
                # stores the message in the session 
                Page::registerMessage('error','Invalid drop content !');

                # redirect to lists page
                Page::redirect();
            }

            $processDetails = [];
            $serversIds = [];
            $vmtasIds = [];
            
            # fill with basic data
            foreach ($process as $key => $row) 
            {
                if($key != 'content')
                {
                    $processDetails[$key] = $row;
                }
            }
            
            # type 
            //$processDetails['process_type'] = $type == 'mt' || $type == 'md' ? 'mta' : 'smtp';
            $processDetails['process_type'] = 'gsuite';
            $processDetails['type'] = $this->app->utils->arrays->get($json,'type');
            
            # get mailer info 
            $user = User::first(User::FETCH_ARRAY,['id = ?',$processDetails['user_id']],['id','first_name','last_name','production_id']);
            
            if(count($user))
            {
                $processDetails['user_production_id'] = $user['production_id'];
                $processDetails['user_full_name'] = $user['first_name'] . ' ' . $user['last_name'] ;
            }
            
            # servers and vmtas
            //foreach ($this->app->utils->arrays->get($json,'selected-vmtas') as $val) 
            foreach ($this->app->utils->arrays->get($json,'selected-users') as $val) 
            {
               $serversIds[] = intval($this->app->utils->arrays->get(explode('|',$val),0));
               $vmtasIds[] = intval($this->app->utils->arrays->get(explode('|',$val),1));
            }

            $processDetails['servers'] = GsuiteAccount::all(GsuiteAccount::FETCH_ARRAY,['id IN ?',[$serversIds]],['id','account_name']);
            
            $processDetails['gsuite_users'] = GsuiteUser::all(GsuiteUser::FETCH_ARRAY,['id IN ?',[$vmtasIds]],['id','email','account_name']);
  
            # test emails & placeholders
            $processDetails['test_emails'] = $this->app->utils->arrays->get($json,'rcpts');
            $processDetails['placeholders'] = is_array($this->app->utils->arrays->get($json,'placeholders')) && count($this->app->utils->arrays->get($json,'placeholders')) 
            ? implode(PHP_EOL . '_______________________________________________' . PHP_EOL . PHP_EOL,$this->app->utils->arrays->get($json,'placeholders')): '';
            
            # rotations & combinations
            $processDetails['user_rotation'] = $this->app->utils->arrays->get($json,'user-rotation',1);
            $processDetails['test_rotation'] = $this->app->utils->arrays->get($json,'rcpt-rotation',1);
            $processDetails['test_after'] = $this->app->utils->arrays->get($json,'test-after',1000);
            $processDetails['test_emails_combination'] = $this->app->utils->arrays->get($json,'rcpt-combination','off');
            $processDetails['placeholders_one_rotation'] = $this->app->utils->arrays->get($json,'placeholders-one-rotation','off');
            $processDetails['placeholders_one_combination'] = $this->app->utils->arrays->get($json,'placeholders-one-combination','off');
            $processDetails['placeholders_two_rotation'] = $this->app->utils->arrays->get($json,'placeholders-two-rotation','off');
            $processDetails['placeholders_two_combination'] = $this->app->utils->arrays->get($json,'placeholders-two-combination','off');
            $processDetails['placeholders_three_rotation'] = $this->app->utils->arrays->get($json,'placeholders-three-rotation','off');
            $processDetails['placeholders_three_combination'] = $this->app->utils->arrays->get($json,'placeholders-three-combination','off');
            $processDetails['split_emails_type'] = $this->app->utils->arrays->get($json,'emails-split-type');
            $processDetails['emails_process_type'] = $this->app->utils->arrays->get($json,'vmtas-emails-process');
            $processDetails['batch'] = $this->app->utils->arrays->get($json,'batch');
            $processDetails['x_delay'] = $this->app->utils->arrays->get($json,'x-delay');
            $processDetails['number_of_emails'] = $this->app->utils->arrays->get($json,'number-of-emails');
            $processDetails['emails_period_value'] = $this->app->utils->arrays->get($json,'emails-period-value');
            $processDetails['emails_period_type'] = $this->app->utils->arrays->get($json,'emails-period-type');
            $processDetails['return_path'] = $this->app->utils->arrays->get($json,'return-path');
            $processDetails['static_domain'] = $this->app->utils->arrays->get($json,'static-domain');
            $processDetails['charset'] = $this->app->utils->arrays->get($json,'creative-charset');
            $processDetails['content_type'] = $this->app->utils->arrays->get($json,'creative-content-type');
            $processDetails['content_transfer_encoding'] = $this->app->utils->arrays->get($json,'creative-content-transfert-encoding');
            $processDetails['link_type'] = $this->app->utils->arrays->get($json,'link-type');
            $processDetails['auto_reply_mailboxes'] = $this->app->utils->arrays->get($json,'auto-reply-mailboxes');
            
            # affiliate
            $processDetails['affiliate_network_name'] = $process['affiliate_network_id'] > 0 ? 
            $this->app->utils->arrays->get(AffiliateNetwork::first(AffiliateNetwork::FETCH_ARRAY,['id = ?',intval($process['affiliate_network_id'])],['name']),'name') : '';          
            $processDetails['offer_name'] = $process['offer_id'] > 0 ? 
            $this->app->utils->arrays->get(Offer::first(Offer::FETCH_ARRAY,['id = ?',intval($process['offer_id'])],['name']),'name') : '';           
            $processDetails['from_name'] = intval($this->app->utils->arrays->get($json,'from-name-id')) > 0 ? 
            $this->app->utils->arrays->get(FromName::first(FromName::FETCH_ARRAY,['id = ?',intval($this->app->utils->arrays->get($json,'from-name-id'))],['value']),'value') : '';   
            $processDetails['from_name_encoding'] = $this->app->utils->arrays->get($json,'from-name-encoding');
            $processDetails['subject'] = intval($this->app->utils->arrays->get($json,'subject-id')) > 0 ? 
            $this->app->utils->arrays->get(Subject::first(Subject::FETCH_ARRAY,['id = ?',intval($this->app->utils->arrays->get($json,'subject-id'))],['value']),'value') : '';
            $processDetails['subject_encoding'] = $this->app->utils->arrays->get($json,'subject-encoding');
            
            # data and isps
            $processDetails['isp_name'] = $process['isp_id'] > 0 ? 
            $this->app->utils->arrays->get(Isp::first(Isp::FETCH_ARRAY,['id = ?',intval($process['isp_id'])],['name']),'name') : '';
            $processDetails['countries'] = key_exists('countries',$json) && is_array($json['countries']) ? implode(',',$json['countries']): 'US';
            $processDetails['data_start'] = $this->app->utils->arrays->get($json,'data-start');
            $processDetails['data_count'] = $this->app->utils->arrays->get($json,'data-count');
            $processDetails['data_duplicate'] = $this->app->utils->arrays->get($json,'data-duplicate',1);
            
            if(strlen($process['lists']) > 0)
            {
                $processDetails['lists'] = DataList::all(DataList::FETCH_ARRAY,['id IN ?',[explode(',',$process['lists'])]],['id','name','data_provider_name']);
            }
            else
            {
                $processDetails['lists'] = [];
            }
            
            # data flags
            $processDetails['is_fresh'] = array_key_exists('fresh-filter',$json) ? 'on' : 'off';
            $processDetails['is_clean'] = array_key_exists('clean-filter',$json) ? 'on' : 'off';
            $processDetails['is_openers'] = array_key_exists('openers-filter',$json) ? 'on' : 'off';
            $processDetails['is_clickers'] = array_key_exists('clickers-filter',$json) ? 'on' : 'off';
            $processDetails['is_leaders'] = array_key_exists('leaders-filter',$json) ? 'on' : 'off';
            $processDetails['is_optouts'] = array_key_exists('optouts-filter',$json) ? 'on' : 'off';
            $processDetails['is_unsubs'] = array_key_exists('unsubs-filter',$json) ? 'on' : 'off';
            $processDetails['is_seeds'] = array_key_exists('seeds-filter',$json) ? 'on' : 'off';
            
            # header and body
            $headers = $this->app->utils->arrays->get($json,'headers',[]);
            $processDetails['headers'] = is_array($headers) && count($headers) ? implode(PHP_EOL . '_SEPARATOR_' . PHP_EOL,$headers): '';
            $processDetails['body'] = $this->app->utils->arrays->get($json,'body');

            # set data to the page view
            $this->pageView->set([
                'process' => $processDetails
            ]); 
        }
        else
        {
            # stores the message in the session 
            Page::registerMessage('error','Invalid process id !');
            
            # redirect to lists page
            Page::redirect();
        }
    }
	
	/**
     * @name closeConnections
     * @description close all connections
     * @once
     * @protected
     */
    public function closeConnections() 
    {
        # connect to the database 
        $this->app->database('system')->disconnect();
        $this->app->database('clients')->disconnect();
    }
    
    /**
     * @name checkForMessage
     * @description checks for session messages
     * @once
     * @protected
     */
    public function checkForMessage() 
    {
        # check for message 
        Page::checkForMessage($this);
    }
}


