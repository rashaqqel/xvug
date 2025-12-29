<?php declare(strict_types=1); namespace IR\App\Webservices; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            Production.php	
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
use IR\App\Models\Admin\MtaServer as MtaServer;
use IR\App\Models\Admin\ManagementServer as ManagementServer;
use IR\App\Models\Admin\SmtpServer as SmtpServer;
use IR\App\Models\Admin\ServerVmta as ServerVmta;
use IR\App\Models\Admin\SmtpUser as SmtpUser;
use IR\App\Models\Admin\Isp as Isp;
use IR\App\Models\Affiliate\AffiliateNetwork as AffiliateNetwork;
use IR\App\Models\Affiliate\Offer as Offer;
use IR\App\Models\Affiliate\FromName as FromName;
use IR\App\Models\Affiliate\Subject as Subject;
use IR\App\Models\Affiliate\Creative as Creative;
use IR\App\Models\Affiliate\Link as Link;
use IR\App\Models\Lists\DataList as DataList;
use IR\App\Models\Production\MtaProcess as MtaProcess;
use IR\App\Models\Production\SmtpProcess as SmtpProcess;
use IR\App\Models\Production\AutoResponder as AutoResponder;

# orm 
use IR\Orm\Query as Query;

# http 
use IR\Http\Request as Request;

/**
 * @name Production
 * @description Production WebService
 */
