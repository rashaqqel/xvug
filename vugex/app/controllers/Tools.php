<?php declare(strict_types=1); namespace IR\App\Controllers; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            Tools.php	
 */

# defaults 
 use  \DOMDocument;
 
# core 
use IR\Core\Application as Application;

# mvc 
use IR\Mvc\Controller as Controller;

# models
use IR\App\Models\Admin\ServerVmta as ServerVmta;
use IR\App\Models\Admin\MtaServer as MtaServer;
use IR\App\Models\Affiliate\AffiliateNetwork as AffiliateNetwork;
use IR\App\Models\Admin\AwsAccount as AwsAccount;

# http 
use IR\Http\Request as Request;

# helpers 
use IR\App\Helpers\Authentication as Authentication;
use IR\App\Helpers\Page as Page;
use IR\App\Helpers\Permissions as Permissions;
use IR\App\Helpers\Api as Api;

# exceptions
use IR\Exceptions\Types\PageException as PageException;

/**
 * @name Tools
 * @description Tools Controller
 */
class Tools extends Controller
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
     * @name mailboxExtractor
     * @description the mailboxExtractor action
     * @before init
     * @after closeConnections
     */
    public function mailboxExtractor() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'mailboxtractor' => 'true'
        ]);
    }
    
    /**
     * @name dkimGenerator
     * @description the dkimGenerator action
     * @before init
     * @after closeConnections
     */
    public function dkimGenerator() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'dkimgenegartor' => 'true'
        ]);
        
        # set data to the page view
        $this->pageView->set([
            'servers' => MtaServer::all(MtaServer::FETCH_ARRAY,['status = ? AND is_installed = ?',['Activated','t']],['id','name','main_ip','provider_name'],'functions.naturalsort(name)','ASC') 
        ]);
    }
    
    /**
     * @name spfLookup
     * @description the spf lookup action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function spfLookup()
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);
        $results = '';
        
        if(count($data))
        {
            $flag = 'error';
            $message = 'Could not check spfs !';
            
            $values = [];
            $domains = explode(PHP_EOL,strval($this->app->utils->arrays->get($data,'domains')));
            
            if(count($domains))
            {
                foreach ($domains as $line) 
                {
                    if($this->app->utils->domains->isValidDomain(trim($line)))
                    {
                        $values[] = trim($line);
                    }
                }
            }
            
            $resultGrabbed = false;
            
            # check values
            if(count($values))
            {
                $checkResults = [];
                
                foreach ($values as $value) 
                {
                    $checkResults[$value] = 'No spf records found ! ';
                    $res = dns_get_record($value,DNS_TXT);
                    
                    if(count($res))
                    {
                        foreach ($res as $row) 
                        {
                            $txt = $this->app->utils->arrays->get($row,'txt');
                            
                            if($txt != null && $this->app->utils->strings->indexOf(strval($txt),'v=spf1') > -1)
                            {
                                $checkResults[$value] = $txt;
                            }
                        }
                    }
                }
                
                $results .= '<table class="console-table"><thead><tr><th>Domain</th><th>Record</th></tr></thead><tbody>';
                
                foreach ($checkResults as $key => $value) 
                {
                    $results .= "<tr><td>{$key}</td><td>{$value}</td></tr>";
                }
                
                $results .= '</tbody></table>';
                $resultGrabbed = true;
            }

            if($resultGrabbed == true)
            {
                $flag = 'success';
                $message = 'spf check completed !';
            }
            
            # stores the message in the session 
            Page::registerMessage($flag, $message);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'spfLookup' => 'true'
        ]);
        
        # set data to the page view
        $this->pageView->set([
            'results' => $results
        ]);
    }
    
    /**
     * @name blacklist
     * @description the blacklist action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function blacklist() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);
        $results = '';
        
        if(count($data))
        {
            $flag = 'error';
            $message = 'Could not check reputations !';
            
            $values = [];
            
            $type = strval($this->app->utils->arrays->get($data,'type'));
            $lines = explode(PHP_EOL,strval($this->app->utils->arrays->get($data,'text')));
            
            if(count($lines))
            {
                foreach ($lines as $line) 
                {
                    if($type == 'ips')
                    {
                        if(filter_var(trim($line),FILTER_VALIDATE_IP))
                        {
                            $values[] = trim($line);
                        }
                    }
                    else
                    {
                        if($this->app->utils->domains->isValidDomain(trim($line)))
                        {
                            $values[] = trim($line);
                        }
                    }
                }
            }
            
            $resultGrabbed = false;
            
            # check values
            if(count($values))
            {
                $res = $this->app->http->request->curl("https://www.bulkblacklist.com/",[$type => implode(PHP_EOL,$values)],Request::POST,false,true);
                
                if($res != '')
                {
                    // create new DOMDocument
                    $html = new DOMDocument('1.0', 'UTF-8');
                    $internalErrors = libxml_use_internal_errors(true);
                    $html->loadHTML($res);
                    libxml_use_internal_errors($internalErrors);
                    
                    $rows = [];
                    
                    foreach($html->getElementsByTagName('tr') as $element)
                    {
                        $td = [];
                        
                        foreach($element->getElementsByTagName('td') as $row)  
                        {
                            $td [] = $row->ownerDocument->saveHTML($row->childNodes[0]);
                        }
                        
                        $rows[] = $td;
                    }
                    
                    if(count($rows) > 1)
                    {
                        $results .= '<table class="console-table"><thead><tr>';
                        
                        for ($i = 1; $i < count($rows[0]); $i++) 
                        {
                            $results .= '<th>' . ucwords(strtolower(str_replace('SURBL - ','',$rows[0][$i]))) . '</th>';
                        }
                        
                        $results .= '</tr></thead><tbody>';
                        
                        for ($i = 1; $i < count($rows); $i++) 
                        {
                            $results .= '<tr>';
                            $row = $rows[$i];
                            
                            if(count($row))
                            {
                                for ($j = 1; $j < count($row); $j++) 
                                {       
                                    $results .= '<td>';
                                    
                                    if($this->app->utils->strings->indexOf($row[$j],'images/g.png') > -1)
                                    {
                                        $results .= str_replace('<img src="images/g.png">','<i class="fa fa-check green"></i>',$row[$j]);
                                    }
                                    else if($this->app->utils->strings->indexOf($row[$j],'images/r.png') > -1)
                                    {
                                        $results .= str_replace('<img src="images/r.png">','<i class="fa fa-close red"></i>',$row[$j]);
                                    }   
                                    else
                                    {
                                        $results .= $row[$j];
                                    }
                                    
                                    $results .= '</td>';
                                }
                            }
                            
                            $results .= '</tr>';
                        }
                        
                        $results .= '</tbody></table>';
                    }
                }
                
                $resultGrabbed = true;
            }

            if($resultGrabbed == true)
            {
                $flag = 'success';
                $message = 'Blacklist check completed !';
            }
            
            # stores the message in the session 
            Page::registerMessage($flag, $message);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'blacklist' => 'true'
        ]);
        
        # set data to the page view
        $this->pageView->set([
            'results' => $results
        ]);
    }

    /**
     * @name extractor
     * @description the extractor action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function extractor() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);
        $result = '';
        
        if(count($data))
        {
            $flag = 'error';
            $message = 'Could not extract sub domains names !';
            
            $text = $this->app->utils->arrays->get($data,'text');
            $type = $this->app->utils->arrays->get($data,'type');
            $unique = $this->app->utils->arrays->get($data,'unique','enabled');
            $ips = [];
            
            if(strlen($text) > 0)
            {
                if(in_array($type,['all-our-ips','all-our-ips-v4','all-our-ips-v6']))
                {
                    $res = ServerVmta::all(ServerVmta::FETCH_ARRAY,['status = ?','Activated']);
                    
                    foreach ($res as $row) 
                    {
                        $ips[] = trim($row['ip']);
                    }
                    
                    $ips = array_unique($ips);
                }
                
                switch ($type) 
                {
                    case 'all-ips':
                    {
                        $matches = [];
                        preg_match_all("/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        $result .= implode(PHP_EOL,$matches[0]);
                    
                        $matches = [];
                        preg_match_all("/((([0-9A-Fa-f]{1,4}:){7}([0-9A-Fa-f]{1,4}|:))|(([0-9A-Fa-f]{1,4}:){6}(:[0-9A-Fa-f]{1,4}|((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){5}(((:[0-9A-Fa-f]{1,4}){1,2})|:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){4}(((:[0-9A-Fa-f]{1,4}){1,3})|((:[0-9A-Fa-f]{1,4})?:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){3}(((:[0-9A-Fa-f]{1,4}){1,4})|((:[0-9A-Fa-f]{1,4}){0,2}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){2}(((:[0-9A-Fa-f]{1,4}){1,5})|((:[0-9A-Fa-f]{1,4}){0,3}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){1}(((:[0-9A-Fa-f]{1,4}){1,6})|((:[0-9A-Fa-f]{1,4}){0,4}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(:(((:[0-9A-Fa-f]{1,4}){1,7})|((:[0-9A-Fa-f]{1,4}){0,5}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:)))(%.+)?/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        $result .= implode(PHP_EOL,$matches[0]);
                        
                        break;
                    }
                    case 'all-ips-v4':
                    {
                        $matches = [];
                        preg_match_all("/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        $result .= implode(PHP_EOL,$matches[0]);
                    
                        break;
                    }
                    case 'all-ips-v6':
                    {
                        $matches = [];
                        preg_match_all("/((([0-9A-Fa-f]{1,4}:){7}([0-9A-Fa-f]{1,4}|:))|(([0-9A-Fa-f]{1,4}:){6}(:[0-9A-Fa-f]{1,4}|((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){5}(((:[0-9A-Fa-f]{1,4}){1,2})|:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){4}(((:[0-9A-Fa-f]{1,4}){1,3})|((:[0-9A-Fa-f]{1,4})?:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){3}(((:[0-9A-Fa-f]{1,4}){1,4})|((:[0-9A-Fa-f]{1,4}){0,2}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){2}(((:[0-9A-Fa-f]{1,4}){1,5})|((:[0-9A-Fa-f]{1,4}){0,3}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){1}(((:[0-9A-Fa-f]{1,4}){1,6})|((:[0-9A-Fa-f]{1,4}){0,4}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(:(((:[0-9A-Fa-f]{1,4}){1,7})|((:[0-9A-Fa-f]{1,4}){0,5}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:)))(%.+)?/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        $result .= implode(PHP_EOL,$matches[0]);
                    
                        break;
                    }
                    case 'all-our-ips':
                    {
                        $matches = [];
                        preg_match_all("/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        $result .= implode(PHP_EOL,$matches[0]);
                    
                        $matches = [];
                        preg_match_all("/((([0-9A-Fa-f]{1,4}:){7}([0-9A-Fa-f]{1,4}|:))|(([0-9A-Fa-f]{1,4}:){6}(:[0-9A-Fa-f]{1,4}|((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){5}(((:[0-9A-Fa-f]{1,4}){1,2})|:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){4}(((:[0-9A-Fa-f]{1,4}){1,3})|((:[0-9A-Fa-f]{1,4})?:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){3}(((:[0-9A-Fa-f]{1,4}){1,4})|((:[0-9A-Fa-f]{1,4}){0,2}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){2}(((:[0-9A-Fa-f]{1,4}){1,5})|((:[0-9A-Fa-f]{1,4}){0,3}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){1}(((:[0-9A-Fa-f]{1,4}){1,6})|((:[0-9A-Fa-f]{1,4}){0,4}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(:(((:[0-9A-Fa-f]{1,4}){1,7})|((:[0-9A-Fa-f]{1,4}){0,5}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:)))(%.+)?/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        if(count($matches[0]))
                        {
                            foreach ($matches[0] as $ip) 
                            {
                                if(in_array(trim($ip),$ips))
                                {
                                    $result .= trim($ip) . PHP_EOL;
                                }
                            }
                        }
                        
                        break;
                    }
                    case 'all-our-ips-v4':
                    {
                        $matches = [];
                        preg_match_all("/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        if(count($matches[0]))
                        {
                            foreach ($matches[0] as $ip) 
                            {
                                if(in_array(trim($ip),$ips))
                                {
                                    $result .= trim($ip) . PHP_EOL;
                                }
                            }
                        }
                    
                        break;
                    }
                    case 'all-our-ips-v6':
                    {
                        $matches = [];
                        preg_match_all("/((([0-9A-Fa-f]{1,4}:){7}([0-9A-Fa-f]{1,4}|:))|(([0-9A-Fa-f]{1,4}:){6}(:[0-9A-Fa-f]{1,4}|((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){5}(((:[0-9A-Fa-f]{1,4}){1,2})|:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3})|:))|(([0-9A-Fa-f]{1,4}:){4}(((:[0-9A-Fa-f]{1,4}){1,3})|((:[0-9A-Fa-f]{1,4})?:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){3}(((:[0-9A-Fa-f]{1,4}){1,4})|((:[0-9A-Fa-f]{1,4}){0,2}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){2}(((:[0-9A-Fa-f]{1,4}){1,5})|((:[0-9A-Fa-f]{1,4}){0,3}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(([0-9A-Fa-f]{1,4}:){1}(((:[0-9A-Fa-f]{1,4}){1,6})|((:[0-9A-Fa-f]{1,4}){0,4}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:))|(:(((:[0-9A-Fa-f]{1,4}){1,7})|((:[0-9A-Fa-f]{1,4}){0,5}:((25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)(\.(25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)){3}))|:)))(%.+)?/",$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        if(count($matches[0]))
                        {
                            foreach ($matches[0] as $ip) 
                            {
                                if(in_array(trim($ip),$ips))
                                {
                                    $result .= trim($ip) . PHP_EOL;
                                }
                            }
                        }
                    
                        break;
                    }
                    case 'all-emails':
                    {
                        $matches = [];
                        preg_match_all('/[a-z0-9_\-\+\.]+@[a-z0-9\-]+\.([a-z]{2,4})(?:\.[a-z]{2})?/i',$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        $result .= implode(PHP_EOL,$matches[0]);
                    
                        break;
                    }
                    case 'all-senders':
                    {
                        $matches = [];
                        preg_match_all('/[a-z0-9_\-\+\.]+@[a-z0-9\-]+\.([a-z]{2,4})(?:\.[a-z]{2})?/i',$text, $matches);
                        
                        if($unique == 'enabled')
                        {
                            $matches[0] = array_unique($matches[0]);
                        }
                        
                        foreach ($matches[0] as $match)
                        {
                            $result .= $this->app->utils->arrays->first(explode('@',$match)) . PHP_EOL;
                        }
                    
                        break;
                    }
                }
                
                $flag = 'success';
                $message = 'Values extracted successfully !';
            }
            
            # stores the message in the session 
            Page::registerMessage($flag, $message);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'extractor' => 'true'
        ]);
        
        # set data to the page view
        $this->pageView->set([
            'result' => $result
        ]);
    }

    /**
     * @name ovhLinks
     * @description the ovhLinks action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function ovhLinks() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);
        $files = $this->app->http->request->retrieve(Request::ALL,Request::FILES);
        $results = '';
        
        if(count($data))
        {
            $flag = 'error';
            $message = 'Internal server error !';
            
            $affiliateNetworkId = intval($this->app->utils->arrays->get($data,'affiliate-network-id',0));
            $offerId = intval($this->app->utils->arrays->get($data,'offer-id',0));
            $domain = $this->app->utils->arrays->get($data,'domain','');
            $region = $this->app->utils->arrays->get($data,'region','');
            $subDomain = $this->app->utils->arrays->get($data,'sub-domain','');
            $bucketName = $this->app->utils->arrays->get($data,'bucket-name','');
            $redirectFileName = $this->app->utils->arrays->get($data,'redirect-file-name','');
            
            if($affiliateNetworkId == 0)
            {
                $message = 'Incorrect affiliate network id !';
            }
            else
            {
                if($offerId == 0)
                {
                    $message = 'Incorrect offer id !';
                }
                else
                {
                    if($domain == null || $domain == '')
                    {
                        $message = 'Incorrect domain !';
                    }
                    else
                    {
                        if($region == null || $region == '')
                        {
                            $message = 'Incorrect region !';
                        }
                        else
                        {
                            if($subDomain == null || $subDomain == '')
                            {
                                $message = 'Incorrect subdomain !';
                            }
                            else
                            {
                                if($redirectFileName == null || $redirectFileName == '')
                                {
                                    $message = 'Incorrect redirect file name !';
                                }
                                else
                                {
                                    # create a tmp directory for emails
                                    $tmpDir = $this->app->utils->strings->randomHex(10);
                                    $this->app->utils->fileSystem->createDir(TRASH_PATH . DS . $tmpDir);
                                    
                                    # prepare images 
                                    $images = [];
                                    
                                    if(count($files) && key_exists('images',$files) && key_exists('name',$files['images']))
                                    {
                                        for ($index = 0; $index < count($files['images']['name']); $index++)
                                        {
                                            $images[] = [
                                                'name' => $files['images']['name'][$index]['image'],
                                                'type' => $files['images']['type'][$index]['image'],
                                                'path' => $files['images']['tmp_name'][$index]['image'],
                                                'error' => $files['images']['error'][$index]['image'],
                                                'size' => $files['images']['size'][$index]['image'],
                                            ];
                                        }
                                    }
                                    
                                    foreach ($images as $image)
                                    {
                                        # start validations 
                                        if(intval($image['error']) > 0)
                                        {
                                            switch (intval($image['error'])) 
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
                                                case UPLOAD_ERR_NO_FILE:
                                                {
                                                    $message = "No file was uploaded";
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
                                            
                                            # stores the message in the session 
                                            Page::registerMessage($flag, $message);
                                            Page::redirect();
                                        }
                                        else
                                        {
                                            $mimeTypes = [
                                                'image/gif',
                                                'image/jpeg',
                                                'image/png',
                                                'application/x-shockwave-flash',
                                                'image/psd',
                                                'image/bmp',
                                                'image/tiff',
                                                'image/jp2',
                                                'image/iff',
                                                'image/xbm',
                                                'image/vnd.wap.wbmp',
                                                'image/xbm',
                                                'image/vnd.microsoft.icon',
                                                'image/webp'
                                            ];
                                            
                                            if(!in_array($image['type'],$mimeTypes) || $image['size'] == 0)
                                            {
                                                $message = 'Unsupported file type : ' . $image['type'];
                                                
                                                # stores the message in the session 
                                                Page::registerMessage($flag, $message);
                                                Page::redirect();
                                            }
                                            else
                                            {
                                                # move the file to the temp directory 
                                                $this->app->utils->fileSystem->moveFileOrDirectory($image['path'],TRASH_PATH . DS . $tmpDir . DS . $image['name']);
                                                $image['path'] = TRASH_PATH . DS . $tmpDir . DS . $image['name'];
                                            }
                                        } 
                                    }
                                    
                                    # check for http protocol
                                    $domain = $this->app->utils->strings->contains($domain,'http') ? $domain : 'http://' . $domain;
                                    
                                    $params = [
                                        'affiliate-network-id' => $affiliateNetworkId,
                                        'offer-id' => $offerId,
                                        'domain' => $domain,
                                        'region' => $region,
                                        'bucket-name' => $bucketName,
                                        'sub-domain' => $subDomain,
                                        'redirect-file-name' => $redirectFileName,
                                        'images' => $images,
                                        'tmp-dir' => $tmpDir
                                    ];
                                    
                                    # call callShortLink api
                                    $result = Api::callShortLink('Tools','createOvhLinks',$params);
                
                                    if(count($result) == 0)
                                    {
                                        $message = 'No response found !';
                                    }
                                    elseif($result['httpStatus'] == 500)
                                    {
                                        $message = $result['message'];
                                    }
                                    else
                                    {
                                        $flag = 'success';
                                        $message = $result['message'];
                                        
                                        $results = '###############  Links Results #####################' . PHP_EOL . PHP_EOL . PHP_EOL;
                                        
                                        foreach ($result['data'] as $key => $row)
                                        {
                                            $results .= ucwords(str_replace('-',' ',$key)) . ' : ' . $row . PHP_EOL . PHP_EOL;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
            
            # stores the message in the session 
            Page::registerMessage($flag, $message);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'ovhlinks' => 'true'
        ]);

        # set data to the page view
        $this->pageView->set([
            'affiliateNetworks' => AffiliateNetwork::all(AffiliateNetwork::FETCH_ARRAY,['status = ?','Activated'],['id','name']), 
            'results' => $results
        ]);
    }
	
	/**
     * @name awss3Links
     * @description the awss3Links action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function awss3Links() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);
        $files = $this->app->http->request->retrieve(Request::ALL,Request::FILES);
        $results = '';
        
        if(count($data))
        {
            $flag = 'error';
            $message = 'Internal server error !';
            
            $awsaccountId = intval($this->app->utils->arrays->get($data,'aws-account-id',0));
            $affiliateNetworkId = intval($this->app->utils->arrays->get($data,'affiliate-network-id',0));
            $offerId = intval($this->app->utils->arrays->get($data,'offer-id',0));
            $domain = $this->app->utils->arrays->get($data,'domain','');
            $region = $this->app->utils->arrays->get($data,'region','');
            $bucketName = $this->app->utils->arrays->get($data,'bucket-name','');
            $redirectFileName = $this->app->utils->arrays->get($data,'redirect-file-name','');
            
            if($awsaccountId == 0 & $affiliateNetworkId == 0)
            {
                $message = 'Incorrect aws account or affiliate network id !';
            }
            else
            {
                if($offerId == 0)
                {
                    $message = 'Incorrect offer id !';
                }
                else
                {
                    if($domain == null || $domain == '')
                    {
                        $message = 'Incorrect domain !';
                    }
                    else
                    {
                        if($region == null || $region == '')
                        {
                            $message = 'Incorrect region !';
                        }
                        else
                        {
							if($redirectFileName == null || $redirectFileName == '')
							{
								$message = 'Incorrect redirect file name !';
							}
							else
							{
								# create a tmp directory for emails
								$tmpDir = $this->app->utils->strings->randomHex(10);
								$this->app->utils->fileSystem->createDir(TRASH_PATH . DS . $tmpDir);
								
								# create html file redirect
								$htmlFileData = "<!DOCTYPE HIML><html lang='en-US'><script>document.location.href='http://$domain/' +window.location.href.split('#')[1];</script></html>";
								$this->app->utils->fileSystem->writeFile(TRASH_PATH . DS . $tmpDir . DS . $redirectFileName . '.html',$htmlFileData);
								
								# prepare images 
								$images = [];
								
								if(count($files) && key_exists('images',$files) && key_exists('name',$files['images']))
								{
									for ($index = 0; $index < count($files['images']['name']); $index++)
									{
										$images[] = [
											'name' => $files['images']['name'][$index]['image'],
											'type' => $files['images']['type'][$index]['image'],
											'path' => $files['images']['tmp_name'][$index]['image'],
											'error' => $files['images']['error'][$index]['image'],
											'size' => $files['images']['size'][$index]['image'],
										];
									}
								}
								
								foreach ($images as $image)
								{
									# start validations 
									if(intval($image['error']) > 0)
									{
										switch (intval($image['error'])) 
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
											case UPLOAD_ERR_NO_FILE:
											{
												$message = "No file was uploaded";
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
										
										# stores the message in the session 
										Page::registerMessage($flag, $message);
										Page::redirect();
									}
									else
									{
										$mimeTypes = [
											'image/gif',
											'image/jpeg',
											'image/png',
											'application/x-shockwave-flash',
											'image/psd',
											'image/bmp',
											'image/tiff',
											'image/jp2',
											'image/iff',
											'image/xbm',
											'image/vnd.wap.wbmp',
											'image/xbm',
											'image/vnd.microsoft.icon',
											'image/webp'
										];
										
										if(!in_array($image['type'],$mimeTypes) || $image['size'] == 0)
										{
											$message = 'Unsupported file type : ' . $image['type'];
											
											# stores the message in the session 
											Page::registerMessage($flag, $message);
											Page::redirect();
										}
										else
										{
											# move the file to the temp directory 
											$this->app->utils->fileSystem->moveFileOrDirectory($image['path'],TRASH_PATH . DS . $tmpDir . DS . $image['name']);
											$image['path'] = TRASH_PATH . DS . $tmpDir . DS . $image['name'];
										}
									} 
								}
								
								# check for http protocol
								$domain = $this->app->utils->strings->contains($domain,'http') ? $domain : 'http://' . $domain;
								
								$params = [
									'aws-account-id' => $awsaccountId,
									'affiliate-network-id' => $affiliateNetworkId,
									'offer-id' => $offerId,
									'domain' => $domain,
									'region' => $region,
									'bucket-name' => $bucketName,
									'redirect-file-name' => $redirectFileName,
									'images' => $images,
									'tmp-dir' => $tmpDir
								];
								
								# call callShortLink api
								$result = Api::callShortLink('Tools','createS3Links',$params);
			
								if(count($result) == 0)
								{
									$message = 'No response found !';
								}
								elseif($result['httpStatus'] == 500)
								{
									$message = $result['message'];
								}
								else
								{
									$flag = 'success';
									$message = $result['message'];
									
									$results = '###############  Links Results #####################' . PHP_EOL . PHP_EOL . PHP_EOL;
									
									foreach ($result['data'] as $key => $row)
									{
										$results .= ucwords(str_replace('-',' ',$key)) . ' : ' . $row . PHP_EOL . PHP_EOL;
									}
								}
							}
                        }
                    }
                }
            }
            
            # stores the message in the session 
            Page::registerMessage($flag, $message);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'awss3links' => 'true'
        ]);

        # set data to the page view
        $this->pageView->set([
            'affiliateNetworks' => AffiliateNetwork::all(AffiliateNetwork::FETCH_ARRAY,['status = ?','Activated'],['id','name']), 
			'awsAccounts' => AwsAccount::all(AwsAccount::FETCH_ARRAY,['status = ?','Activated'],['id','name']),
            'results' => $results
        ]);
    }
	
	/**
     * @name azureLinks
     * @description the azureLinks action
     * @before init
     * @after closeConnections,checkForMessage
     */
    public function azureLinks() 
    { 
        # check for permissions
        $access = Permissions::checkForAuthorization($this->authenticatedUser,__CLASS__,__FUNCTION__);

        if($access == false)
        {
            throw new PageException('Access Denied !',403);
        }
        
        # get post data
        $data = $this->app->http->request->retrieve(Request::ALL,Request::POST);
        $files = $this->app->http->request->retrieve(Request::ALL,Request::FILES);
        $results = '';
        
        if(count($data))
        {
            $flag = 'error';
            $message = 'Internal server error !';
            
            $affiliateNetworkId = intval($this->app->utils->arrays->get($data,'affiliate-network-id',0));
            $offerId = intval($this->app->utils->arrays->get($data,'offer-id',0));
            $domain = $this->app->utils->arrays->get($data,'domain','');
            $containerName = $this->app->utils->arrays->get($data,'container-name','');
            $redirectFileName = $this->app->utils->arrays->get($data,'redirect-file-name','');
            
            if($affiliateNetworkId == 0)
            {
                $message = 'Incorrect affiliate network id !';
            }
            else
            {
                if($offerId == 0)
                {
                    $message = 'Incorrect offer id !';
                }
                else
                {
                    if($domain == null || $domain == '')
                    {
                        $message = 'Incorrect domain !';
                    }
                    else
                    {
                        if($containerName == null || $containerName == '')
                        {
                            $message = 'Incorrect container name !';
                        }
                        else
                        {
							if($redirectFileName == null || $redirectFileName == '')
							{
								$message = 'Incorrect redirect file name !';
							}
							else
							{
								# create a tmp directory for emails
								$tmpDir = $this->app->utils->strings->randomHex(10);
								$this->app->utils->fileSystem->createDir(TRASH_PATH . DS . $tmpDir);
								
								# prepare images 
								$images = [];
								
								if(count($files) && key_exists('images',$files) && key_exists('name',$files['images']))
								{
									for ($index = 0; $index < count($files['images']['name']); $index++)
									{
										$images[] = [
											'name' => $files['images']['name'][$index]['image'],
											'type' => $files['images']['type'][$index]['image'],
											'path' => $files['images']['tmp_name'][$index]['image'],
											'error' => $files['images']['error'][$index]['image'],
											'size' => $files['images']['size'][$index]['image'],
										];
									}
								}
								
								foreach ($images as $image)
								{
									# start validations 
									if(intval($image['error']) > 0)
									{
										switch (intval($image['error'])) 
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
											case UPLOAD_ERR_NO_FILE:
											{
												$message = "No file was uploaded";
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
										
										# stores the message in the session 
										Page::registerMessage($flag, $message);
										Page::redirect();
									}
									else
									{
										$mimeTypes = [
											'image/gif',
											'image/jpeg',
											'image/png',
											'application/x-shockwave-flash',
											'image/psd',
											'image/bmp',
											'image/tiff',
											'image/jp2',
											'image/iff',
											'image/xbm',
											'image/vnd.wap.wbmp',
											'image/xbm',
											'image/vnd.microsoft.icon',
											'image/webp'
										];
										
										if(!in_array($image['type'],$mimeTypes) || $image['size'] == 0)
										{
											$message = 'Unsupported file type : ' . $image['type'];
											
											# stores the message in the session 
											Page::registerMessage($flag, $message);
											Page::redirect();
										}
										else
										{
											# move the file to the temp directory 
											$this->app->utils->fileSystem->moveFileOrDirectory($image['path'],TRASH_PATH . DS . $tmpDir . DS . $image['name']);
											$image['path'] = TRASH_PATH . DS . $tmpDir . DS . $image['name'];
										}
									} 
								}
								
								# check for http protocol
								$domain = $this->app->utils->strings->contains($domain,'http') ? $domain : 'http://' . $domain;
								
								$params = [
									'affiliate-network-id' => $affiliateNetworkId,
									'offer-id' => $offerId,
									'domain' => $domain,
									'container-name' => $containerName,
									'redirect-file-name' => $redirectFileName,
									'images' => $images,
									'tmp-dir' => $tmpDir
								];
								
								# call callShortLink api
								$result = Api::callShortLink('Tools','createAzureLinks',$params);
			
								if(count($result) == 0)
								{
									$message = 'No response found !';
								}
								elseif($result['httpStatus'] == 500)
								{
									$message = $result['message'];
								}
								else
								{
									$flag = 'success';
									$message = $result['message'];
									
									$results = '###############  Links Results #####################' . PHP_EOL . PHP_EOL . PHP_EOL;
									
									foreach ($result['data'] as $key => $row)
									{
										$results .= ucwords(str_replace('-',' ',$key)) . ' : ' . $row . PHP_EOL . PHP_EOL;
									}
								}
							}
                        }
                    }
                }
            }
            
            # stores the message in the session 
            Page::registerMessage($flag, $message);
        }
        
        # set menu status
        $this->masterView->set([
            'tools' => 'true',
            'azurelinks' => 'true'
        ]);

        # set data to the page view
        $this->pageView->set([
            'affiliateNetworks' => AffiliateNetwork::all(AffiliateNetwork::FETCH_ARRAY,['status = ?','Activated'],['id','name']), 
            'results' => $results
        ]);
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


