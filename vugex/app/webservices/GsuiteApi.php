<?php declare(strict_types=1); namespace IR\App\Webservices; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            DigitalOcean.php	
 */

# core 
use IR\Core\Base as Base;
use IR\Core\Application as Application;

# helpers 
use IR\App\Helpers\Authentication as Authentication;
use IR\App\Helpers\Permissions as Permissions;
use IR\App\Helpers\AuditLog as AuditLog;
use IR\App\Helpers\Page as Page;
use IR\App\Helpers\Api as Api;

# models
use IR\App\Models\Admin\ManagementServer as ManagementServer;
use IR\App\Models\Admin\Isp as Isp;
use IR\App\Models\Affiliate\AffiliateNetwork as AffiliateNetwork;
use IR\App\Models\Affiliate\Offer as Offer;
use IR\App\Models\Affiliate\FromName as FromName;
use IR\App\Models\Affiliate\Subject as Subject;
use IR\App\Models\Affiliate\Creative as Creative;
use IR\App\Models\Affiliate\Link as Link;
use IR\App\Models\Lists\DataList as DataList;
use IR\App\Models\Mailbox\GsuiteAccount as GsuiteAccount;
use IR\App\Models\Mailbox\GsuiteUser as GsuiteUser;
use IR\App\Models\Mailbox\GsuiteProcess as GsuiteProcess;
use IR\App\Models\Mailbox\GsuiteUserProcess as GsuiteUserProcess;

# orm 
use IR\Orm\Query as Query;

# http 
use IR\Http\Request as Request;

/**
 * @name GsuiteApi
 * @description GsuiteApi WebService
 */