class Production extends Base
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
     * @name getServers
     * @description get servers action
     * @before init
     */
    public function getServers($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $type = $this->app->utils->arrays->get($parameters,'type');
        $servers = $type == 'mta' ? MtaServer::all(MtaServer::FETCH_ARRAY,['status = ? AND is_installed = ?',['Activated','t']],['id','name','main_ip','provider_name'],'functions.naturalsort(name)','ASC') 
                   : SmtpServer::all(SmtpServer::FETCH_ARRAY,['status = ?',['Activated']],['id','name'],'functions.naturalsort(name)','ASC');
            
        if(count($servers) > 0)
        {
            Page::printApiResults(200,'',['servers' => $servers]);
        }
        else
        {
            Page::printApiResults(500,'Servers not found !');
        }
    }
    
    /**
     * @name getVmtas
     * @description get vmtas action
     * @before init
     */
    public function getVmtas($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $serverIds = $this->app->utils->arrays->get($parameters,'server-ids');
        $vmtasType = $this->app->utils->arrays->get($parameters,'vmtas-type');
        $ispId = intval($this->app->utils->arrays->get($parameters,'isp-id'));
        
        if(count($serverIds) > 0)
        {
            $vmtas = [];
            
            switch ($vmtasType)
            {
                case 'default-vmtas':
                {
                    $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? AND mta_server_id in ? AND type = ?',['Activated',$serverIds,'Default']],
                    ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    break;
                }
                case 'dkim-vmtas':
                {
                    $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? AND mta_server_id in ? AND type = ?',['Activated',$serverIds,'DKIM']],
                    ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    break;
                }
                case 'smtp-vmtas':
                {
                    $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? AND mta_server_id in ? AND type = ?',['Activated',$serverIds,'SMTP']],
                    ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    break;
                }
                case 'route-vmtas':
                {
                    $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? AND mta_server_id in ? AND type = ?',['Activated',$serverIds,'ROUTE']],
                    ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    break;
                }
                case 'azure-vmtas':
                {
                    $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? AND mta_server_id in ? AND type = ?',['Activated',$serverIds,'AzureCustom']],
                    ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    break;
                }
                case 'merged-vmtas':
                case 'custom-vmtas':
                {
                    if($ispId > 0)
                    {
                        $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? AND mta_server_id in ? AND type = ? AND isp_id = ?',['Activated',$serverIds,'Custom',$ispId]],
                        ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    }
                    
                    break;
                }
                case 'all-vmtas':
                {
                    $vmtas = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ? and mta_server_id in ?',['Activated',$serverIds]],
                    ['id','mta_server_id','mta_server_name','type','ip','domain','custom_domain']);
                    break;
                }
            }
            
            if(count($vmtas) == 0)
            {
                Page::printApiResults(500,'No vmtas found !');
            }
            
            Page::printApiResults(200,'',['vmtas' => $vmtas]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect server id !');
        }
    }
    
    /**
     * @name getSmtpUsers
     * @description get smtp users action
     * @before init
     */
    public function getSmtpUsers($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $serverIds = $this->app->utils->arrays->get($parameters,'server-ids');
            
        if(count($serverIds) > 0)
        {
            $smtpUsers = SmtpUser::all(SmtpUser::FETCH_ARRAY,['smtp_server_id IN ? AND status = ?',[$serverIds,'Activated']]);
     
            if(count($smtpUsers) == 0)
            {
                Page::printApiResults(500,'No smtp users found !');
            }
            
            Page::printApiResults(200,'',['smtp-users' => $smtpUsers]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect server id !');
        }
    }
    
    /**
     * @name getOffers
     * @description get offers action
     * @before init
     */
    public function getOffers($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $affiliateNetworkId = $this->app->utils->arrays->get($parameters,'affiliate-network-id');
            
        if($affiliateNetworkId > 0)
        {
            $todayName = strtolower(trim(date('D')));
            $offers = Offer::all(Offer::FETCH_ARRAY,["status = ? AND affiliate_network_id = ? AND available_days LIKE '%{$todayName}%'",['Activated',$affiliateNetworkId]],['id','name','production_id']);

            if(count($offers) == 0)
            {
                Page::printApiResults(500,'No offers found !');
            }

            Page::printApiResults(200,'',['offers' => $offers]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect sponsor id !');
        }
    }
    
    /**
     * @name getOfferDetails
     * @description get offer details action
     * @before init
     */
    public function getOfferDetails($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $offerId = $this->app->utils->arrays->get($parameters,'offer-id');
            
        if($offerId > 0)
        {
            $fromNames = FromName::all(FromName::FETCH_ARRAY,['status = ? AND offer_id = ?',['Activated',$offerId]],['id','value']);
            $subjects = Subject::all(Subject::FETCH_ARRAY,['status = ? AND offer_id = ?',['Activated',$offerId]],['id','value']);
            $creatives = Creative::all(Creative::FETCH_ARRAY,['status = ? AND offer_id = ?',['Activated',$offerId]],['id','name']);
            Page::printApiResults(200,'',['from-names' => $fromNames, 'subjects' => $subjects , 'creatives' => $creatives]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect offer id !');
        }
    }
    
    /**
     * @name generateLinks
     * @description generateLinks action
     * @before init
     */
    public function generateLinks($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $linkType = $this->app->utils->arrays->get($parameters,'link-type');
        
        if($linkType != '')
        {
            $data = [];
            $data['link-type'] = $linkType;
            $data['offer-id'] = intval($this->app->utils->arrays->get($parameters,'offer-id'));
            $data['static-domain'] = $this->app->utils->arrays->get($parameters,'static-domain');
            $data['send-type'] = $this->app->utils->arrays->get($parameters,'send-type');
            
            if($data['send-type'] == 'mta')
            {
                $data['vmta-id'] = $this->app->utils->arrays->get($parameters,'vmta');
            }
            else
            {
                $data['smtp-user-id'] = $this->app->utils->arrays->get($parameters,'vmta');
            }

            # call iresponse api
            //$result = Api::callSend('Production','generateLinks',$data);
            $result = Api::callGsuite('Production','generateLinks',$data);

            if(count($result) == 0)
            {
                Page::printApiResults(500,'No response found !');
            }
            
            if($result['httpStatus'] == 500)
            {
                Page::printApiResults(500,$result['message']);
            }
            
            if(count($result['data']) == 0)
            {
                Page::printApiResults(500,'No links generated !');
            }
            
            $table = "<table class='table table-bordered table-striped table-condensed'>";
            $table .= "<thead><tr>";
            $table .= "<td>Type</td><td>Link</td>";
            $table .= "</tr></thead>";
            $table .= "<tbody>";
            $table .= "<tr>";
            $table .= "<td>Open link</td>";
            $table .= "<td>" . $result['data']['open-link'] . "</td>";
            $table .= "</tr>";
            $table .= "<tr>";
            $table .= "<td>Click link</td>";
            $table .= "<td>" . $result['data']['click-link'] . "</td>";
            $table .= "</tr>";
            $table .= "<tr>";
            $table .= "<td>Unsub link</td>";
            $table .= "<td>" . $result['data']['unsub-link'] . "</td>";
            $table .= "</tr>";
            $table .= "<tr>";
            $table .= "<td>Optout link</td>";
            $table .= "<td>" . $result['data']['optout-link'] . "</td>";
            $table .= "</tr>";
            $table .= "</tbody></table>";
            
            Page::printApiResults(200,'',['links' => $table]); 
        }
        else
        {
            Page::printApiResults(500,'Incorrect link encoding !');
        }
    }
    
    /**
     * @name getCreativeDetails
     * @description get creative details action
     * @before init
     */
    public function getCreativeDetails($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $creativeId = $this->app->utils->arrays->get($parameters,'creative-id');
            
        if($creativeId > 0)
        {
            $creative = Creative::first(Creative::FETCH_ARRAY,['id = ?',$creativeId],['value']);

            if(count($creative) == 0)
            {
                Page::printApiResults(500,'No creative found !');
            }
			
			$links = Link::all(Link::FETCH_ARRAY,['creative_id = ?',$creativeId]);
            $html = html_entity_decode(base64_decode($creative['value']));
            
            foreach ($links as $link) 
            {
                $tag = strtolower($link['type']) == 'preview' ? '[url]' : '[unsub]';      
                $html = str_replace($link['value'],'http://[domain]/' . $tag,$html);
            }
			
            $html .= PHP_EOL . '<br/><br/><span style="color:#888;font-size:11px;font-family:verdana;display:block;text-align:center;margin-top:10px">click <a href="http://[domain]/[optout]">here</a> to remove yourself from our emails list</span><br/><br/>';
            
            Page::printApiResults(200,'',['creative' => $html]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect creative id !');
        }
    }
    
    /**
     * @name getEmailsLists
     * @description get emails lists action
     * @before init
     */
    public function getEmailsLists($parameters = []) 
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

        $ispId = intval($this->app->utils->arrays->get($parameters,'isp-id'));
        $dataProvidersIds = $this->app->utils->arrays->get($parameters,'data-providers-ids',[]);

        if($ispId == 0)
        {
            Page::printApiResults(500,'Incorrect isp id !');
        }
        
        if(!is_array($dataProvidersIds) || count($dataProvidersIds) == 0)
        {
            Page::printApiResults(500,'Incorrect data providers ids !');
        }
        
        # countries condition
        //$countries = $this->app->utils->arrays->get($parameters,'countries',[]);    
        //$listCountryCondition = (is_array($countries) && count($countries)) ? " AND (country_code = ANY(ARRAY['" . implode("','",$countries) . "']::varchar[]))" : '';
        //$lists = DataList::all(DataList::FETCH_ARRAY,['isp_id = ? AND data_provider_id IN ? AND status = ? ' . $listCountryCondition,[$ispId,$dataProvidersIds,'Activated']]);
        $lists = DataList::all(DataList::FETCH_ARRAY,['isp_id = ? AND data_provider_id IN ? AND status = ? ',[$ispId,$dataProvidersIds,'Activated']]);
		
        if(!is_array($lists) || count($lists) == 0)
        {
            Page::printApiResults(500,'No data lists found !');
        }
        
        # prepare query 
        $condition = "(is_hard_bounced = 'f' OR is_hard_bounced IS NULL) AND (is_blacklisted = 'f' OR is_blacklisted IS NULL)";
        
        # flags condition
        $flags = []; 
        $filters = $this->app->utils->arrays->get($parameters,'filters',[]);
        
        if(is_array($filters) && count($filters))
        {
            if(array_key_exists('fresh',$filters) && $filters['fresh'] != 'disabled') $flags[] = "is_fresh = 't'";
            if(array_key_exists('clean',$filters) && $filters['clean'] != 'disabled') $flags[] = "is_clean = 't'";
            if(array_key_exists('openers',$filters) && $filters['openers'] != 'disabled') $flags[] = "is_opener = 't'";
            if(array_key_exists('clickers',$filters) && $filters['clickers'] != 'disabled') $flags[] = "is_clicker = 't'";
            if(array_key_exists('leaders',$filters) && $filters['leaders'] != 'disabled') $flags[] = "is_leader = 't'";
            if(array_key_exists('optouts',$filters) && $filters['optouts'] != 'disabled') $flags[] = "is_optout = 't'";
            if(array_key_exists('seeds',$filters) && $filters['seeds'] != 'disabled') $flags[] = "is_seed = 't'";
            if(count($flags)) $condition .= " AND (" . implode(" OR ",$flags) . ")";
        }
        
        # countries condition
        /*if(is_array($countries) && count($countries))
        {
            $condition .= " AND (country_code = ANY(ARRAY['" . implode("','",$countries) . "']::varchar[]))";
        }*/
        
        # verticals condition
        $verticals = $this->app->utils->arrays->get($parameters,'verticals',[]);
        
        if(is_array($verticals) && count($verticals))
        {
            $condition .= " AND (string_to_array(verticals,',')::varchar[] @> ARRAY['" . implode("','",$verticals) . "']::varchar[])";
        }
        
        # connect to clients database
        $this->app->database('clients')->connect();
        
        $results = [];
        
        foreach ($lists as $list)
        {
            $count = $this->app->database('clients')->query()->from("{$list['table_schema']}.{$list['table_name']} tab")->where($condition,[])->count();
            
            if($count > 0)
            {
                $results[] = ['id' => $list['id'],'name' => $list['name'],'provider' => $list['data_provider_name'],'total-count' => $count,'available-count' => 'Calculating ...'];
            }
        }
        
        Page::printApiResults(200,'',['lists' => $results]);
    }
    
    /**
     * @name getEmailsListsCounts
     * @description get emails lists action
     * @before init
     */
    public function getEmailsListsCounts($parameters = []) 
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
        
        $data = [];
        $ispId = intval($this->app->utils->arrays->get($parameters,'isp-id'));
        $dataProvidersIds = $this->app->utils->arrays->get($parameters,'data-providers-ids',[]);

        if($ispId == 0)
        {
            Page::printApiResults(500,'Incorrect isp id !');
        }
        
        if(!is_array($dataProvidersIds) || count($dataProvidersIds) == 0)
        {
            Page::printApiResults(500,'Incorrect data providers ids !');
        }
        
        # countries condition
        //$countries = $this->app->utils->arrays->get($parameters,'countries',[]);
        
        //$listCountryCondition = (is_array($countries) && count($countries)) ? " AND (country_code = ANY(ARRAY['" . implode("','",$countries) . "']::varchar[]))" : '';
        //$lists = DataList::all(DataList::FETCH_ARRAY,['isp_id = ? AND data_provider_id IN ? AND status = ? ' . $listCountryCondition,[$ispId,$dataProvidersIds,'Activated']]);
        $lists = DataList::all(DataList::FETCH_ARRAY,['isp_id = ? AND data_provider_id IN ? AND status = ? ',[$ispId,$dataProvidersIds,'Activated']]);
   
        if(!is_array($lists) || count($lists) == 0)
        {
            Page::printApiResults(500,'No data lists found !');
        }
        
        foreach ($lists as $list) { $data['data-lists-ids'][] = $list['id']; }
        $data['offer-id'] = intval($this->app->utils->arrays->get($parameters,'offer-id'));
        $data['verticals-ids'] = $this->app->utils->arrays->get($parameters,'verticals',[]); 
        $data['countries'] = $this->app->utils->arrays->get($parameters,'countries',[]);
        $data['filters'] = $this->app->utils->arrays->get($parameters,'filters',[]);
        $data['verticals-ids'] = is_array($data['verticals-ids']) && count($data['verticals-ids']) ? "'" . implode("','",$data['verticals-ids']) . "'" : '';
        $data['countries'] = is_array($data['countries']) && count($data['countries']) ? "'" . implode("','",$data['countries']) . "'" : '';

        # call iresponse api
        $result = Api::call('Production','getEmailsLists',$data);

        if(count($result) == 0)
        {
            Page::printApiResults(500,'No response found !');
        }

        if($result['httpStatus'] == 500)
        {
            Page::printApiResults(500,$result['message']);
        }

        if(count($result['data']) == 0)
        {
            Page::printApiResults(500,'No links generated !');
        }
        
        Page::printApiResults(200,'',['lists' => $result['data']]);
    }
    
    /**
     * @name uploadNegative
     * @description uploadNegative action
     * @before init
     */
    public function uploadNegative() 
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

        # check for negative file 
        $files = $this->app->http->request->retrieve(Request::ALL,Request::FILES);

        if(count($files) && key_exists('negative-file',$files))
        {
            $file = $this->app->utils->arrays->get($files,'negative-file');

            if(intval($file['size']) > 0)
            {
                # start validations 
                if(intval($file['error']) > 0)
                {
                    switch (intval($file['error'])) 
                    {
                        case UPLOAD_ERR_INI_SIZE:
                        {
                            $message = "The uploaded file exceeds the upload_max_filesize directive in php.ini";
                            break;
                        }
                        case UPLOAD_ERR_FORM_SIZE:
                        {
                            $message = "The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form";
                            break;
                        }
                        case UPLOAD_ERR_PARTIAL:
                        {
                            $message = "The uploaded file was only partially uploaded";
                            break;
                        }
                        case UPLOAD_ERR_NO_TMP_DIR:
                        {
                            $message = "Missing a temporary folder";
                            break;
                        }
                        case UPLOAD_ERR_CANT_WRITE:
                        {
                            $message = "Failed to write file to disk";
                            break;
                        }
                        case UPLOAD_ERR_EXTENSION:
                        {
                            $message = "File upload stopped by extension";
                            break;
                        }
                        default:
                        {
                            $message = "Unknown upload error";
                        }
                    } 

                    Page::printApiResults(500,"Negative upload error : $message !");
                }

                if(!in_array($file['type'],['text/plain']) || $file['size'] == 0)
                {
                    Page::printApiResults(500,"Negative upload error : Unsupported file type !");
                }

                $negativeFile = $this->app->utils->strings->randomHex(8) . '.txt';
                $this->app->utils->fileSystem->copyFileOrDirectory($file['tmp_name'],STORAGE_PATH . DS . 'negatives' . DS . $negativeFile);
                Page::printApiResults(200,'Negtive file uploaded successfully !',['negative-file' => $negativeFile]);
            }
            else
            {
                Page::printApiResults(500,"Negative file is empty !");
            }
        }
        else
        {
            Page::printApiResults(500,"Could not upload negative !");
        }
    }
    
    /**
     * @name deleteNegative
     * @description deleteNegative action
     * @before init
     */
    public function deleteNegative($parameters = []) 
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
        
        $negativeFile = $this->app->utils->arrays->get($parameters,'negative-file','');
            
        if($negativeFile != '' && file_exists(STORAGE_PATH . DS . 'negatives' . DS . $negativeFile))
        {
            $this->app->utils->fileSystem->deleteFile(STORAGE_PATH . DS . 'negatives' . DS . $negativeFile);
            Page::printApiResults(200,'Negative file removed successfully !');
        }
        else
        {
            Page::printApiResults(500,'Negative file not found !');
        }
    }
    
    /**
     * @name getOfferDetails
     * @description get offer details action
     * @before init
     */
    public function checkForSuppression($parameters = []) 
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
        
        $offerId = $this->app->utils->arrays->get($parameters,'offer-id');
            
        if($offerId > 0) 
        {
            $valid = false;
            $offer = Offer::first(Offer::FETCH_ARRAY,['status = ? AND id = ?',['Activated',$offerId]],['id','last_suppression_updated_date']);
            $interval = intval($this->app->utils->arrays->get($this->app->getSetting('application'),'suppression_timer'));

            if(count($offer))
            {
                if($offer['last_suppression_updated_date'] != null && $offer['last_suppression_updated_date'] != '')
                {
                    $today = strtotime(date('Y-m-d H:i:s'));
                    $suppDate = strtotime($offer['last_suppression_updated_date']);
                    $diff = (int) (($today - $suppDate) / 3600 / 24);

                    if($diff < $interval)
                    {
                        $valid = true;
                    }
                }
            }
            
            Page::printApiResults(200,'',['valid' => $valid]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect offer id !');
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
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $parameters = $this->app->http->request->retrieve(Request::ALL,Request::POST);
         
        if(count($parameters))
        {
            # drop 
            $json = json_encode($parameters);
            $type = strtolower(str_replace(' ','-',$this->app->utils->arrays->get($parameters,'type','test-all')));
            
            $smtpMtaSwitch = $this->app->utils->arrays->get($parameters,'smtp-mta-type','mta');
            $scheduleTime = $this->app->utils->arrays->get($parameters,'schedule-time','');

            # servers section
            $serversIds = [];
            $componentsIds = $this->app->utils->arrays->get($parameters,'selected-vmtas',[]);
            $staticDomain = $this->app->utils->arrays->get($parameters,'static-domain','[domain]');

            # auto responders
            $autoRespondersIds = $this->app->utils->arrays->get($parameters,'auto-responders-ids',[]);
            $autoRespondersIds = is_array($autoRespondersIds) && count($autoRespondersIds) > 0 ? implode(',',$autoRespondersIds) : '';
            
            # negative 
            $negativeFile = $this->app->utils->arrays->get($parameters,'negative-file','');
            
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
            $dataDuplicate = intval($this->app->utils->arrays->get($parameters,'data-duplicate',1)); 
            $dataDuplicate = $dataDuplicate == 0 ? 1 : $dataDuplicate;
            $dataActualCount = $type == 'drop' ? $dataCount * $dataDuplicate : count($rcpts); 
            $receipientsCount = 0;

            # begin validations 
            if($smtpMtaSwitch == 'smtp' && ($staticDomain == '' || $staticDomain == '[domain]'))
            {
                Page::printApiResults(500,'Static domain should not be empty nor [domain] !');
            }
            
            if(!is_array($componentsIds) || count($componentsIds) == 0)
            {
                Page::printApiResults(500,$smtpMtaSwitch == 'mta' ? 'No vmtas found !' : 'No smtp users found !');
            }
            
            $tmp = [];
            
            foreach ($componentsIds as $value)
            {
                $tmp[] = intval($this->app->utils->arrays->get(explode('|',$value),1));
            }
            
            $componentsIds = array_filter(array_unique($tmp));
            
            $components = $smtpMtaSwitch == 'mta' ? ServerVmta::all(ServerVmta::FETCH_ARRAY,['id IN ?',[$componentsIds]],['id','mta_server_id' => 'server_id']) 
                    : SmtpUser::all(SmtpUser::FETCH_ARRAY,['id IN ?',[$componentsIds]],['id','smtp_server_id' => 'server_id']);

            if(count($components) == 0)
            { 
                Page::printApiResults(500,$smtpMtaSwitch == 'mta' ? 'No vmtas found !' : 'No smtp users found !');
            }

            if(count($components) != count($componentsIds))
            {
                Page::printApiResults(500,$smtpMtaSwitch == 'mta' ? 'Some vmtas are no longer available for you !' : 'Some smtp servers are no longer available for you !');
            }
            
            # collect servers ids 
            foreach ($components as $component)
            {
                $serversIds[] = intval($component['server_id']);
            }
            
            $serversIds = array_unique($serversIds);

            if(count($serversIds) == 0)
            {
                Page::printApiResults(500,'No servers selected !');
            }
            
            $servers = $smtpMtaSwitch == 'mta' ? MtaServer::all(MtaServer::FETCH_ARRAY,['id IN ?',[$serversIds]],['id']) 
                                                    : SmtpServer::all(SmtpServer::FETCH_ARRAY,['id IN ?',[$serversIds]],['id']);
            if(count($servers) == 0)
            {
                Page::printApiResults(500,'No servers selected !');
            }

            if(count($servers) != count($serversIds))
            {
                Page::printApiResults(500,'Some mta servers are no longer available for you !');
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
            if($negativeFile != '' && !$this->app->utils->strings->contains($json,'[negative]'))
            {
                Page::printApiResults(500,"You have uploaded a negative file but you forgot its tag !");
            }
            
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
            $process = $smtpMtaSwitch == 'mta' ? new MtaProcess() : new SmtpProcess();
            $process->setContent(base64_encode($json));
            $process->setServersIds($this->app->utils->arrays->implode($serversIds));
            $process->setProcessType($type);
            $process->setStatus($status);
            $process->setStartTime($startTime);
            $process->setUserId(Authentication::getAuthenticatedUser()->getId());
            $process->setTotalEmails($dataActualCount);
            $process->setProgress(0);
            $process->setAffiliateNetworkId($affiliateNetworkId);
            $process->setOfferId($offerId);
            $process->setIspId($ispId);
            
            # negative case
            if($negativeFile != '')
            {
                $process->setNegativeFilePath(STORAGE_PATH . DS . 'negatives' . DS . $negativeFile);
            }
            
            $process->setAutoRespondersIds($autoRespondersIds);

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

            $controller = $smtpMtaSwitch == 'mta' ? 'MtaProcesses' : 'SmtpProcesses';
            $action = $type == 'drop' ? 'proceedDrop' : 'proceedTest';
            
            # register audit log
            AuditLog::registerLog($processId,$controller,'Production Process',ucfirst($action));
                
            # call iresponse api
            if($smtpMtaSwitch == 'smtp')
            {
                Api::call($controller,$action,['process-id' => $processId],true);
            }
            else
            {
                //Api::call($controller,$action,['process-id' => $processId],true);
                Api::callSend($controller,$action,['process-id' => $processId],true,'',0,$scheduleTime);
            }
            
            Page::printApiResults(200,'Your process has been started !');
        }
        else
        {
            Page::printApiResults(500,'Parameters not found !');
        }
    }
    
    /**
     * @name getProcessServers
     * @description getProcessServers action
     * @before init
     */
    public function getProcessServers($parameters = []) 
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
            case 'mt' : $method = 'mtaTests'; break;
            case 'md' : $method = 'mtaDrops'; break; 
            case 'st' : $method = 'smtpTests'; break; 
            case 'sd' : $method = 'smtpDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $processId = intval($this->app->utils->arrays->get($parameters,'id'));

        if($processId > 0)
        {
            if($type == 'mt' || $type == 'st')
            {
                $table = $type == 'md' || $type == 'mt' ? 'mta_processes' : 'smtp_processes';
                $serversTable = $type == 'md' || $type == 'mt' ? 'mta_servers' : 'smtp_servers';
                $columns = ['t.id' => 'id',"replace((SELECT string_agg(name, ',') FROM admin.{$serversTable} s WHERE s.id = ANY (string_to_array(t.servers_ids,',')::int[])),',',' ')" => 'mta_servers_names'];     
                $query = $this->app->database('system')->query()->from("production.{$table} t",$columns);
                $test = $query->where("t.id = ? AND t.process_type NOT LIKE 'drop'",[$processId])->order('t.id',Query::DESC)->first();        
                
                if(count($test) == 0)
                {
                    Page::printApiResults(500,'No process found !');
                }
                
                $results = "<table class='table table-bordered table-striped table-condensed'>";
                $results .= "<thead><tr>";
                $results .= "<td>Id</td><td>Servers</td>";
                $results .= "</tr></thead>";
                $results .= "<tbody>";
                $results .= "<tr>";
                $results .= "<td>{$test['id']}</td>";
                $results .= "<td>" . str_replace(' ','<br/>',$test['mta_servers_names']) . "</td>";
                $results .= "</tr>";
                $results .= "</tbody></table>";
            }
            else
            {
                $columns = ['i.sent_total','i.delivered','i.hard_bounced','i.soft_bounced'];
                
                $processComponents = $type == 'md' || $type == 'mt' ? $this->app->database('system')->query()->from('production.mta_processes_ips i',$columns)
                       ->join('admin.servers_vmtas v','v.id = i.server_vmta_id',['v.ip' => 'component','v.mta_server_name' => 'server'])
                       ->where('i.process_id = ?',$processId)
                       ->all()
                : $this->app->database('system')->query()->from('production.smtp_processes_users i',$columns)
                       ->join('admin.smtp_users u','u.id = i.smtp_user_id',['u.username' => 'component','u.smtp_server_name' => 'server'])
                       ->where('i.process_id = ?',$processId)
                       ->all();
     
                if(count($processComponents) == 0)
                {
                    Page::printApiResults(500,'No stats found for this drop !');
                }
                
                $stats = [];
                $componentLabel = $type == 'md' || $type == 'mt' ? 'Ip' : 'SMTP User';
                
                foreach ($processComponents as $processComponent)
                {
                    if($processComponent['server'] != '')
                    {
                        if(!key_exists($processComponent['server'],$stats))
                        {
                            $stats[$processComponent['server']] = [
                                'ips' => [],
                                'total' => 0,
                                'delivered' => 0,
                                'soft_bounced' => 0,
                                'hard_bounced' => 0
                            ];
                        }

                        $stats[$processComponent['server']]['ips'][] = [
                            'ip' => $processComponent['component'],
                            'total' => intval($processComponent['sent_total']),
                            'delivered' => intval($processComponent['delivered']),
                            'soft_bounced' => intval($processComponent['soft_bounced']),
                            'hard_bounced' => intval($processComponent['hard_bounced'])
                        ];

                        $stats[$processComponent['server']]['total'] = $stats[$processComponent['server']]['total'] + intval($processComponent['sent_total']);
                        $stats[$processComponent['server']]['delivered'] = $stats[$processComponent['server']]['delivered'] + intval($processComponent['delivered']);
                        $stats[$processComponent['server']]['soft_bounced'] = $stats[$processComponent['server']]['soft_bounced'] + intval($processComponent['soft_bounced']);
                        $stats[$processComponent['server']]['hard_bounced'] = $stats[$processComponent['server']]['hard_bounced'] + intval($processComponent['hard_bounced']);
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
                    $results .= '<a class="accordion-toggle" data-toggle="collapse" data-parent="#drop-stats" href="#stats-' . $server . '"> Server : ' . $server . ' </a>';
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
            case 'md' : $method = 'mtaDrops'; break;  
            case 'sd' : $method = 'smtpDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $id = intval($this->app->utils->arrays->get($parameters,'id'));
           
        if($id > 0)
        {
            $process = $type == 'md' || $type == 'mt' ? MtaProcess::first(MtaProcess::FETCH_ARRAY,['id = ?',$id],['id','lists','content'],'id','DESC')
                    : SmtpProcess::first(SmtpProcess::FETCH_ARRAY,['id = ?',$id],['id','lists','content'],'id','DESC');
            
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
            case 'mt' : $method = 'mtaTests'; break;
            case 'md' : $method = 'mtaDrops'; break; 
            case 'st' : $method = 'smtpTests'; break; 
            case 'sd' : $method = 'smtpDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production',$method);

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
        $result = Api::call('Production','executeProcessAction',$parameters);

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
            case 'mt' : $method = 'mtaTests'; break;
            case 'md' : $method = 'mtaDrops'; break; 
            case 'st' : $method = 'smtpTests'; break; 
            case 'sd' : $method = 'smtpDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $processId = intval($this->app->utils->arrays->get($parameters,'process-id'));
        $process = $processType == 'mt' || $processType == 'md' ? MtaProcess::first(MtaProcess::FETCH_ARRAY,['id = ?',$processId],['user_id','content']) 
                 : SmtpProcess::first(SmtpProcess::FETCH_ARRAY,['id = ?',$processId],['content']);
        
        if(count($process) == 0)
        {
            Page::printApiResults(500,'No process found !');
        }

        if(Authentication::getAuthenticatedUser()->getMasterAccess() != 'Enabled')
        {
            if(intval($process['user_id']) != intval(Authentication::getAuthenticatedUser()->getId()))
            { 
                Page::printApiResults(500,'No process found !');
            }
        } 
            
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
     * @name getAutoReponder
     * @description getAutoReponder action
     * @before init
     */
    public function getAutoReponder($parameters = []) 
    {
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();

        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $autoResponderId = intval($this->app->utils->arrays->get($parameters,'auto-responder-id'));
        $autoResponder = AutoResponder::first(AutoResponder::FETCH_ARRAY,['id = ?',$autoResponderId],['content']);
        
        if(count($autoResponder) == 0)
        {
            Page::printApiResults(500,'No auto responder found !');
        }

        # return process array
        Page::printApiResults(200,'',['auto-responder' => json_decode(base64_decode($autoResponder['content']),true)]);
    }
    
    /**
     * @name getMtaBounceLogs
     * @description getMtaBounceLogs action
     * @before init
     */
    public function getMtaBounceLogs($parameters = []) 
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
            case 'mt' : $method = 'MtaTests'; break; 
            case 'md' : $method = 'MtaDrops'; break; 
        }

        $access = $method != '' && Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production',$method);

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $processesIds = $this->app->utils->arrays->get($parameters,'processes-ids',[]);
        
        if(!is_array($processesIds) || count($processesIds) == 0)
        {
            Page::printApiResults(500,'No processes ids found !');
        }
        
        # call iresponse api
        $result = Api::call('Pmta','getBounceLogs',['processes-ids' => $processesIds,'processes-type' => $processType]);

        if(count($result) == 0)
        {
            Page::printApiResults(500,'No response found !');
        }

        if($result['httpStatus'] == 500)
        {
            Page::printApiResults(500,$result['message']);
        }
          
        $content = $this->app->utils->arrays->toCsv($result['data']);
        $random = $this->app->utils->strings->random(8,true,true,false,false);
        Page::printApiResults(200,'',['content' => $content,'name' => 'pmta_logs_' . $random . '.csv']);
    }
    
    /**
     * @name captureCreative
     * @description capture crative action
     * @before init
     */
    public function captureCreative($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $creative = $this->app->utils->arrays->get($parameters,'creative');
            
        if($creative != '')
        {
            $url = '';
            $creativeFile = $this->app->utils->strings->randomHex(5);
            $this->app->utils->fileSystem->writeFile(PUBLIC_PATH . DS . 'tools' . DS . $creativeFile . '.html', str_replace('https','http',$creative));         
            $parameters = ['web2shot_url' => $this->app->http->request->getBaseURL() . RDS . 'tools' . RDS . $creativeFile . '.html','size' => 'FullPage','format' => 'JPG'];
            $response = $this->app->http->request->curl('http://www.sciweavers.org/process_form_web2shot',$parameters,Request::POST,false,true);
            $this->app->utils->fileSystem->deleteFile(PUBLIC_PATH . DS . 'tools' . DS . $creativeFile . '.html');
            
            if($response != null)
            {
                $lines = explode(PHP_EOL,$response); 
                
                foreach ($lines as $line) 
                {
                    if($this->app->utils->strings->contains($line,'download/Web2Shot'))
                    {
                        $line = str_replace(['$("#web2shot_status_div").html("','");'],'',$this->app->utils->strings->trim($line));
                        $line = str_replace('\"','"',$this->app->utils->strings->trim($line));
                        $xml = \simplexml_load_string($line);
                        $list = $xml->xpath("//@href");
                        foreach($list as $item) $url = (string) $item->href;
                    }
                }
                
                # download the image 
                $this->app->http->request->download('http://www.sciweavers.org' . $url,PUBLIC_PATH . DS . 'tools' . DS . $creativeFile . '.jpg');
                Page::printApiResults(200,'',['url' => $this->app->http->request->getBaseURL() . RDS . 'tools' . RDS . $creativeFile . '.jpg']);
            }
            else
            {
                Page::printApiResults(500,'No response found !');
            }  
        }
        else
        {
            Page::printApiResults(500,'Incorrect creative !');
        }
    }
    
    /**
     * @name cropCreative
     * @description crop crative action
     * @before init
     */
    public function cropCreative($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Production','sendProcess')
                || Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'AutoResponders','create');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $src = $this->app->utils->arrays->get($parameters,'src');
        $type = $this->app->utils->arrays->get($parameters,'type');
        $offerClick = $this->app->utils->arrays->get($parameters,'offer-click-crop');
        $offerUnsub = $this->app->utils->arrays->get($parameters,'offer-unsub-crop');
        $offerOptOut = $this->app->utils->arrays->get($parameters,'offer-optout-crop');

        if($src != '')
        {
            if($type != '')
            {
                $imageName = str_replace($this->app->http->request->getBaseURL() . RDS . 'tools' . RDS,'',$src);
                $images = [];
                $html = '<html><head></head><body><center>' . PHP_EOL;
                $top = 0;
                
                switch($type)
                {
                    case 'crop-images' :
                    case 'crop-background' :
                    {
                        # offer click case 
                        if(count($offerClick) && floatval($offerClick['w']) > 0)
                        {
                            $originalImage = imagecreatefromjpeg(PUBLIC_PATH . DS . 'tools' . DS . $imageName);
                            $croppedImage = imagecrop($originalImage,['x' => floatval($offerClick['x']), 'y' => floatval($offerClick['y']), 'width' => floatval($offerClick['w']), 'height' => floatval($offerClick['h'])]);

                            if ($croppedImage !== FALSE) 
                            {
                                imagejpeg($croppedImage,PUBLIC_PATH . DS . 'tools' . DS . 'cropped_click_' . $imageName);
                                imagedestroy($croppedImage);
                            }
                            
                            imagedestroy($originalImage);
                            
                            # move image to media folder
                            $name = $this->app->utils->strings->randomHex(8) . '.jpg';
                            $this->app->utils->fileSystem->copyFileOrDirectory(PUBLIC_PATH . DS . 'tools' . DS . 'cropped_click_' . $imageName,MEDIA_PATH . DS . $name);
                            $images[] = MEDIA_PATH . DS . $name;
                            
                            if($type == 'crop-images')
                            {
                                $html .= '<a href="http://[domain]/[url]"><img src="http://[domain]/' . $name . '" alt="image"/></a><br/>' . PHP_EOL;
                            }
                            elseif($type == 'crop-background')
                            {
                                $html .= '<a href="http://[domain]/[url]" style="display:block;background:url(http://[domain]/' . $name . ');width:' . floatval($offerClick['w']) . 'px;height:' . floatval($offerClick['h']) . 'px;"></a><br>' . PHP_EOL;
                                $top += floatval($offerClick['h']);
                            }
                        }
                        
                        # offer unsub case 
                        if(count($offerUnsub) && floatval($offerUnsub['w']) > 0)
                        {
                            $originalImage = imagecreatefromjpeg(PUBLIC_PATH . DS . 'tools' . DS . $imageName);
                            $croppedImage = imagecrop($originalImage,['x' => floatval($offerUnsub['x']), 'y' => floatval($offerUnsub['y']), 'width' => floatval($offerUnsub['w']), 'height' => floatval($offerUnsub['h'])]);

                            if ($croppedImage !== FALSE) 
                            {
                                imagejpeg($croppedImage,PUBLIC_PATH . DS . 'tools' . DS . 'cropped_unsub_' . $imageName);
                                imagedestroy($croppedImage);
                            }
                            
                            imagedestroy($originalImage);
                            
                            # move image to media folder
                            $name = $this->app->utils->strings->randomHex(8) . '.jpg';
                            $this->app->utils->fileSystem->copyFileOrDirectory(PUBLIC_PATH . DS . 'tools' . DS . 'cropped_unsub_' . $imageName,MEDIA_PATH . DS . $name);
                            $images[] = MEDIA_PATH . DS . $name;
                            
                            if($type == 'crop-images')
                            {
                                $html .= '<a href="http://[domain]/[unsub]"><img src="http://[domain]/' . $name . '" alt="image"/></a><br/>' . PHP_EOL;
                            }
                            elseif($type == 'crop-background')
                            {
                                $html .= '<a href="http://[domain]/[unsub]" style="display:block;background:url(http://[domain]/' . $name . ');width:' . floatval($offerUnsub['w']) . 'px;height:' . floatval($offerUnsub['h']) . 'px;"></a><br>' . PHP_EOL;
                                $top += floatval($offerUnsub['h']);
                            }
                        }
                        
                        # optout case 
                        if(count($offerOptOut) && floatval($offerOptOut['w']) > 0)
                        {
                            $originalImage = imagecreatefromjpeg(PUBLIC_PATH . DS . 'tools' . DS . $imageName);
                            $croppedImage = imagecrop($originalImage,['x' => floatval($offerOptOut['x']), 'y' => floatval($offerOptOut['y']), 'width' => floatval($offerOptOut['w']), 'height' => floatval($offerOptOut['h'])]);

                            if ($croppedImage !== FALSE) 
                            {
                                imagejpeg($croppedImage,PUBLIC_PATH . DS . 'tools' . DS . 'cropped_optout_' . $imageName);
                                imagedestroy($croppedImage);
                            }
                            
                            imagedestroy($originalImage);
                            
                            # move image to media folder
                            $name = $this->app->utils->strings->randomHex(8) . '.jpg';
                            $this->app->utils->fileSystem->copyFileOrDirectory(PUBLIC_PATH . DS . 'tools' . DS . 'cropped_optout_' . $imageName,MEDIA_PATH . DS . $name);
                            $images[] = MEDIA_PATH . DS . $name;
                            
                            if($type == 'crop-images')
                            {
                                $html .= '<a href="http://[domain]/[optout]"><img src="http://[domain]/' . $name . '" alt="image"/></a><br/>' . PHP_EOL;
                            }
                            elseif($type == 'crop-background')
                            {
                                $html .= '<a href="http://[domain]/[optout]" style="display:block;background:url(http://[domain]/' . $name . ');width:' . floatval($offerOptOut['w']) . 'px;height:' . floatval($offerOptOut['h']) . 'px;"></a><br>' . PHP_EOL;
                            }
                        }
                        
                        break;
                    }
                    case 'crop-one-background' :
                    {
                        # move image to media folder
                        $name = $this->app->utils->strings->randomHex(8) . '.jpg';
                        $this->app->utils->fileSystem->copyFileOrDirectory(PUBLIC_PATH . DS . 'tools' . DS . $imageName,MEDIA_PATH . DS . $name);
                        $size = getimagesize(MEDIA_PATH . DS . $name);
                        $images[] = MEDIA_PATH . DS . $name;
                        $html .= '<div style="display:block;background:url(http://[domain]/' . $name . ');width:' . $size[0] . 'px;height:' . $size[1] . 'px;position:relative;">' . PHP_EOL;
                        
                        # offer click case 
                        if(count($offerClick) && floatval($offerClick['w']) > 0)
                        {
                            $html .= '<a href="http://[domain]/[url]" style="position:absolute;left:' . floatval($offerClick['x']) . 'px;top:' . floatval($offerClick['y']) . 'px;width:' . floatval($offerClick['w']) . 'px;height:' . floatval($offerClick['h']) . 'px;display: block;"></a>' . PHP_EOL;
                        }
                        
                        # offer unsub case 
                        if(count($offerUnsub) && floatval($offerUnsub['w']) > 0)
                        {
                            $html .= '<a href="http://[domain]/[unsub]" style="position:absolute;left:' . floatval($offerUnsub['x']) . 'px;top:' . floatval($offerUnsub['y']) . 'px;width:' . floatval($offerUnsub['w']) . 'px;height:' . floatval($offerUnsub['h']) . 'px;display: block;"></a>' . PHP_EOL;
                        }
                        
                        # offer optout case 
                        if(count($offerOptOut) && floatval($offerOptOut['w']) > 0)
                        {
                            $html .= '<a href="http://[domain]/[optout]" style="position:absolute;left:' . floatval($offerOptOut['x']) . 'px;top:' . floatval($offerOptOut['y']) . 'px;width:' . floatval($offerOptOut['w']) . 'px;height:' . floatval($offerOptOut['h']) . 'px;display: block;"></a>' . PHP_EOL;
                        }

                        $html .= '</div>' . PHP_EOL;
                        break;
                    }
                    case 'crop-map' :
                    {
                        # move image to media folder
                        $name = $this->app->utils->strings->randomHex(8) . '.jpg';
                        $this->app->utils->fileSystem->copyFileOrDirectory(PUBLIC_PATH . DS . 'tools' . DS . $imageName,MEDIA_PATH . DS . $name);
                        $images[] = MEDIA_PATH . DS . $name;
                        $mapName = "map" . $this->app->utils->strings->randomHex(8);
                        $html .= '<img src="http://[domain]/' . $name . '" alt="" usemap="#' . $mapName . '">' . PHP_EOL;
                        $html .= '<map name="' . $mapName . '">' . PHP_EOL;
                        
                        # offer click case 
                        if(count($offerClick) && floatval($offerClick['w']) > 0)
                        {
                            $x = floatval($offerClick['x']);
                            $y = floatval($offerClick['y']);
                            $w = $x + floatval($offerClick['w']);
                            $h = $y + floatval($offerClick['h']);
                            $html .= '<area shape="rect" coords="' . $x . ',' . $y . ',' . $w . ',' . $h . '" title="" alt="" href="http://[domain]/[url]" target="_self">' . PHP_EOL;
                        }
                        
                        # offer unsub case 
                        if(count($offerUnsub) && floatval($offerUnsub['w']) > 0)
                        {
                            $x = floatval($offerUnsub['x']);
                            $y = floatval($offerUnsub['y']);
                            $w = $x + floatval($offerUnsub['w']);
                            $h = $y + floatval($offerUnsub['h']);
                            $html .= '<area shape="rect" coords="' . $x . ',' . $y . ',' . $w . ',' . $h . '" title="" alt="" href="http://[domain]/[unsub]" target="_self">' . PHP_EOL;
                        }
                        
                        # offer optout case 
                        if(count($offerOptOut) && floatval($offerOptOut['w']) > 0)
                        {
                            $x = floatval($offerOptOut['x']);
                            $y = floatval($offerOptOut['y']);
                            $w = $x + floatval($offerOptOut['w']);
                            $h = $y + floatval($offerOptOut['h']);
                            $html .= '<area shape="rect" coords="' . $x . ',' . $y . ',' . $w . ',' . $h . '" title="" alt="" href="http://[domain]/[optout]" target="_self">' . PHP_EOL;
                        }
                            
                        $html .= '</map>' . PHP_EOL;
                        break;
                    }
                }
                
                 $html .= '</center></body></html>' . PHP_EOL;
            
                if(count($images))
                {
                    # check for images servers if existed 
                    $id = intval($this->app->utils->arrays->get($this->app->getSetting('application'),'upload_center_id'));

                    if($id > 0)
                    {
                        $server = ManagementServer::first(ManagementServer::FETCH_ARRAY,['id = ?',$id],['id','name']);

                        if(count($server))
                        {
                            # call iresponse api
                            $result = Api::call('Production','uploadImages',['images-paths' => $images]);

                            if(count($result) == 0)
                            {
                                Page::printApiResults(500,'No response found !');
                            }

                            if($result['httpStatus'] == 500)
                            {
                                Page::printApiResults(500,$result['message']);
                            }
                        }
                    }
                }
                
                # remove source image
                $this->app->utils->fileSystem->deleteFile(PUBLIC_PATH . DS . 'tools' . DS . $imageName);
                Page::printApiResults(200,'',['creative' => $html]);
            }
            else 
            {
                Page::printApiResults(500,'Incorrect cropping type !');
            }
        }
        else 
        {
            Page::printApiResults(500,'Incorrect image url !');
        }
    }
}
