<?php declare(strict_types=1); namespace IR\App\Webservices; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            Tracking.php	
 */

# core 
use IR\Core\Base as Base;
use IR\Core\Application as Application;

# helpers 
use IR\App\Helpers\Page as Page;
use IR\App\Helpers\Api as Api;

# models
use IR\App\Models\Lists\Email as Email;
use IR\App\Models\Lists\SuppressionEmail as SuppressionEmail;

# orm 
use IR\Orm\Sequence as Sequence;
use IR\Orm\Table as Table;

# http 
use IR\Http\RequestParser as RequestParser;

/**
 * @name Tracking
 * @description Tracking WebService
 */
class Tracking extends Base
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
     * @name getLink
     * @description get offer link action
     * @before init
     */
    public function getLink($parameters = []) 
    {
        $agent = $this->app->utils->arrays->get($parameters,'agent');
        $ip = $this->app->utils->strings->trim($this->app->utils->arrays->get($parameters,'ip'));
        $type = $this->app->utils->arrays->get($parameters,'action') == 'cl' ? 'preview' : 'unsub';
        $processId = intval($this->app->utils->arrays->get($parameters,'process-id'));
        $processType = $this->app->utils->arrays->get($parameters,'process-type');
        $userId = intval($this->app->utils->arrays->get($parameters,'user-id'));
        $listId = intval($this->app->utils->arrays->get($parameters,'list-id'));
        $clientId = intval($this->app->utils->arrays->get($parameters,'client-id'));
        $vmtaId = intval($this->app->utils->arrays->get($parameters,'vmta-id'));
        $offerId = intval($this->app->utils->arrays->get($parameters,'offer-id'));
        $checkBots = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_bots_block') == 'true';
        $checkProxies = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_proxies_block') == 'true';
        $checkHosting = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_hosting_block') == 'true';
        $checkOffers = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_offers_block') == 'true';
        $ispId = 0;
        
        # connect to clients database 
        $this->app->database('clients')->connect();
        
        # get data list
        $dataList = $listId > 0 ? $this->app->database('system')->query()->from('lists.data_lists',['table_schema','table_name'])->where('id = ?',$listId)->first() : []; 
        
        # check if already is blacklisted
        if(count($dataList) > 0 && key_exists('table_schema',$dataList) && key_exists('table_name',$dataList) && $clientId > 0)
        {
            $count = $this->app->database('clients')->query()->from("{$dataList['table_schema']}.{$dataList['table_name']}")
            ->where("id = ? AND is_blacklisted = 't'",$clientId)->count();

            if($count > 0)
            {
                Page::printApiResultsThenLogout(405,'bad request !');
            }
        }
        
        # check client agent
        if($agent == null || $agent == '' || !filter_var($ip,FILTER_VALIDATE_IP))
        {
            Page::printApiResults(405,'bad request !');
        }
        
        # get client info
        $info = RequestParser::getInstance()->parse($agent,$ip);
        
        if($info == null || !is_array($info) || count($info) == 0)
        {
            Page::printApiResults(405,'bad request !');
        }
        
        # check for whitelist ip 
        if(!$this->app->utils->strings->contains($this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'tracking' . DS . 'data' . DS . 'whitelist_ips'),$ip,false))
        {
            $blacklisted = false;
            
            # bot check 
            if($checkBots == true && boolval($this->app->utils->arrays->get($info,'is-bot',false)) == true)
            {
                $blacklisted = true;
            }
            # bot hosting 
            else if($checkHosting == true && boolval($this->app->utils->arrays->get($info,'is-hosting',false)) == true)
            {
                $blacklisted = true;
            }
            # bot proxies 
            else if($checkProxies == true && boolval($this->app->utils->arrays->get($info,'is-proxy',false)) == true)
            {
                $blacklisted = true;
            }
            else 
            {
                # isp check
                if($this->app->utils->arrays->get($info,'isp','') != null && $this->app->utils->arrays->get($info,'isp','') != '' && 
                $this->app->utils->strings->contains(strtolower($this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'tracking' . DS . 'data'. DS . 'block_isps_list')),strtolower($this->app->utils->arrays->get($info,'isp','')),false))
                {
                    $blacklisted = true;
                }
                else
                {
                    # ip class check
                    $parts = explode('.',$ip);
                    $class = "{$parts[0]}.{$parts[1]}.{$parts[2]}";
                    $classes = file(ASSETS_PATH . DS . 'tracking' . DS . 'data' . DS . 'block_classes_list');

                    if(is_array($classes) && count($classes))
                    {
                        foreach ($classes as $row)
                        {
                            if($class == $this->app->utils->strings->trim($row))
                            {
                                $blacklisted = true;
                                break;
                            }
                        }
                    }

                    # ip check
                    if($blacklisted == false)
                    {
                        if($this->app->utils->strings->contains($this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'tracking' . DS . 'data' . DS . 'block_ips_list'),$ip,false))
                        {
                            $blacklisted = true;
                        }
                    }
                }
            }
            
            if($blacklisted == true)
            {
                # blacklist email 
                if(count($dataList) && key_exists('table_schema',$dataList) && key_exists('table_name',$dataList))
                {
                    $this->app->database('clients')->execute("UPDATE {$dataList['table_schema']}.{$dataList['table_name']} SET is_blacklisted = 't' WHERE id = $clientId");
                }

                Page::printApiResultsThenLogout(405,'bad request !');
            }
        }
        
        # check for offer 
        if($processId == 0 && $offerId == 0)
        {
            Page::printApiResultsThenLogout(404,'incorrect process or offer !');
        }
        
        if($processId > 0)
        {
            $table  = $processType == 'mt' || $processType == 'md' ? 'mta_processes' : ($processType == 'st' || $processType == 'sd' ? 'smtp_processes' : 'mailboxes_processes');
            $process = $this->app->database('system')->query()->from("production.{$table}",['id','offer_id','isp_id','user_id'])->where('id = ?',$processId)->first();
            
            if(count($process) == 0 && $offerId == 0)
            {
                Page::printApiResultsThenLogout(500,'process unavailable !');
            }
            
            if(count($process))
            {
                $offerId = $offerId == 0 ? intval($process['offer_id']) : $offerId;
                $ispId = intval($process['isp_id']);

                if($offerId == 0)
                {
                    Page::printApiResultsThenLogout(404,'offer not retreived !');
                }
            }
        }
        
        $offer = $this->app->database('system')->query()->from('affiliate.offers',['id','affiliate_network_id','countries'])->where('id = ?',$offerId)->first();
          
        if(count($offer) == 0 || intval($offer['id']) == 0)
        {
            Page::printApiResultsThenLogout(404,'offer not found !');
        }
                            
        # check for country
        if($checkOffers == true)
        {
            $validCountry = false;
            $offerCountries = array_filter(explode(',',strtolower($this->app->utils->arrays->get($offer,'countries',''))));

            if($this->app->utils->arrays->get($info,'country-code') != '')
            {
                foreach ($offerCountries as $offerCountry)
                { 
                    $offerCountry = $offerCountry == 'gb' ? 'uk' : $offerCountry;

                    if(strtolower($this->app->utils->arrays->get($info,'country-code')) == $offerCountry)
                    {
                        $validCountry = true;
                    }
                }
            }

            if($validCountry == false && $type == 'preview')
            {
                Page::printApiResultsThenLogout(404,'offer unavailable for your country ! ');
            }
        }
        
        $link = $this->app->database('system')->query()->from('affiliate.links',['type','value'])->where('offer_id = ? AND type = ?',[$offerId,$type])->first();

        if(count($link) == 0 || !key_exists('value',$link) || $link['value'] == '')
        {
            Page::printApiResultsThenLogout(404,'No link found !');
        }

        # get link value
        $url = $link['value'];
        
        # generate a new action id 
        $table = $type == 'preview' ? 'clicks' : 'unsubscribes';
        $actionId = intval(Sequence::getNextValue('system',$table,'tracking'));

        if($type == 'preview')
        {
            $affiliateNetwork = $this->app->database('system')->query()->from('affiliate.affiliate_networks',['id','api_type','sub_id_one','sub_id_two','sub_id_three'])
            ->where('id = ?',$offer['affiliate_network_id'])->first();
             
            if(count($affiliateNetwork) == 0)
            {
                Page::printApiResultsThenLogout(500,'No affiliate network found !');
            }
            
            $parameters = [];
            $subIndexes = ['sub_id_one','sub_id_two','sub_id_three'];
            
            foreach ($subIndexes as $subIndex)
            {
                $parameter = [];
                $subs = $subs = $affiliateNetwork[$subIndex] != null && $affiliateNetwork[$subIndex] != '' ? explode('|',trim(strval($affiliateNetwork[$subIndex]))) : [];

                if(count($subs))
                {
                    foreach ($subs as $sub) 
                    {
                        switch($sub)
                        {
                            case 'mailer_id' : 
                            {
                                $parameter[] = $userId;
                                break;
                            }
                            case 'process_id' : 
                            {
                                $parameter[] = $processId;
                                break;
                            }
                            case 'isp_id' :
                            {
                                $parameter[] = $ispId;
                                break;
                            }
                            case 'vmta_id' : 
                            {
                                $parameter[] = $vmtaId;
                                break;
                            }
                            case 'list_id' : 
                            {
                                $parameter[] = $listId;
                                break;
                            }
                            case 'email_id' : 
                            {
                                $parameter[] = $clientId;
                                break;
                            }
                        }
                    }
                    
                    if($subIndex == 'sub_id_three')
                    {
                        $parameter[] = $actionId;
                        $parameter[] = $processType;
                    }
                }
                
                $parameters[$subIndex] = implode('_',$parameter);
            }
            
            $subKey = '';

            switch ($affiliateNetwork['api_type']) 
            {
                case 'hasoffers': $subKey = 'aff_sub'; break;
                case 'w4': $subKey = 'sid'; break;
                case 'everflow': $subKey = 'sub'; break;
                case 'hitpath': $subKey = RDS; break;
                case 'pullstat': $subKey = RDS; break;
                case 'geniads': $subKey = 'subid'; break;
                default : $subKey = 's'; break;
            }
            
            if($subKey != RDS)
            {
                $index = 1;
                
                foreach ($parameters as $value)
                {
                    if($this->app->utils->strings->contains($url,"{$subKey}{$index}",false))
                    {
                        $url = $this->app->utils->strings->contains($url,"{$subKey}{$index}=",false) ?
                        str_replace("{$subKey}{$index}=","{$subKey}{$index}={$value}",$url) :
                        str_replace("{$subKey}{$index}","{$subKey}{$index}={$value}",$url);
                    }
                    else
                    {
                        $url .= $this->app->utils->strings->contains($url,'?',false) ? "&{$subKey}{$index}={$value}" : "?{$subKey}{$index}={$value}";
                    }
                    
                    $index++;
                }
            }
            else
            {
                $url = trim(strval($url),strval($subKey));
                
                foreach ($parameters as $value)
                {
                    if($value != null && $value != '')
                    {
                        $url .= RDS . $value;
                    }
                }
            }
        }
        
        Page::printApiResultsThenLogout(200,'Link generated successfully !',['link' => $url,'action_id' => $actionId,'info' => $info]);
    }
    
    /**
     * @name procceed
     * @description proceed tracking action
     * @before init
     */
    public function procceed($parameters = []) 
    { 
        $agent = $this->app->utils->arrays->get($parameters,'agent');
        $ip = $this->app->utils->strings->trim($this->app->utils->arrays->get($parameters,'ip'));
        $actionId = intval($this->app->utils->arrays->get($parameters,'action-id'));
        $action = $this->app->utils->arrays->get($parameters,'action');
        $processId = intval($this->app->utils->arrays->get($parameters,'process-id'));
        $processType = $this->app->utils->arrays->get($parameters,'process-type');
        $userId = intval($this->app->utils->arrays->get($parameters,'user-id'));
        $offerId = intval($this->app->utils->arrays->get($parameters,'offer-id'));
        $vmtaId = intval($this->app->utils->arrays->get($parameters,'vmta-id'));
        $listId = intval($this->app->utils->arrays->get($parameters,'list-id'));
        $clientId = intval($this->app->utils->arrays->get($parameters,'client-id'));
        $info = $this->app->utils->arrays->get($parameters,'info',[]);
        $checkBots = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_bots_block') == 'true';
        $checkProxies = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_proxies_block') == 'true';
        $checkHosting = $this->app->utils->arrays->get($this->app->getSetting('application'),'tracking_hosting_block') == 'true';
        $autoRespondersIds = [];
        $process = [];
        
        # connect to clients database 
        $this->app->database('clients')->connect();
        
        # get data list 
        $dataList = $listId > 0 ? $this->app->database('system')->query()->from('lists.data_lists',['table_schema','table_name'])->where('id = ?',$listId)->first() : []; 
        
        # check client agent
        if($agent == null || $agent == '' || !filter_var($ip,FILTER_VALIDATE_IP))
        {
            Page::printApiResults(405,'bad request !');
        }
        
        # get client info
        $info = !is_array($info) || count($info) == 0 ? RequestParser::getInstance()->parse($agent,$ip) : $info;
        
        if($info == null || !is_array($info) || count($info) == 0)
        {
            Page::printApiResults(405,'bad request !');
        }
        
        # check if already is blacklisted
        if(count($dataList) > 0 && key_exists('table_schema',$dataList) && key_exists('table_name',$dataList) && $clientId > 0)
        {
            $count = $this->app->database('clients')->query()->from("{$dataList['table_schema']}.{$dataList['table_name']}")
            ->where("id = ? AND is_blacklisted = 't'",$clientId)->count();

            if($count > 0)
            {
                Page::printApiResultsThenLogout(405,'bad request !');
            }
        }
        
        # check for whitelist ip 
        if(!$this->app->utils->strings->contains($this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'tracking' . DS . 'data' . DS . 'whitelist_ips'),$ip,false))
        {
            $blacklisted = false;
            
            # bot check 
            if($checkBots == true && boolval($this->app->utils->arrays->get($info,'is-bot',false)) == true)
            {
                $blacklisted = true;
            }
            # bot hosting 
            else if($checkHosting == true && boolval($this->app->utils->arrays->get($info,'is-hosting',false)) == true)
            {
                $blacklisted = true;
            }
            # bot proxies 
            else if($checkProxies == true && boolval($this->app->utils->arrays->get($info,'is-proxy',false)) == true)
            {
                $blacklisted = true;
            }
            else 
            {
                # isp check
                if($this->app->utils->arrays->get($info,'isp','') != null && $this->app->utils->arrays->get($info,'isp','') != '' && 
                $this->app->utils->strings->contains(strtolower($this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'tracking' . DS . 'data'. DS . 'block_isps_list')),strtolower($this->app->utils->arrays->get($info,'isp','')),false))
                {
                    $blacklisted = true;
                }
                else
                {
                    # ip class check
                    $parts = explode('.',$ip);
                    $class = "{$parts[0]}.{$parts[1]}.{$parts[2]}";
                    $classes = file(ASSETS_PATH . DS . 'tracking' . DS . 'data' . DS . 'block_classes_list');

                    if(is_array($classes) && count($classes))
                    {
                        foreach ($classes as $row)
                        {
                            if($class == $this->app->utils->strings->trim($row))
                            {
                                $blacklisted = true;
                                break;
                            }
                        }
                    }

                    # ip check
                    if($blacklisted == false)
                    {
                        if($this->app->utils->strings->contains($this->app->utils->fileSystem->readFile(ASSETS_PATH . DS . 'tracking' . DS . 'data' . DS . 'block_ips_list'),$ip,false))
                        {
                            $blacklisted = true;
                        }
                    }
                }
            }
            
            if($blacklisted == true)
            {
                # blacklist email 
                if(count($dataList) && key_exists('table_schema',$dataList) && key_exists('table_name',$dataList))
                {
                    $this->app->database('clients')->execute("UPDATE {$dataList['table_schema']}.{$dataList['table_name']} SET is_blacklisted = 't' WHERE id = $clientId");
                }

                Page::printApiResultsThenLogout(405,'bad request !');
            }
        }
        
        # check for offer 
        if($processId == 0 && $offerId == 0)
        {
            Page::printApiResultsThenLogout(404,'incorrect process or offer !');
        }
        
        if($processId > 0)
        {
            $table  = $processType == 'mt' || $processType == 'md' ? 'mta_processes' : ($processType == 'st' || $processType == 'sd' ? 'smtp_processes' : 'mailboxes_processes');
            $columns = $table == 'mailboxes_processes' ? ['id','offer_id','isp_id','user_id'] : ['id','offer_id','isp_id','user_id','auto_responders_ids'];
            $process = $this->app->database('system')->query()->from("production.{$table}",$columns)->where('id = ?',$processId)->first();
            
            if(count($process) == 0 && $offerId == 0)
            {
                Page::printApiResultsThenLogout(500,'process unavailable !');
            }
            
            if(count($process))
            {
                $offerId = $offerId == 0 ? intval($process['offer_id']) : $offerId;
                if($table == 'mailboxes_processes') $process['auto_responders_ids'] = [];
                $autoRespondersIds = $process['auto_responders_ids'] != null ? explode(',',$process['auto_responders_ids']) : [];
                
                if($offerId == 0)
                {
                    Page::printApiResultsThenLogout(404,'offer not retreived !');
                }
            }
        }
        
        # get offer
        $offer = $this->app->database('system')->query()->from('affiliate.offers',['id','affiliate_network_id','production_id','verticals_ids'])->where('id = ?',$offerId)->first();
          
        if(count($offer) == 0 || intval($offer['id']) == 0)
        {
            Page::printApiResultsThenLogout(404,'offer not found !');
        }
        
        # get mailer 
        $user = $this->app->database('system')->query()->from('admin.users',['id','first_name','last_name'])->where('production_id = ?',$userId)->first();
        
        if(count($user) == 0)
        {
            Page::printApiResultsThenLogout(500,'No mailer found !');
        }
        
        # prepare tracking object info
        $objectData = [
            'id' => $actionId,
            'process_id' => $processId,
            'process_type' => $processType,
            'user_production_id' => $userId,
            'user_full_name' => $user['first_name'] . ' ' . $user['last_name'],
            'affiliate_network_id' => $offer['affiliate_network_id'],
            'offer_production_id' => $offer['production_id'],
            'list_id' => $listId,
            'client_id' => $clientId,
            'action_time' => date('Y-m-d H:i:s'),
            'agent' => $agent,
            'vmta_id' => ($processType == 'mt' || $processType == 'md' || $processType == 'pt' || $processType == 'pd') ? $vmtaId : '',
            'smtp_user_id' => ($processType == 'st' || $processType == 'sd') ? $vmtaId : '',
            'action_ip' => $ip,
            'isp' => $this->app->utils->arrays->get($info,'isp'),
            'is_bot' => $this->app->utils->arrays->get($info,'is-bot'),
            'is_proxy' => $this->app->utils->arrays->get($info,'is-proxy'),
            'is_hosting' => $this->app->utils->arrays->get($info,'is-hosting'),
            'is_desktop' => $this->app->utils->arrays->get($info,'is-desktop'),
            'is_mobile' => $this->app->utils->arrays->get($info,'is-mobile'),
            'is_tablet' => $this->app->utils->arrays->get($info,'is-tablet'),
            'country_code' => $this->app->utils->arrays->get($info,'country-code'),
            'country' => $this->app->utils->arrays->get($info,'country-name'),
            'region' => $this->app->utils->arrays->get($info,'region-name'),
            'city' => $this->app->utils->arrays->get($info,'city-name'),
            'device_name' => $this->app->utils->arrays->get($info,'device-name'),
            'platform' => $this->app->utils->arrays->get($info,'platform'),
            'browser' => $this->app->utils->arrays->get($info,'browser-name') . ' ' . $this->app->utils->arrays->get($info,'browser-version')
        ];
        
        $actionClass = FW_ABBR . ANS . 'App' . ANS . 'Models' . ANS . 'Actions' . ANS; 
        $actionColumn = '';
        $table = '';
        $autoColumn = '';
        
        switch ($action) 
        {
            case 'op': 
            {
                $actionColumn = 'opens';
                $table = 'opens';
                $actionClass .= 'Open';
                $autoColumn = 'on_open';
                break;
            }
            case 'cl':
            {
                $actionColumn = 'clicks';
                $table = 'clicks';
                $actionClass .= 'Click';
                $autoColumn = 'on_click';
                break;
            }
            case 'oop': 
            {
                $actionColumn = 'optouts';
                $table = 'optouts';
                $actionClass .= 'Optout';
                $autoColumn = 'on_optout';
                break;
            }
            case 'un': 
            {
                $actionColumn = 'unsubs';
                $table = 'unsubscribes';
                $actionClass .= 'Unsubscribe';
                $autoColumn = 'on_unsub';
                break;
            }
        }
        
        # check if action is already executed
        $count = $this->app->database('system')->query()->from("tracking.{$table}")->where('process_id = ? AND list_id = ? AND client_id = ?',[$processId,$listId,$clientId])->count();

        if($count == 0 && $actionColumn != '')
        {
            # insert action
            $object = new $actionClass($objectData);
            $object->insert();
        }
        
        # check if there are any auto responders
        if(count($process) && is_array($autoRespondersIds) && count($autoRespondersIds) && $autoColumn != null && $autoColumn != '')
        {
            $ids = [];
            $autoResponders = $this->app->database('system')->query()->from('production.auto_responders',['id','clients_excluded'])->where("id IN ? AND status = ? AND $autoColumn = 't'",[$autoRespondersIds,'Activated'])->all();
            
            if(count($autoResponders))
            {
                foreach ($autoResponders as $autoResponder)
                {
                    $execludedClients = array_unique(array_filter(array_map(function($value){ return $this->app->utils->strings->trim($value); },explode(',',$autoResponder['clients_excluded']))));
                    
                    if(!in_array("{$listId}_{$clientId}_{$process['id']}",$execludedClients))
                    {
                        $ids[] = intval($autoResponder['id']);
                    }
                }
            }
            
            if(count($ids) > 0)
            {
                $data = [
                    'auto-responders-ids' => $ids,
                    'list-id' => $listId,
                    'client-id' => $clientId,
                    'original-process-id' => $process['id'],
                    'original-process-type' => $processType
                ];

                Api::call('AutoResponders','proceed',$data,true,'',$user['id']);
            }
        }
        
        # update client
        if($listId > 0 && $clientId > 0 && count($dataList) && count($offer))
        {
            # get email object
            $email = new Email(['id' => $clientId]);
            $email->setSchema(strtolower($dataList['table_schema']));
            $email->setTable(strtolower($dataList['table_name']));
            $email->load();
            
            # check email validity
            if($email->getEmail() == null && filter_var($email->getEmail(),FILTER_VALIDATE_EMAIL))
            {
                Page::printApiResultsThenLogout(500,'Email not found !');
            }

            # check if it's a seed email
            if($email->getIsSeed() == 'true' || $email->getIsSeed() == 't' || $email->getIsSeed() == true)
            {
                Page::printApiResultsThenLogout(500,'Email is a seed !');
            }

            # set verticals 
            $oldVericals = intval($email->getVerticals()) > 0 || $this->app->utils->strings->contains(strval($email->getVerticals()),',',false) ? explode(',',strval($email->getVerticals())) : [];
            $offerVerticals = intval($offer['verticals_ids']) > 0 || $this->app->utils->strings->contains($offer['verticals_ids'],',',false) ? explode(',',$offer['verticals_ids']) : [];
            $verticals = array_merge($offerVerticals,$oldVericals);
            $verticals = array_unique($verticals);
            
            $email->setVerticals(implode(',',$verticals));
            $email->setLastActionType($action);
            $email->setLastActionTime(date('Y-m-d H:i:s'));
            $email->setAgent($agent);
            $email->setIp($ip);
            $email->setCountryCode($this->app->utils->arrays->get($info,'country-code'));
            $email->setCountry($this->app->utils->arrays->get($info,'country-name')); 
            $email->setRegion($this->app->utils->arrays->get($info,'region-name'));
            $email->setCity($this->app->utils->arrays->get($info,'city-name'));
            
            # set device type 
            if(boolval($this->app->utils->arrays->get($info,'is-desktop',false)) == true)
            {
                $email->setDeviceType('Computer');
            }
            else if(boolval($this->app->utils->arrays->get($info,'is-mobile',false)) == true)
            {
                $email->setDeviceType('Mobile');
            }
            else if(boolval($this->app->utils->arrays->get($info,'is-tablet',false)) == true)
            {
                $email->setDeviceType('Tablet');
            }
            
            $email->setDeviceName($this->app->utils->arrays->get($info,'device-name'));
            $email->setOs($this->app->utils->arrays->get($info,'platform'));
            $email->setBrowserName($this->app->utils->arrays->get($info,'browser-name'));
            $email->setBrowserVersion($this->app->utils->arrays->get($info,'browser-version'));

            # update client action
            if($action == 'oop')
            {
                # set flag
                $isFresh = 'f';
                $isClean = 'f';
                $isOpener = 'f';
                $isClicker = 'f';
                $isLeader = 'f';
                $isUnsub = 'f';
                $isOptOut = 't';
            }
            else
            {
                if($email->getIsLeader() != 'true' && $email->getIsLeader() != 't' && $email->getIsLeader() != true)
                {
                    if($email->getIsClicker() != 'true' && $email->getIsClicker() != 't' && $email->getIsClicker() != true)
                    {
                        # set flag
                        $isFresh = 'f';
                        $isClean = 'f';
                        $isOpener = 'f';
                        $isClicker = 'f';
                        $isLeader = 'f';
                        $isUnsub = 'f';
                        $isOptOut = 'f';

                        switch ($action) 
                        {
                            case 'op': $isOpener = 't'; break;
                            case 'cl': $isClicker = 't'; break;
                            case 'ld': $isLeader = 't'; break;
                            case 'un': $isUnsub = 't'; break;
                            default : $isClean = 't'; break;
                        }
                    }
                    else
                    {
                        # set flag
                        $isFresh = 'f';
                        $isClean = 'f';
                        $isOpener = 'f';
                        $isClicker = 't';
                        $isLeader = 'f';
                        $isUnsub = 'f';
                        $isOptOut = 'f';
                    }
                }
                else
                {
                    # set flag
                    $isFresh = 'f';
                    $isClean = 'f';
                    $isOpener = 'f';
                    $isClicker = 'f';
                    $isLeader = 't';
                    $isUnsub = 'f';
                    $isOptOut = 'f';
                }
            }

            $email->setIsSeed('f');
            $email->setIsFresh($isFresh);
            $email->setIsClean($isClean);
            $email->setIsOpener($isOpener);
            $email->setIsClicker($isClicker);
            $email->setIsLeader($isLeader);
            $email->setIsUnsub($isUnsub);
            $email->setIsOptout($isOptOut);
            
            # update email record
            $email->update();
            
            # update suppression table in case of unsubscribe
            if($action == 'un')
            {
                $suppressionSchema = 'suppressions';
                $suppressionTable = "sup_list_{$offer['affiliate_network_id']}_{$offer['production_id']}_{$listId}";
                
                if(Table::exists('clients',$suppressionTable,$suppressionSchema))
                {
                    # get and update max id from suppression table
                    $res = $this->app->database('clients')->execute("SELECT MAX(id) AS id FROM {$suppressionSchema}.{$suppressionTable}");
                    
                    if(count($res) && key_exists('id',$res[0]) && intval($res[0]['id']) > 0)
                    {
                        $id = intval($res[0]['id']) + 1;
                        $suppressionSequence = "seq_id_sup_list_{$offer['affiliate_network_id']}_{$offer['production_id']}_{$listId}";
                        $this->app->database('clients')->execute("SELECT setval('{$suppressionSchema}.{$suppressionSequence}',$id,true)");
                    }
                    
                    $suppObject = new SuppressionEmail();
                    $suppObject->setTable($suppressionTable);
                    $suppObject->setEmailMd5($email->getEmailMd5());
                    $suppObject->insert(); 
                }
            }
        }
        
        Page::printApiResultsThenLogout(200,'operation completed !');
    }
    
    /**
     * @name checkEmail
     * @description check email if we have it action
     * @before init
     */
    public function checkEmail($parameters = []) 
    { 
        $email = strval($this->app->utils->arrays->get($parameters,'email'));
        $listId = intval($this->app->utils->arrays->get($parameters,'list-id'));
        $clientId = intval($this->app->utils->arrays->get($parameters,'client-id'));
        
        if(strlen($email) > 0 && $listId > 0 && $clientId > 0)
        {
            $list = $this->app->database('system')->query()->from('lists.data_lists',['table_schema','table_name'])->where('id = ?',$listId)->first();
                                   
            if(count($list) == 0)
            {
                Page::printApiResultsThenLogout(500,'List not found !');
            }
            
            # connect to lists database 
            $this->app->database('clients')->connect();

            # get email object
            $client = new Email(['id' => $clientId]);
            $client->setSchema(strtolower($list['table_schema']));
            $client->setTable(strtolower($list['table_name']));
            $client->load();
            
            if($email != null && $client!= null && $client->getEmailMd5() != null && trim($client->getEmailMd5()) == trim($email))
            {
                Page::printApiResultsThenLogout(200,'Email is correct !');
            }
            else
            {
                Page::printApiResultsThenLogout(500,'Emails does not match !');
            }
        }
        else
        {
            Page::printApiResultsThenLogout(500,'Incorrect parameters !');
        }
    }
}