class GsuiteApi extends Base
{
    /**
     * @app
     * @readwrite
     */
    protected $app;
    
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
    }
	
	/**
     * @name createUsers
     * @description create Users
     * @before init
     */
    public function createUsers($parameters = []) 
    {		
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
		
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'GsuiteUsers','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $account = GsuiteAccount::first(GsuiteAccount::FETCH_ARRAY,['id = ?',intval($this->app->utils->arrays->get($parameters,'account-id',0))],['id','account_name']);
            
        if(!is_array($account) || count($account) == 0)
        {
            Page::printApiResults(500,'Account not found !');
        }

        $nbUsers = intval($this->app->utils->arrays->get($parameters,'nb-of-users',0));
        
        if($nbUsers == 0)
        {
            Page::printApiResults(500,'Please provide a number of users to create !');
        }
        
        $domains = $this->app->utils->arrays->get($parameters,'domains','');
		$domains = $this->app->utils->strings->trim($domains);
        if($domains == '')
        {
            Page::printApiResults(500,'Please provide at least one domain !');
        }
		
		$accountName = $this->app->utils->arrays->get($parameters,'account-name');
		
		$adminUsers = $this->app->utils->arrays->get($parameters,'admin-users','');
		if($adminUsers == '')
        {
            Page::printApiResults(500,'Please provide admin of users !');
        }
        
        # create a process object
        $process = new GsuiteUserProcess();
        $process->setStatus('In Progress');
        $process->setAccountId($account['id']);
        $process->setAccountName($account['account_name']);
        $process->setNbUsers($nbUsers);
        $process->setDomainName($domains);
        $process->setAdminUsers($adminUsers);
        $process->setProgress('0%');
        $process->setUsersCreated('0');
        $process->setStartTime(date('Y-m-d H:i:s'));    
        $process->setFinishTime(null);
		
		//$process->insert();

        # call gsuite api
        //Api::callGsuite('Gsuite','createUsers',['account-name' => $accountName, 'nb-users' => $nbUsers, 'domains' => $domains],true,LOGS_PATH . DS . 'users_created_' . $accountName . '.log');
        Api::callGsuite('Gsuite','createUsers',['process-id' => $process->insert()],true,LOGS_PATH . DS . 'gsuite_users/users_created_' . $accountName . '.log');
        Page::printApiResults(200,'Users Creation process(es) started');
    }
	
	/**
     * @name accountsFilterSearch
     * @description accountsFilterSearch
     * @before init
     */
    public function accountsFilterSearch($parameters = []) 
    {
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite','proxies');
        
        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $accountIds = is_array($this->app->utils->arrays->get($parameters,'accounts-ids')) ? array_filter($this->app->utils->arrays->get($parameters,'accounts-ids')) : [];
        $type = $this->app->utils->arrays->get($parameters,'type');
        $values = $this->app->utils->arrays->get($parameters,'values',[]);
        $values = is_array($values) ? array_filter($values) : [];
        
        if($type != '' && count($values) > 0)
        {
            $where = [];
            $accounts = [];
            $users = [];
            $accountsCondition = count($accountIds) ? " AND account_id IN (" . implode(',',$accountIds) . ")" : "";
            
            switch ($type)
            {
                case 'users-by-email':
                {
                    $where = ['status = ? AND email IN ?' . $accountsCondition,['Activated',$values]];
                    break;
                }
                case 'users-by-email-rev':
                {
                    $where = ['status = ? AND email NOT IN ?' . $accountsCondition,['Activated',$values]];
                    break;
                }
            }
            
            if(count($where))
            {
                $results = GsuiteUser::all(GsuiteUser::FETCH_ARRAY,$where);

                if(!empty($results))
                {
                    foreach ($results as $line) 
                    {
                        if(!in_array($line['account_id'],$accounts))
                        {
                            $accounts[] = intval($line['account_id']);
                        }

                        if(!in_array($line['email'],$users))
                        {
                            $users[] = $line['email'];
                        }
                    }
                }
            }

            Page::printApiResults(200,'',['accounts' => $accounts , 'users' => $users]); 
        }
        else
        {
            Page::printApiResults(500,'Incorrect parameters !');
        }
    }
	
	/**
     * @name getAccounts
     * @description getAccounts action
     * @before init
     */
    public function getAccounts($parameters = []) 
    {
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite','sendProcess');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $accounts = GsuiteAccount::all(GsuiteAccount::FETCH_ARRAY,['status = ?',['Activated']],['id','account_name'],'functions.naturalsort(account_name)','ASC');
            
        if(count($accounts) > 0)
        {
            Page::printApiResults(200,'',['accounts' => $accounts]);
        }
        else
        {
            Page::printApiResults(500,'Accounts not found !');
        }
    }
	
	/**
     * @name getUsers
     * @description getUsers action
     * @before init
     */
    public function getUsers($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $accountIds = $this->app->utils->arrays->get($parameters,'account-ids');
            
        if(count($accountIds) > 0)
        {
            $gsuiteUsers = GsuiteUser::all(GsuiteUser::FETCH_ARRAY,['account_id IN ? AND status = ?',[$accountIds,'Activated']]);
     
            if(count($gsuiteUsers) == 0)
            {
                Page::printApiResults(500,'No gsuite users found !');
            }
            
            Page::printApiResults(200,'',['gsuite-users' => $gsuiteUsers]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect account id !');
        }
    }
	
	/**
     * @name proceedSend
     * @description proceed send/test action
     * @before init
     */
    public function proceedSend($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite','sendProcess');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $parameters = $this->app->http->request->retrieve(Request::ALL,Request::POST);
		//var_dump($parameters);exit;
         
        if(count($parameters))
        {
            # drop 
            $json = json_encode($parameters);
            $type = strtolower(str_replace(' ','-',$this->app->utils->arrays->get($parameters,'type','test-all')));
            
            //$smtpMtaSwitch = $this->app->utils->arrays->get($parameters,'smtp-mta-type','mta');
            $scheduleTime = $this->app->utils->arrays->get($parameters,'schedule-time','');

            # account section
            $accountsIds = [];
            $componentsIds = $this->app->utils->arrays->get($parameters,'selected-users',[]);
            $staticDomain = $this->app->utils->arrays->get($parameters,'static-domain','[domain]');

            # auto responders
            //$autoRespondersIds = $this->app->utils->arrays->get($parameters,'auto-responders-ids',[]);
            //$autoRespondersIds = is_array($autoRespondersIds) && count($autoRespondersIds) > 0 ? implode(',',$autoRespondersIds) : '';
            
            # negative 
            //$negativeFile = $this->app->utils->arrays->get($parameters,'negative-file','');
            
            # cpa section
            $affiliateNetworkId = intval($this->app->utils->arrays->get($parameters,'affiliate-network-id',0));
            $offerId = intval($this->app->utils->arrays->get($parameters,'offer-id',0));

            # test emails section
            $rcpts = array_filter(explode(PHP_EOL,$this->app->utils->arrays->get($parameters,'rcpts','')));

            # emails lists section
            $ispId = intval($this->app->utils->arrays->get($parameters,'isp-id'),0);
            $dataProviderIds = $this->app->utils->arrays->get($parameters,'data-providers-ids',[]);
            $listsIds = $this->app->utils->arrays->get($parameters,'lists',[]);
            $dataStart = intval($this->app->utils->arrays->get($parameters,'data-start',0));
            $dataCount = intval($this->app->utils->arrays->get($parameters,'data-count',0)); 
            //$dataDuplicate = intval($this->app->utils->arrays->get($parameters,'data-duplicate',1)); 
            //$dataDuplicate = $dataDuplicate == 0 ? 1 : $dataDuplicate;
            //$dataActualCount = $type == 'drop' ? $dataCount * $dataDuplicate : count($rcpts); 
            $dataActualCount = $type == 'drop' ? $dataCount : count($rcpts); 
            $receipientsCount = 0;

            # begin validations 
            /*if($smtpMtaSwitch == 'smtp' && ($staticDomain == '' || $staticDomain == '[domain]'))
            {
                Page::printApiResults(500,'Static domain should not be empty nor [domain] !');
            }*/
			if($staticDomain == '' || $staticDomain == '[domain]')
            {
                Page::printApiResults(500,'Static domain should not be empty nor [domain] !');
            }
            
            if(!is_array($componentsIds) || count($componentsIds) == 0)
            {
                //Page::printApiResults(500,$smtpMtaSwitch == 'mta' ? 'No vmtas found !' : 'No smtp users found !');
				Page::printApiResults(500,'No users found !');
            }
            
            $tmp = [];
            
            foreach ($componentsIds as $value)
            {
                $tmp[] = intval($this->app->utils->arrays->get(explode('|',$value),1));
            }
            
            $componentsIds = array_filter(array_unique($tmp));
            
            /*$components = $smtpMtaSwitch == 'mta' ? ServerVmta::all(ServerVmta::FETCH_ARRAY,['id IN ?',[$componentsIds]],['id','mta_server_id' => 'server_id']) 
                    : SmtpUser::all(SmtpUser::FETCH_ARRAY,['id IN ?',[$componentsIds]],['id','smtp_server_id' => 'server_id']);*/
			$components = GsuiteUser::all(GsuiteUser::FETCH_ARRAY,['id IN ?',[$componentsIds]],['id','account_id']);

            if(count($components) == 0)
            { 
                //Page::printApiResults(500,$smtpMtaSwitch == 'mta' ? 'No vmtas found !' : 'No smtp users found !');
                Page::printApiResults(500,'No users found !');
            }

            if(count($components) != count($componentsIds))
            {
                //Page::printApiResults(500,$smtpMtaSwitch == 'mta' ? 'Some vmtas are no longer available for you !' : 'Some smtp servers are no longer available for you !');
                Page::printApiResults(500,'Some users are no longer available for you !');
            }
            
            # collect accounts ids 
            foreach ($components as $component)
            {
                $accountsIds[] = intval($component['account_id']);
            }
            
            $accountsIds = array_unique($accountsIds);

            if(count($accountsIds) == 0)
            {
                Page::printApiResults(500,'No accounts selected !');
            }
            
            /*$servers = $smtpMtaSwitch == 'mta' ? MtaServer::all(MtaServer::FETCH_ARRAY,['id IN ?',[$accountsIds]],['id']) 
                                                    : SmtpServer::all(SmtpServer::FETCH_ARRAY,['id IN ?',[$accountsIds]],['id']);*/
													
			$accounts = GsuiteAccount::all(GsuiteAccount::FETCH_ARRAY,['id IN ?',[$accountsIds]],['id']);
									
            if(count($accounts) == 0)
            {
                Page::printApiResults(500,'No accounts selected !');
            }

            if(count($accounts) != count($accountsIds))
            {
                Page::printApiResults(500,'Some accounts are no longer available for you !');
            }

            # recipients validation
            if(count($rcpts))
            {
                $invalidEmails = false;

                foreach ($rcpts as $email) 
                {
                    $email = preg_replace( "/\r|\n/","", trim($email));

                    if(!empty($email) && !filter_var($email,FILTER_VALIDATE_EMAIL))
                    {
                        $invalidEmails = true;
                    }

                    if(filter_var($email, \FILTER_VALIDATE_EMAIL))
                    {
                        $receipientsCount++;
                    }
                }

                if($invalidEmails == true)
                {
                    Page::printApiResults(500,'Please check your recipients , it looks like there is some invalid emails !');
                }
            }

            if ($receipientsCount == 0)
            {
                Page::printApiResults(500,'Please insert at least one recipient!');
            }

            if($ispId == 0 || count(Isp::first(Isp::FETCH_ARRAY,['id = ?',$ispId],['id'])) == 0)
            {
                Page::printApiResults(500,'No isp selected !');
            }

            # check for empty placeholders 
            $placeholders = $this->app->utils->arrays->get($parameters,'placeholders');
            $size = count($placeholders);
            
            if($size > 0)
            {
                for ($index = 0; $index < $size; $index++)
                {
                    if($this->app->utils->strings->contains($json,'[placeholder' . ($index + 1)  . ']') 
                    && $this->app->utils->strings->trim(strval($placeholders[$index]) == ''))
                    {
                        Page::printApiResults(500,"Please check your placeholders "  . ($index + 1) . " it's empty !");
                    }
                }
            }

            # negative check 
            /*if($negativeFile != '' && !$this->app->utils->strings->contains($json,'[negative]'))
            {
                Page::printApiResults(500,"You have uploaded a negative file but you forgot its tag !");
            }*/
            
            # drop validations
            if('drop' == $type)
            {    
                if($this->app->utils->strings->contains($json,'[enc_b64_b]') || $this->app->utils->strings->contains($json,'[enc_hex_b]')
                || $this->app->utils->strings->contains($json,'[enc_qp_b]'))
                {
                    foreach (['[enc_b64_','[enc_qp_','[enc_hex_'] as $val)
                    {
                        $match = [];
                        preg_match_all('~\\' . $val . 'b\\]([^{]*)\\' . $val . 'e\\]~i',$json,$match);
                        
                        if(count($match) && count($match[1]))
                        {
                            foreach ($match[1] as $value)
                            {
                                if($this->app->utils->strings->contains($value,'[email]') || $this->app->utils->strings->contains($value,'[email_id]') ||
                                $this->app->utils->strings->contains($value,'[last_name]') || $this->app->utils->strings->contains($value,'[first_name]'))
                                {
                                    Page::printApiResults(500,'Encryption tags should not contains email sensitive tags like [email] , [first_name] ...etc. !');
                                }
                            }
                        }
                    }
                }

                if($dataCount == 0)
                {
                    Page::printApiResults(500,'Data count should be greater than 0 !');
                }

                if($affiliateNetworkId == 0 || count(AffiliateNetwork::first(AffiliateNetwork::FETCH_ARRAY,['id = ?',$affiliateNetworkId],['id'])) == 0)
                {
                    Page::printApiResults(500,'No affiliate network selected !');
                }

                $offer = Offer::first(Offer::FETCH_ARRAY,['id = ?',$offerId],['id','countries']);
                
                if($offerId == 0 || count($offer) == 0)
                {
                    Page::printApiResults(500,'No offer selected !');
                }

                if(!is_array($dataProviderIds) || count($dataProviderIds) == 0)
                {
                    Page::printApiResults(500,'No data provider selected !');
                }

                if(!is_array($listsIds) || count($listsIds) == 0)
                {
                    Page::printApiResults(500,'No data lists selected !');
                }
                
                $lists = DataList::all(DataList::FETCH_ARRAY,['id IN ?',[$listsIds]],['id']);
                
                if(count($lists) == 0)
                {
                    Page::printApiResults(500,'No data lists selected !');
                }

                if(count($lists) != count($listsIds))
                {
                    Page::printApiResults(500,'Some data lists are no longer available for you !');
                }
            }
                 
            # check for schedule 
            $status = $scheduleTime != null && $scheduleTime != '' ? 'Scheduled' : 'In Progress';
            $scheduleTimeSecs = $scheduleTime != null && $scheduleTime != '' ? strtotime($scheduleTime) : 0;
            $startTime =  $scheduleTimeSecs > 0 ? date('Y-m-d H:i:s',$scheduleTimeSecs) : date('Y-m-d H:i:s');
			
            # save the process into the database 
            //$process = $smtpMtaSwitch == 'mta' ? new MtaProcess() : new SmtpProcess();
            $process = new GsuiteProcess();
            $process->setContent(base64_encode($json));
            $process->setAccountsIds($this->app->utils->arrays->implode($accountsIds));
            $process->setStatus($status);
			$process->setProcessType($type);
            $process->setStartTime($startTime);
            $process->setUserId(Authentication::getAuthenticatedUser()->getId());
            $process->setTotalEmails($dataActualCount);
            $process->setProgress(0);
            $process->setAffiliateNetworkId($affiliateNetworkId);
            $process->setOfferId($offerId);
            $process->setIspId($ispId);
            
            # negative case
            /*if($negativeFile != '')
            {
                $process->setNegativeFilePath(STORAGE_PATH . DS . 'negatives' . DS . $negativeFile);
            }*/
            
            //$process->setAutoRespondersIds($autoRespondersIds);

            if($type == 'drop')
            {
                $process->setDataStart($dataStart);
                $process->setDataCount($dataCount);
                $process->setLists($this->app->utils->arrays->implode($listsIds));
            }

            $processId = 0;
            
            try 
            {
                $processId = $process->insert();
            } 
            catch (Exception $e) 
            {
                $e = new SystemException($e->getMessage(),500,$e);
                $e->logError();
                
                Page::printApiResults(500,'Could not save process information !');
            }

            if($processId == 0)
            {
                Page::printApiResults(500,'Could not save process information !');
            }

            //$controller = $smtpMtaSwitch == 'mta' ? 'MtaProcesses' : 'SmtpProcesses';
            $controller = 'GsuiteProcesses';
            $action = $type == 'drop' ? 'proceedDrop' : 'proceedTest';
            
            # register audit log
            AuditLog::registerLog($processId,$controller,'Gsuite Process',ucfirst($action));
                
            # call gsuite api
			Api::callGsuiteSend($controller,$action,['process-id' => $processId],true,'',0,$scheduleTime);
            
            Page::printApiResults(200,'Your process has been started !');
        }
        else
        {
            Page::printApiResults(500,'Parameters not found !');
        }
    }
	
	/**
	 * @name getProcess
	 * @description getProcess action
	 * @before init
	 */
	public function getProcess($parameters = []) 
	{
		# check for authentication
		if(!Authentication::isUserAuthenticated())
		{
			Page::printApiResults(401,'Only logged-in access allowed !');
		}
		
		# check users roles 
		Authentication::checkUserRoles();
		
		# check for permissions
		$processType = $this->app->utils->arrays->get($parameters,'process-type');
		
		# check for permissions
		$method = '';
		
		switch ($processType)
		{
			case 'gt' : $method = 'mtaTests'; break;
			case 'gd' : $method = 'mtaDrops'; break; 
		}

		$access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite',$method);

		if($access == false)
		{
			Page::printApiResults(403,'Access Denied !');
		}

		$processId = intval($this->app->utils->arrays->get($parameters,'process-id'));
		//var_dump($processId);exit;
		//$process = $processType == 'gt' || $processType == 'gd' ? GsuiteProcess::first(GsuiteProcess::FETCH_ARRAY,['id = ?',$processId],['user_id','content']);
		$process = GsuiteProcess::first(GsuiteProcess::FETCH_ARRAY,['id = ?',$processId],['user_id','content']);
		
		if(count($process) == 0)
		{
			Page::printApiResults(500,'No process found !');
		}

		/*if(Authentication::getAuthenticatedUser()->getMasterAccess() != 'Enabled')
		{
			if(intval($process['user_id']) != intval(Authentication::getAuthenticatedUser()->getId()))
			{ 
				Page::printApiResults(500,'No process found !');
			}
		}*/ 
			
		# inject process type 
		$process = json_decode(base64_decode($process['content']),true);
		$process['process-type'] = $processType;
		$process['body'] = html_entity_decode($process['body']);
		
		if(intval($process['offer-id']) > 0)
		{
			$creative = Creative::first(Creative::FETCH_ARRAY,['offer_id = ?',$process['offer-id']],['id']);

			if(count($creative) != 0)
			{
				$links = Link::all(Link::FETCH_ARRAY,['creative_id = ?',intval($creative['id'])]);
			
				foreach ($links as $link) 
				{
					$tag = strtolower($link['type']) == 'preview' ? '[url]' : '[unsub]';   

					switch ($process['static-domain'])
					{
						case '[placeholder3]':
						{
							$domainTag = '[placeholder3]';
							break;
						}
						case '[domain]':
						{
							$domainTag = '[domain]';
							break;
						}
						default:
						{
							$domainTag = '[static_domain]';
							break;
						}
					}

					$process['body'] = str_replace($link['value'],'http://' . $domainTag . '/' . $tag,$process['body']); 
				}
			}
		}
		
		# add original src to images 
		$tags = [];
		$checks = [];
		preg_match_all('/<img[^>]+>/i',$process['body'],$tags); 

		if(count($tags) && count($tags[0]))
		{
			foreach ($tags[0] as $img)
			{
				if(!$this->app->utils->strings->contains($img,'originalsrc'))
				{
					$scrs = [];
					preg_match_all('/(src)=("[^"]*")/i',$img,$scrs);

					if(count($scrs) && count($scrs[0]) && !in_array($scrs[0][0],$checks))
					{
						$repl = $scrs[0][0] . ' ' . str_replace('src=','originalsrc=',$scrs[0][0]);
						$process['body'] = str_replace($scrs[0][0],$repl,$process['body']);
						$checks[] = $scrs[0][0];
					}
				}
			}
		}
		
		# return process array
		Page::printApiResults(200,'',['process' => $process]);
	}
	
	/**
     * @name executeProcessAction
     * @description executeProcessAction action
     * @before init
     */
    public function executeProcessAction($parameters = []) 
    {
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $type = $this->app->utils->arrays->get($parameters,'type');
        
        $method = '';
        
        switch ($type)
        { 
            case 'gt' : $method = 'gsuiteTests'; break; 
            case 'gd' : $method = 'gsuiteDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $processesIds = $this->app->utils->arrays->get($parameters,'processes-ids',[]);
        
        if(!is_array($processesIds) || count($processesIds) == 0)
        {
            Page::printApiResults(500,'No processes found !');
        }
        
        # call iresponse api
        $result = Api::callGsuite('Gsuite','executeProcessAction',$parameters);

        if(count($result) == 0)
        {
            Page::printApiResults(500,'No response found !');
        }

        if($result['httpStatus'] == 500)
        {
            Page::printApiResults(500,$result['message']);
        }
            
        Page::printApiResults(200,$result['message']);
    }
	
	/**
     * @name getProcessAccounts
     * @description getProcessAccounts action
     * @before init
     */
    public function getProcessAccounts($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $type = $this->app->utils->arrays->get($parameters,'type');
        
        $method = '';
        
        switch ($type) 
        { 
            case 'gt' : $method = 'gsuiteTests'; break; 
            case 'gd' : $method = 'gsuiteDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $processId = intval($this->app->utils->arrays->get($parameters,'id'));

        if($processId > 0)
        {
            if($type == 'gt')
            {
                $table = 'gsuite_processes';
                $serversTable = 'gsuite_account';
                $columns = ['t.id' => 'id',"replace((SELECT string_agg(account_name, ',') FROM mailbox.{$serversTable} s WHERE s.id = ANY (string_to_array(t.accounts_ids,',')::int[])),',',' ')" => 'accounts_names'];     
                $query = $this->app->database('system')->query()->from("mailbox.{$table} t",$columns);
                $test = $query->where("t.id = ? AND t.process_type NOT LIKE 'drop'",[$processId])->order('t.id',Query::DESC)->first();        
                
                if(count($test) == 0)
                {
                    Page::printApiResults(500,'No process found !');
                }
                
                $results = "<table class='table table-bordered table-striped table-condensed'>";
                $results .= "<thead><tr>";
                $results .= "<td>Id</td><td>Accounts</td>";
                $results .= "</tr></thead>";
                $results .= "<tbody>";
                $results .= "<tr>";
                $results .= "<td>{$test['id']}</td>";
                $results .= "<td>" . str_replace(' ','<br/>',$test['accounts_names']) . "</td>";
                $results .= "</tr>";
                $results .= "</tbody></table>";
            }
            else
            {
                $columns = ['i.sent_total','i.delivered','i.hard_bounced','i.soft_bounced'];
                
                $processComponents = $this->app->database('system')->query()->from('mailbox.gsuite_processes_users i',$columns)
                       ->join('mailbox.gsuite_users u','u.id = i.gsuite_user_id',['u.email' => 'component','u.account_name' => 'account'])
                       ->where('i.process_id = ?',$processId)
                       ->all();
     
                if(count($processComponents) == 0)
                {
                    Page::printApiResults(500,'No stats found for this drop !');
                }
                
                $stats = [];
                $componentLabel = 'Gsuite User';
                
                foreach ($processComponents as $processComponent)
                {
                    if($processComponent['account'] != '')
                    {
                        if(!key_exists($processComponent['account'],$stats))
                        {
                            $stats[$processComponent['account']] = [
                                'ips' => [],
                                'total' => 0,
                                'delivered' => 0,
                                'soft_bounced' => 0,
                                'hard_bounced' => 0
                            ];
                        }

                        $stats[$processComponent['account']]['ips'][] = [
                            'ip' => $processComponent['component'],
                            'total' => intval($processComponent['sent_total']),
                            'delivered' => intval($processComponent['delivered']),
                            'soft_bounced' => intval($processComponent['soft_bounced']),
                            'hard_bounced' => intval($processComponent['hard_bounced'])
                        ];

                        $stats[$processComponent['account']]['total'] = $stats[$processComponent['account']]['total'] + intval($processComponent['sent_total']);
                        $stats[$processComponent['account']]['delivered'] = $stats[$processComponent['account']]['delivered'] + intval($processComponent['delivered']);
                        $stats[$processComponent['account']]['soft_bounced'] = $stats[$processComponent['account']]['soft_bounced'] + intval($processComponent['soft_bounced']);
                        $stats[$processComponent['account']]['hard_bounced'] = $stats[$processComponent['account']]['hard_bounced'] + intval($processComponent['hard_bounced']);
                    }
                }
                
                if(count($stats) == 0)
                {
                    Page::printApiResults(500,'No stats found for this process !');
                }
                
                $results = '<div class="panel-group accordion scrollable" id="process-stats">';
                $index = 0;
                
                foreach ($stats as $server => $stat)
                { 
                    $results .= '<div class="panel panel-default">';
                    $results .= '<div class="panel-heading">';
                    $results .= '<h4 class="panel-title">';
                    $results .= '<a class="accordion-toggle" data-toggle="collapse" data-parent="#drop-stats" href="#stats-' . $server . '"> Account : ' . $server . ' </a>';
                    $results .= '</h4>';
                    $results .= '</div>';
                    $collapse = $index == 0 ? 'in' : 'collapse';
                    $results .= '<div id="stats-' . $server . '" class="panel-collapse ' . $collapse . '">';
                    $results .= '<div class="panel-body">';
                    $results .= "<table class='table table-bordered table-striped table-condensed'>";
                    $results .= "<thead><tr>";
                    $results .= "<td><b>{$componentLabel}</b></td><td><b>Total</b></td><td><b>Delivered</b></td><td><b>Soft Bounced</b></td><td><b>Hard Bounced</b></td>";
                    $results .= "</tr></thead>";
                    $results .= "<tbody>";
                    
                    foreach ($stat['ips'] as $ip)
                    {
                        $results .= "<tr>";
                        $results .= "<td>{$ip['ip']}</td>";
                        $results .= "<td>{$ip['total']}</td>";
                        $results .= "<td>{$ip['delivered']}</td>";
                        $results .= "<td>{$ip['soft_bounced']}</td>";
                        $results .= "<td>{$ip['hard_bounced']}</td>";
                        $results .= "</tr>";
                    }
                    
                    $results .= "<tr>";
                    $results .= "<td><b>Total</b></td>";
                    $results .= "<td><b>{$stat['total']}</b></td>";
                    $results .= "<td><b>{$stat['delivered']}</b></td>";
                    $results .= "<td><b>{$stat['soft_bounced']}</b></td>";
                    $results .= "<td><b>{$stat['hard_bounced']}</b></td>";
                    $results .= "</tr>";
                    
                    $results .= "</tbody></table>";
                    $results .= '</div>';
                    $results .= '</div>';
                    $results .= '</div>';
                    $index++;
                }
                
                $results .= '</div>';
            }

            Page::printApiResults(200,'',['servers' => $results]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect process id !');
        }
    }
	
	/**
     * @name getProcessLists
     * @description getProcessLists action
     * @before init
     */
    public function getProcessLists($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $type = $this->app->utils->arrays->get($parameters,'type');
        
        $method = '';
        
        switch ($type)
        {  
            case 'gd' : $method = 'gsuiteDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Gsuite',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $id = intval($this->app->utils->arrays->get($parameters,'id'));
           
        if($id > 0)
        {
            $process = GsuiteProcess::first(GsuiteProcess::FETCH_ARRAY,['id = ?',$id],['id','lists','content'],'id','DESC');
            
            if(count($process) == 0)
            {
                Page::printApiResults(500,'No process found !');
            }
            
            $datalists = [];
            $res = DataList::all(DataList::FETCH_ARRAY,['status = ?','Activated'],['id','name']);
            
            foreach ($res as $row) 
            {
                $datalists[$row['id']] = $row['name'];
            }
            
            $table = "<table class='table table-bordered table-striped table-condensed'>";
            $table .= "<thead><tr>";
            $table .= "<td>Data Lists</td>";
            $table .= "</tr></thead>";
            $table .= "<tbody>";
            
            if(count($process))
            {
                $json = json_decode(base64_decode($process['content']),true);

                $filters = '(';
                $filters .= array_key_exists('fresh-filter',$json) && $this->app->utils->arrays->get($json,'fresh-filter') == 'on' ? ' Fresh ,' : '';
                $filters .= array_key_exists('clean-filter',$json) && $this->app->utils->arrays->get($json,'clean-filter') == 'on' ? ' Clean ,' : '';
                $filters .= array_key_exists('openers-filter',$json) && $this->app->utils->arrays->get($json,'openers-filter') == 'on' ? ' Openers ,' : '';
                $filters .= array_key_exists('clickers-filter',$json) && $this->app->utils->arrays->get($json,'clickers-filter') == 'on' ? ' Clickers ,' : '';
                $filters .= array_key_exists('leaders-filter',$json) && $this->app->utils->arrays->get($json,'leaders-filter') == 'on' ? ' Leaders ,' : '';
                $filters .= array_key_exists('unsubs-filter',$json) && $this->app->utils->arrays->get($json,'unsubs-filter') == 'on' ? ' Unsubscribers ,' : '';
                $filters .= array_key_exists('optouts-filter',$json) && $this->app->utils->arrays->get($json,'optouts-filter') == 'on' ? ' Optouts ,' : '';
                $filters .= array_key_exists('repliers-filter',$json) && $this->app->utils->arrays->get($json,'repliers-filter') == 'on' ? ' Repliers ,' : '';
                $filters = $filters == '(' ? '( All )' : rtrim($filters,' ,') . ' )';
                $table .= "<tr><td>";

                foreach (explode(',',$process['lists']) as $listId) 
                {
                    if(key_exists($listId,$datalists))
                    {
                        $table .= "{$datalists[$listId]} {$filters} <br/>";
                    }
                }

                $table = rtrim($table,'<br/>');
                $table .= "</td>";
                $table .= "</tr>";
            }
            
            $table .= "</tbody></table>";
            Page::printApiResults(200,'',['lists' => $table]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect process id !');
        }
    }
}