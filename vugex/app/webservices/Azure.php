<?php declare(strict_types=1); namespace IR\App\Webservices; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          H1 <h1@live.fi>
 * @date            2021
 * @name            Azure.php	
 */

# core 
use IR\Core\Base as Base;
use IR\Core\Application as Application; 

# models
use IR\App\Models\Admin\AzureAccount as AzureAccount;
use IR\App\Models\Admin\AzureProcess as AzureProcess;
use IR\App\Models\Admin\AzureAccountProcess as AzureAccountProcess;
use IR\App\Models\Admin\Domain as Domain;

# helpers 
use IR\App\Helpers\Authentication as Authentication;
use IR\App\Helpers\Permissions as Permissions;
use IR\App\Helpers\Page as Page;
use IR\App\Helpers\Api as Api;

/**
 * @name Azure
 * @description Azure WebService
 */
class Azure extends Base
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
     * @name createInstances
     * @description create azure instances
     * @before init
     */
    public function createInstances($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $account = AzureAccount::first(AzureAccount::FETCH_ARRAY,['id = ?',intval($this->app->utils->arrays->get($parameters,'account-id',0))],['id','name']);
            
        if(!is_array($account) || count($account) == 0)
        {
            Page::printApiResults(500,'Account not found !');
        }
        
        $region = $this->app->utils->arrays->get($parameters,'region','');

        if($region == null || $region == '')
        {
            Page::printApiResults(500,'Please provide a region !');
        }
        
        $regionsMap = json_decode($this->app->utils->fileSystem->readFile(CONFIGS_PATH . DS . 'azure_regions.map.json'),true);
        
        if(!is_array($regionsMap) || count($regionsMap) == 0)
        {
            Page::printApiResults(500,'Could not find regions map !');
        }
        
        $nbInstances = intval($this->app->utils->arrays->get($parameters,'nb-of-instances',0));
        
        if($nbInstances == 0)
        {
            Page::printApiResults(500,'Please provide a number of instances to create !');
        }
        
        $nbIps = intval($this->app->utils->arrays->get($parameters,'nb-of-ips',0));
        
        if($nbIps == 0)
        {
            Page::printApiResults(500,'Please provide a number of ips to assign !');
        }

        $domains = $this->app->utils->arrays->get($parameters,'domains',[]);

        if(!is_array($domains) || count($domains) == 0)
        {
            $domains = 'rdns';
        }
        else
        {
            $domains = implode(',',$domains);
        }

        $type = $this->app->utils->arrays->get($parameters,'instance-type','');
        
        if($type == null || $type == '')
        {
            Page::printApiResults(500,'Please provide an instance type to install with !');
        }
        
        $enableCrons = $this->app->utils->arrays->get($parameters,'enable-crons','disabled');
        $usePrefixes = $this->app->utils->arrays->get($parameters,'use-prefixes','disabled');
        $prefixesLength = intval($this->app->utils->arrays->get($parameters,'prefixes-length',0));
        
        # create a process object
        $process = new AzureProcess();
        $process->setStatus('In Progress');
        $process->setAccountId($account['id']);
        $process->setAccountName($account['name']);
        $process->setRegion($region);
        $process->setRegionName($regionsMap[$region]['name']);
        $process->setNbInstances($nbInstances);
        $process->setNbPrivateIps($nbIps);
        $process->setDomains($domains);
        $process->setInstanceType($type);
        $process->setProgress('0%');
        $process->setInstancesCreated('0');
        $process->setInstancesInstalled('0');
        $process->setStartTime(date('Y-m-d H:i:s'));    
        $process->setFinishTime(null);    
        
        # call iresponse api
        Api::call('Azure','createInstances',['process-id' => $process->insert(),'enable-crons' => $enableCrons,'use-prefixes' => $usePrefixes,'prefixes-length' => $prefixesLength]
        ,true,LOGS_PATH . DS . 'cloud_apis' . DS . 'inst_azure_' . $account['id'] . '.log');
        Page::printApiResults(200,'Instances Creation process(es) started');
    }
    
    /**
     * @name stopInstancesProcesses
     * @description stop azure instances creation processes action
     * @before init
     */
    public function stopInstancesProcesses($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','create');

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
        $result = Api::call('Azure','stopProcesses',['processes-ids' => $processesIds]);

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
     * @name executeInstancesActions
     * @description execute azure instances actions
     * @before init
     */
    public function executeInstancesActions($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','main');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $instancesIds = $this->app->utils->arrays->get($parameters,'instances-ids',[]);

        if(!is_array($instancesIds) || count($instancesIds) == 0)
        {
            Page::printApiResults(500,'No instances found !');
        }
        
        $action = $this->app->utils->arrays->get($parameters,'action','');
        
        if($action == null || $action == '')
        {
            Page::printApiResults(500,'Please provide an action !');
        }
        
        $changeIps = $this->app->utils->arrays->get($parameters,'change-ips','no');
        
        # call iresponse api
        $result = Api::call('Azure','executeInstancesActions',['instances-ids' => $instancesIds,'action' => $action,'change-ips' => $changeIps]);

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
     * @name executeInstancesChangeIps
     * @description execute azure instances change ips
     * @before init
     */
    public function executeInstancesChangeIps($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','main');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $instancesIds = $this->app->utils->arrays->get($parameters,'instances-ids',[]);

        if(!is_array($instancesIds) || count($instancesIds) == 0)
        {
            Page::printApiResults(500,'No instances found !');
        }
        
        # call iresponse api
        $result = Api::call('Azure','executeChangeIps',['instances-ids' => $instancesIds]);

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
     * @name executeInstancesActions
     * @description execute azure instances actions
     * @before init
     */
    public function executeAccountActions($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions 
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureAccounts','processes'); 

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $accountsIds = $this->app->utils->arrays->get($parameters,'accounts-ids',[]);

        if(!is_array($accountsIds) || count($accountsIds) == 0)
        {
            Page::printApiResults(500,'No accounts found !');
        }
        
        $regions = $this->app->utils->arrays->get($parameters,'regions',[]);
        
        if(!is_array($regions) || count($regions) == 0)
        {
            Page::printApiResults(500,'Please provide a region !');
        }
        
        $processTimeValue = $this->app->utils->arrays->get($parameters,'process-time-value','');
        
        if($processTimeValue == null || $processTimeValue == '')
        {
            Page::printApiResults(500,'Please enter an process time value !');
        }
        
        $processTimeUnit = $this->app->utils->arrays->get($parameters,'process-time-unit','');
        
        if($processTimeUnit == null || $processTimeUnit == '')
        {
            Page::printApiResults(500,'Please enter an process time unit !');
        }
        
        $processType = $this->app->utils->arrays->get($parameters,'process-type','');
        
        if($processType == null || $processType == '')
        {
            Page::printApiResults(500,'Please provide a process type !');
        }
        
        $method = '';
        
        switch ($processType)
        {
            case 'start-auto-restarts':
            {
                $method = 'executeAutoRestarts';
                break;
            }
            case 'start-change-ips':
            {
                $method = 'executeAutoChangeIps';
                break;
            }
            case 'start-change-ips-rdns':
            {
                $method = 'executeAutoChangeIpsRdns';
                break;
            }
        }
        
        if($method == null || $method == '')
        {
            Page::printApiResults(500,"Method not found !");
        }
        
        foreach ($accountsIds as $id)
        {
            $account = AzureAccount::first(AzureAccount::FETCH_ARRAY,['status = ? AND id = ?',['Activated',$id]],['id','name']);

            if(count($account) == 0)
            {
                Page::printApiResults(500,"Account with id  : $id not found !");
            }

            $accountProcesses = AzureAccountProcess::first(AzureAccountProcess::FETCH_ARRAY,['status = ? AND account_id = ? AND regions = ?',['In Progress',$id,implode(',',$regions)]],['id']);
            
            if(count($accountProcesses) > 0)
            {
                Page::printApiResults(500,"Account {$account['name']} already has a running process with the same creteria !");
            }

            # create a process object
            $process = new AzureAccountProcess();
            $process->setStatus('In Progress');
            $process->setProcessType($processType);
            $process->setAccountId($account['id']);
            $process->setAccountName($account['name']);
            $process->setRegions(implode(',',$regions));
            $process->setProcessTimeValue($processTimeValue);
            $process->setProcessTimeUnit($processTimeUnit);
            $process->setStartTime(date('Y-m-d H:i:s'));    
            $process->setFinishTime(null);
            
            Api::call('Azure',$method,['process-id' => $process->insert()],true,LOGS_PATH . DS . 'cloud_apis' . DS . 'proc_azure_' . $id . '.log');
        }
        
        Page::printApiResults(200,"Process started successfully !");
    }
    
    /**
     * @name getProcessRegions
     * @description getProcessRegions action
     * @before init
     */
    public function getProcessRegions($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions 
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureAccounts','processes'); 

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $processId = intval($this->app->utils->arrays->get($parameters,'id'));

        if($processId > 0)
        {
            $regionsMap = json_decode($this->app->utils->fileSystem->readFile(CONFIGS_PATH . DS . 'azure_regions.map.json'),true);
        
            if(!is_array($regionsMap) || count($regionsMap) == 0)
            {
                Page::printApiResults(500,'Could not find regions map !');
            }
            
            $process = AzureAccountProcess::first(AzureAccountProcess::FETCH_ARRAY,['id = ?',$processId],['regions']);
            
            if(count($process) == 0)
            {
                Page::printApiResults(500,"Process with id  : $processId not found !");
            }
            
            $regions = [];
            $rows = explode(',',$process['regions']);
            
            if(count($rows) == 0)
            {
                Page::printApiResults(500,"Process with id  : $processId has no regions !");
            }
            
            foreach ($rows as $row)
            {
                if(key_exists($row,$regionsMap))
                {
                    $regions[] = $regionsMap[$row]['name'];
                }
                else
                {
                    $regions[] = ucfirst($row);
                }
            }
            
            $results = "<table class='table table-bordered table-striped table-condensed'>";
            $results .= "<tbody>";
            $results .= "<tr>";
            $results .= "<td>" . implode('<br/>',$regions)  . "</td>";
            $results .= "</tr>";
            $results .= "</tbody></table>";

            Page::printApiResults(200,'',['regions' => $results]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect process id !');
        }
    }
    
    /**
     * @name stopAccountsProcesses
     * @description stop accounts actions
     * @before init
     */
    public function stopAccountsProcesses($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles
        Authentication::checkUserRoles();

        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureAccounts','processes');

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
        $result = Api::call('Azure','stopAccountsProcesses',['processes-ids' => $processesIds]);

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
     * @name reactivateAccountsProcesses
     * @description reactivate accounts actions
     * @before init
     */
    public function reactivateAccountsProcesses($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureAccounts','processes');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $processesIds = $this->app->utils->arrays->get($parameters,'processes-ids',[]);

        if(!is_array($processesIds) || count($processesIds) == 0)
        {
            Page::printApiResults(500,'No processes found !');
        }
        
        foreach ($processesIds as $pid)
        {
            $process = AzureAccountProcess::first(AzureAccountProcess::FETCH_OBJECT,['id = ?',$pid]);
            
            if($process == null || $process->getProcessType() == null || $process->getProcessType() == '')
            {
                Page::printApiResults(500,"Account with id : {$pid} does not exist !");
            }
            
            $method = '';
        
            switch ($process->getProcessType())
            {
                case 'start-auto-restarts':
                {
                    $method = 'executeAutoRestarts';
                    break;
                }
                case 'start-change-ips':
                {
                    $method = 'executeAutoChangeIps';
                    break;
                }
                case 'start-change-ips-rdns':
                {
                    $method = 'executeAutoChangeIpsRdns';
                    break;
                }
            }

            if($method == null || $method == '')
            {
                Page::printApiResults(500,"Method not found !");
            }
            
            $process->setStatus('In Progress');
            $process->setStartTime(date('Y-m-d H:i:s'));    
            $process->setFinishTime(null);
            $process->update();
            
            Api::call('Azure',$method,['process-id' => $pid],true,LOGS_PATH . DS . 'cloud_apis' . DS . 'proc_azure_' . $pid . '.log');
        }
        
        Page::printApiResults(200,"Process started successfully !");
    }
    
    /**
     * @name calculateInstancesLogs
     * @description calculate instances logs
     * @before init
     */
    public function calculateInstancesLogs($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','main');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $instancesIds = $this->app->utils->arrays->get($parameters,'instances-ids',[]);

        if(!is_array($instancesIds) || count($instancesIds) == 0)
        {
            Page::printApiResults(500,'No instances found !');
        }

        # call iresponse api
        $result = Api::call('Azure','calculateInstancesLogs',['instances-ids' => $instancesIds]); 
        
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
     * @name changeInstancesDomains
     * @description execute azure instances domains change
     * @before init
     */
    public function changeInstancesDomains($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','domainsChange');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $instancesIds = $this->app->utils->arrays->get($parameters,'instances-ids',[]);

        if(!is_array($instancesIds) || count($instancesIds) == 0)
        {
            Page::printApiResults(500,'No instances found !');
        }
        
        $domains = array_filter(explode(PHP_EOL,strval($this->app->utils->arrays->get($parameters,'domains',''))));
        
        if($domains == null || !is_array($domains) || count($domains) == 0)
        {
            Page::printApiResults(500,'Please provide at least one domain !');
        }
        
        $filteredDomains = [];
        
        foreach ($domains as $domain)
        {
            $domain = $this->app->utils->strings->trim(preg_replace("/\r|\n/",'',$domain));
            
            if($this->app->utils->domains->isValidDomain($domain))
            {
                $filteredDomains[] = $domain;
            }
        }
        
        if(count($filteredDomains) == 0)
        {
            Page::printApiResults(500,'Please provide at least one valid domain !');
        }
        
        # call iresponse api
        $result = Api::call('Azure','changeInstancesDomains',['instances-ids' => $instancesIds,'domains' => $filteredDomains]);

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
     * @name createInstancesVmtas
     * @description execute azure instances custom vmtas create
     * @before init
     */
    public function createInstancesVmtas($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','multiVmtas');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $instancesIds = $this->app->utils->arrays->get($parameters,'instances-ids',[]);

        if(!is_array($instancesIds) || count($instancesIds) == 0)
        {
            Page::printApiResults(500,'No instances found !');
        }
        
        $multiplyRate = intval($this->app->utils->arrays->get($parameters,'multiply-rate',0));
        
        if($multiplyRate == 0)
        {
            Page::printApiResults(500,'Please provide a multiply rate bigger than 0 !');
        }
        
        # call iresponse api
        $result = Api::call('Azure','createInstancesVmtas',['instances-ids' => $instancesIds,'multiply-rate' => $multiplyRate]);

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
     * @name getRegionSizes
     * @description get azure sizes
     * @before init
     */
    public function getRegionSizes($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $region = $this->app->utils->arrays->get($parameters,'region','');

        if($region == null || $region == '')
        {
            Page::printApiResults(500,'Please provide a region !');
        }
        
        if(!$this->app->utils->fileSystem->fileExists(CONFIGS_PATH . DS . 'azure_regions_sizes.map.json'))
        {
            Page::printApiResults(500,'Could not find sizes for this region !');
        }
        
        $sizes = json_decode($this->app->utils->fileSystem->readFile(CONFIGS_PATH . DS . 'azure_regions_sizes.map.json'),true);
        
        if(!is_array($sizes) || count($sizes) == 0 || !key_exists($region,$sizes) || count($sizes[$region]) == 0)
        {
            Page::printApiResults(500,'Could not find sizes for this region !');
        }
        
        Page::printApiResults(200,'',['sizes' => $sizes[$region]]);
    }
    
    /**
     * @name getAccountDomains
     * @description get account domains action
     * @before init
     */
    public function getAccountDomains($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AzureInstances','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $parts = explode('|',$this->app->utils->arrays->get($parameters,'account'));

        if(count($parts) != 2)
        {
            Page::printApiResults(500,'Incorrect account !');
        }
        
        $accountId = intval($parts[1]);
        $accountType = $parts[0];
        
        if($accountId > 0 || $accountType == 'none')
        {
            $where = $accountType == 'none' ? ['status = ? and account_type = ? and availability = ?',['Activated',$accountType,'Available']] :
            ['status = ? and account_id = ? and account_type = ? and availability = ?',['Activated',$accountId,$accountType,'Available']];
            $domains = Domain::all(Domain::FETCH_ARRAY,$where,['id','value']);
            
            if(count($domains) == 0)
            {
                Page::printApiResults(500,'Domains not found !');
            }

            Page::printApiResults(200,'',['domains' => $domains]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect account id !');
        }
    }
}
