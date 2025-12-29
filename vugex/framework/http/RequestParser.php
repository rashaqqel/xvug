<?php declare(strict_types=1); namespace IR\Http; if(!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            RequestParser.php	
 */

# core 
use IR\Core\Application as Application;

/**
 * @name RequestParser
 * @description http request parser class
 */
class RequestParser
{
    /**
     * @name parse
     * @description parse client metadata
     * @access public
     * @return string
     */
    public function parse(string $agent = null,string $ip = null) : array
    {
        $info = [];
        
        # check for user agent
        $this->_checkUserAgent($info,$agent);
        
        # check for client ip info
        $this->_checkIpInfo($info,$ip);
        
        # check for user's platform
        $this->_checkPlatform($info);

        # check for user's platform
        $this->_checkBrowser($info);
        
        # check for user's device
        $this->_checkDevice($info);
        
        return $info;
    }
    
    /**
     * @name _checkUserAgent
     * @description determine the user's agent
     * @access protected
     */
    protected function _checkUserAgent(array &$info,$agent)
    {
        $info['agent'] = $agent == null ? Request::getInstance()->getUserAgent() : $agent;
    }

    /**
     * @name _checkIpInfo
     * @description determine the user's ip info
     * @access protected
     */
    protected function _checkIpInfo(array &$info,$ip)
    {
        $info['ip'] = $ip;

        if($info['ip'] == null || $info['ip'] == '')
        {
            if(!empty(Request::getInstance()->retrieve('HTTP_CLIENT_IP',Request::SERVER)))
            {
                $info['ip'] = Request::getInstance()->retrieve('HTTP_CLIENT_IP',Request::SERVER);
            } 
            else if(!empty(Request::getInstance()->retrieve('HTTP_X_FORWARDED_FOR',Request::SERVER)))
            {
                $info['ip'] = Request::getInstance()->retrieve('HTTP_X_FORWARDED_FOR',Request::SERVER);
            } 
            else 
            {
                $info['ip'] = Request::getInstance()->retrieve('REMOTE_ADDR',Request::SERVER);
            }

            if(filter_var($info['ip'],FILTER_VALIDATE_IP,FILTER_FLAG_IPV6))
            {
                $ipv4 = hexdec(substr($info['ip'],0, 2)). "." . hexdec(substr($info['ip'],2, 2)). "." . hexdec(substr($info['ip'],5, 2)). "." . hexdec(substr($info['ip'],7, 2));
                $info['ip'] = $ipv4;
            }

            if(!filter_var($info['ip'],FILTER_VALIDATE_IP,FILTER_FLAG_IPV4))
            {
                $match = [];

                if(preg_match('/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/',$info['ip'],$match)) 
                {
                    $info['ip'] = count($match) > 0 && filter_var($match[0],FILTER_VALIDATE_IP) ? $match[0] : "";
                }
            }
        }
        
        # prepare api call
        $ipApiKey = Application::getCurrent()->utils->arrays->get(Application::getCurrent()->getSetting('application'),'ip_api_token');
        $url = "https://pro.ip-api.com/json/{$info['ip']}?key={$ipApiKey}&fields=status,country,countryCode,regionName,city,isp,hosting,proxy";
        
        # get api results
        $response = json_decode(Request::getInstance()->curl($url),true);
        
        if(is_array($response) && count($response) && key_exists('status',$response) && $response['status'] == 'success')
        {
            $info['country-code'] = strtolower($response['countryCode']) == 'gb' ? 'UK' : $response['countryCode'];
            $info['country-name'] = $response['country'];
            $info['region-name'] = $response['regionName'];
            $info['city-name'] = $response['city'];
            $info['isp'] = $response['isp'];
            $info['is-proxy'] = $response['proxy'];
            $info['is-hosting'] = $response['hosting'];
        }
        else
        {
            $response = json_decode(Request::getInstance()->curl("https://freegeoip.app/json/{$info['ip']}"),true);
            
            if(is_array($response) && count($response) && key_exists('country_code',$response))
            {
                $info['country-code'] = strtolower($response['country_code']) == 'gb' ? 'UK' : $response['country_code'];
                $info['country-name'] = $response['country_name'];
                $info['region-name'] = $response['region_name'];
                $info['city-name'] = $response['city'];
                $info['isp'] = '';
                $info['is-proxy'] = false;
                $info['is-hosting'] = false;
            }
            else
            {
                $info['country-code'] = 'US';
                $info['country-name'] = 'United States';
                $info['region-name'] = '';
                $info['city-name'] = '';
                $info['isp'] = '';
                $info['is-proxy'] = false;
                $info['is-hosting'] = false;
            }
        }
		
		if(empty($info['country-code']) || $info['country-code'] == '')
		{
			$info['is-bot'] = true;
			$info['is-proxy'] = true;
			$info['is-hosting'] = true;
		}
    }
 
    /**
     * @name _checkPlatform
     * @description determine the user's platform
     * @access protected
     */
    protected function _checkPlatform(array &$info)
    {
        $app = Application::getCurrent();
        
        if($app->utils->strings->contains($info['agent'],'windows',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_WINDOWS;
        } 
        else if($app->utils->strings->contains($info['agent'],'iPad',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_IPAD;
        } 
        else if($app->utils->strings->contains($info['agent'],'iPod',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_IPOD;
        } 
        else if($app->utils->strings->contains($info['agent'],'iPhone',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_IPHONE;
        } 
        else if($app->utils->strings->contains($info['agent'],'mac',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_MAC;
        } 
        else if($app->utils->strings->contains($info['agent'],'android',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_ANDROID;
        } 
        else if($app->utils->strings->contains($info['agent'],'Silk',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_FIRE_OS;
        } 
        else if($app->utils->strings->contains($info['agent'],'linux',false) && $app->utils->strings->contains($info['agent'],'SMART-TV',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_LINUX . '/' . RequestIdentifiers::PLATFORM_SMART_TV;
        } 
        else if($app->utils->strings->contains($info['agent'],'linux',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_LINUX;
        } 
        else if($app->utils->strings->contains($info['agent'],'Nokia',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_NOKIA;
        } 
        else if($app->utils->strings->contains($info['agent'],'BlackBerry',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_BLACKBERRY;
        } 
        else if($app->utils->strings->contains($info['agent'],'FreeBSD',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_FREEBSD;
        } 
        else if($app->utils->strings->contains($info['agent'],'OpenBSD',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_OPENBSD;
        } 
        else if($app->utils->strings->contains($info['agent'],'NetBSD',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_NETBSD;
        } 
        else if($app->utils->strings->contains($info['agent'],'OpenSolaris',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_OPENSOLARIS;
        } 
        else if($app->utils->strings->contains($info['agent'],'SunOS',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_SUNOS;
        } 
        else if($app->utils->strings->contains($info['agent'],'OS/2',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_OS2;
        } 
        else if($app->utils->strings->contains($info['agent'],'BeOS',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_BEOS;
        } 
        else if($app->utils->strings->contains($info['agent'],'win',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_WINDOWS;
        } 
        else if($app->utils->strings->contains($info['agent'],'Playstation',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_PLAYSTATION;
        } 
        else if($app->utils->strings->contains($info['agent'],'Roku',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_ROKU;
        } 
        else if($app->utils->strings->contains($info['agent'],'iOS',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_IPHONE . '/' . RequestIdentifiers::PLATFORM_IPAD;
        } 
        else if($app->utils->strings->contains($info['agent'],'tvOS',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_APPLE_TV;
        } 
        else if($app->utils->strings->contains($info['agent'],'curl',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_TERMINAL;
        }
        else if($app->utils->strings->contains($info['agent'],'CrOS',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_CHROME_OS;
        } 
        else if($app->utils->strings->contains($info['agent'],'okhttp',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_JAVA_ANDROID;
        } 
        else if($app->utils->strings->contains($info['agent'],'PostmanRuntime',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_POSTMAN;
        } 
        else if($app->utils->strings->contains($info['agent'],'Iframely',false))
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_I_FRAME;
        }
        else
        {
            $info['platform'] = RequestIdentifiers::PLATFORM_UNKNOWN;
        }
        
        # get full name 
        $matches = $app->utils->strings->match($info['agent'],'\((.*?)\)');

        if(count($matches))
        {
            $build = explode(';',$matches[0]);
            
            if(count($build))
            {
                $value = $info['platform'] == RequestIdentifiers::PLATFORM_MAC ? $build[1] : $build[0];

                $matches = $app->utils->strings->match($value,'((?:\d+)(?:\.\d*)?)');

                if(count($matches))
                {
                    $info['platform'] .= ' ' . trim($matches[0]);
                }
            }
        }
    }
    
    /**
     * @name _checkBrowser
     * @description determine the user's browser
     * @access protected
     */
    protected function _checkBrowser(array &$info)
    {
        # reset info
        $info['browser-name'] = RequestIdentifiers::BROWSER_UNKNOWN;
        $info['browser-version'] = '';
        $info['is-bot'] = false;
        $info['is-desktop'] = true;
        $info['is-mobile'] = false;
        $info['is-tablet'] = false;
        $results = [];
        $app = Application::getCurrent();
        
        # check for bots first
        if($app->utils->strings->contains($info['agent'],'Wget',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_WGET;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            preg_match("!^Wget/([^ ]+)!i",$info['agent'],$results);
            
            if(count($results))
            {
                $info['browser-version'] = $results[1];
            }
        }
        else if($app->utils->strings->contains($info['agent'],'curl',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_CURL;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = $app->utils->arrays->last($results);
            }
        }
        else if($app->utils->strings->contains($info['agent'],'googlebot',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_GOOGLEBOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexBot',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXBOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexImageResizer',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXIMAGERESIZER_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexCatalog',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXCATALOG_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexNews',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXNEWS_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexMetrika',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXMETRIKA_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexDirect',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXDIRECT_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexWebmaster',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXWEBMASTER_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexFavicons',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXFAVICONS_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexBlogs',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXBLOGS_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexMedia',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXMEDIA_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexVideo',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXVIDEO_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YandexImages',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEXIMAGES_BOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'msnbot',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_MSNBOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        else if($app->utils->strings->contains($info['agent'],'bingbot',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_BINGBOT;
            $info['is-bot'] = true;
            $info['is-desktop'] = false;
            $results = explode(RDS,$info['agent']);
            
            if(count($results) > 1)
            {
                $info['browser-version'] = str_replace(';','',$app->utils->arrays->first(explode(' ',$results[1])));
            }
        }
        
        # check for real browsers
        else if($app->utils->strings->contains($info['agent'],'Chrome',false))
        {
            $aresult = preg_split('/[\/;]+/', stristr($info['agent'],'Chrome'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_CHROME;
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                
                if($app->utils->strings->contains($info['agent'],'Android',false))
                {
                    if($app->utils->strings->contains($info['agent'],'Mobile',false))
                    {
                        $info['is-mobile'] = true;
                        $info['is-desktop'] = false;
                    }
                    else
                    {
                        $info['is-tablet'] = true;
                        $info['is-desktop'] = false;
                    }
                }
            }
        }
        else if(preg_match("/Firefox[\/ \(]([^ ;\)]+)/i", $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_FIREFOX;

            if($app->utils->strings->contains($info['agent'],'Android',false) || $app->utils->strings->contains($info['agent'],'iPhone',false))
            {
                if($app->utils->strings->contains($info['agent'],'Mobile',false) || $app->utils->strings->contains($info['agent'],'Tablet',false))
                {
                    $info['is-mobile'] = true;
                    $info['is-desktop'] = false;
                } 
                else
                {
                    $info['is-tablet'] = true;
                    $info['is-desktop'] = false;
                }
            }
        } 
        else if(preg_match("/Firefox([0-9a-zA-Z\.]+)/i", $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_FIREFOX;
        }
        else if(preg_match("/Firefox$/i", $info['agent'],$results))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_FIREFOX;
        }
        else if(preg_match("/FxiOS[\/ \(]([^ ;\)]+)/i", $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_FIREFOX;
            
            if($app->utils->strings->contains($info['agent'],'Android',false) || $app->utils->strings->contains($info['agent'],'iPhone',false))
            {
                if($app->utils->strings->contains($info['agent'],'Mobile',false) || $app->utils->strings->contains($info['agent'],'Tablet',false))
                {
                    $info['is-mobile'] = true;
                    $info['is-desktop'] = false;
                } 
                else
                {
                    $info['is-tablet'] = true;
                    $info['is-desktop'] = false;
                }
            }
        }
        else if($app->utils->strings->contains($info['agent'],'blackberry',false))
        {
            $aresult = explode('/', stristr($info['agent'],"BlackBerry"));
            $info['browser-name'] = RequestIdentifiers::BROWSER_BLACKBERRY;
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['is-mobile'] = true;
                $info['is-desktop'] = false;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'aol',false))
        {
            $aversion = explode(' ', stristr($info['agent'],'AOL'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_AOL;
            
            if(isset($aversion[1]) && is_string($aresult[1]))
            {
                $info['browser-version'] = preg_replace('/[^0-9\.a-z]/i', '', $aversion[1]);
            }
        }
        
        else if($app->utils->strings->contains($info['agent'],'W3C-checklink',false))
        {
            $aresult = explode('/', stristr($info['agent'],'W3C-checklink'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_W3CVALIDATOR;
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
        } 
        else if($app->utils->strings->contains($info['agent'],'W3C_Validator',false))
        {
            $ua = str_replace("W3C_Validator ", "W3C_Validator/", $info['agent']);
            $aresult = explode('/', stristr($ua, 'W3C_Validator'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_W3CVALIDATOR;
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
        } 
        else if($app->utils->strings->contains($info['agent'],'W3C-mobileOK',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_W3CVALIDATOR;
            $info['is-mobile'] = true;
            $info['is-desktop'] = false;
        }
        else if($app->utils->strings->contains($info['agent'],'slurp',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Slurp'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_SLURP;
            $info['is-bot'] = true;
                
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
        }
        else if($app->utils->strings->contains($info['agent'],'Brave/',false))
        {
            $aResult = explode('/', stristr($info['agent'],'Brave'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_BRAVE;
            
            if(isset($aResult[1]))
            {
                $aversion = explode(' ', $aResult[1]);
                $info['browser-version'] = $aversion[0];
            }
        } 
        else if($app->utils->strings->contains($info['agent'],' Brave ',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_BRAVE;
        }
        else if($app->utils->strings->contains($info['agent'],'Edge/',false) || $app->utils->strings->contains($info['agent'],'Edg/',false) || $app->utils->strings->contains($info['agent'],'EdgA/',false))
        {
            $name = ($app->utils->strings->contains($info['agent'],'Edge/',false) ? 'Edge' : (($app->utils->strings->contains($info['agent'],'Edg/',false) || $app->utils->strings->contains($info['agent'],'EdgA/',false)) ? 'Edg' : false));
            $aresult = explode('/', stristr($info['agent'],$name));
            $info['browser-name'] = RequestIdentifiers::BROWSER_EDGE;
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                
                if($app->utils->strings->contains($info['agent'],'Windows Phone',false) || $app->utils->strings->contains($info['agent'],'Android',false))
                {
                    $info['is-mobile'] = true;
                    $info['is-desktop'] = false;
                }
            }
        }
        else if($app->utils->strings->contains($info['agent'],'Trident/7.0; rv:11.0',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_IE;
            $info['browser-version'] = '11.0';
        }
        else if($app->utils->strings->contains($info['agent'],'microsoft internet explorer',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_IE;
            $info['browser-version'] = '1.0';
            $aresult = stristr($info['agent'],'/');
            
            if(is_string($aresult) && preg_match('/308|425|426|474|0b1/i', $aresult))
            {
                $info['browser-version'] = '1.5';
            }
        }
        else if($app->utils->strings->contains($info['agent'],'msie',false) && !$app->utils->strings->contains($info['agent'],'opera',false))
        {
            if($app->utils->strings->contains($info['agent'],'msnb',false))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_MSN;
                $aresult = explode(' ', stristr(str_replace(';', '; ', $info['agent']), 'MSN'));
                
                if(isset($aresult[1]) && is_string($aresult[1]))
                {
                    $info['browser-version'] = str_replace(array('(', ')', ';'), '', $aresult[1]);
                }
            }
            
            $aresult = explode(' ', stristr(str_replace(';', '; ', $info['agent']), 'msie'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_IE;
                $info['browser-version'] = str_replace(array('(', ')', ';'), '', $aresult[1]);
                
                if($app->utils->strings->contains($info['agent'],'IEMobile',false))
                {
                    $info['browser-name'] = RequestIdentifiers::BROWSER_POCKET_IE;
                    $info['is-mobile'] = true;
                    $info['is-desktop'] = false;
                }
            }
        }
        else if($app->utils->strings->contains($info['agent'],'trident',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_IE;
            $result = explode('rv:', $info['agent']);
            
            if(isset($result[1]))
            {
                $info['browser-version'] = preg_replace('/[^0-9.]+/', '', $result[1]);
                $info['agent'] = str_replace(array("Mozilla", "Gecko"), "MSIE", $info['agent']);
            }
        }
        else if($app->utils->strings->contains($info['agent'],'mspie',false) || $app->utils->strings->contains($info['agent'],'pocket',false))
        {
            $aresult = explode(' ', stristr($info['agent'],'mspie'));
            $info['platform'] = RequestIdentifiers::PLATFORM_WINDOWS_CE;
            $info['browser-name'] = RequestIdentifiers::BROWSER_POCKET_IE;
                
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $info['is-mobile'] = true;
                $info['is-desktop'] = false;

                if($app->utils->strings->contains($info['agent'],'mspie',false))
                {
                    $info['browser-version'] = $aresult[1];
                } 
                else
                {
                    $aversion = explode('/', $info['agent']);
                    
                    if(isset($aversion[1]))
                    {
                        $info['browser-version'] = $aversion[1];
                    }
                }
            }
        }
        else if($app->utils->strings->contains($info['agent'],'opera mini',false))
        {
            $resultant = stristr($info['agent'],'opera mini');
            
            if(preg_match('/\//', $resultant))
            {
                $aresult = explode('/', $resultant);
                
                if(isset($aresult[1]) && is_string($aresult[1]))
                {
                    $aversion = explode(' ', $aresult[1]);
                    $info['browser-version'] = $aversion[0];
                }
            } 
            else
            {
                $aversion = explode(' ', stristr($resultant, 'opera mini'));
                
                if(isset($aversion[1]))
                {
                    $info['browser-version'] = $aversion[1];
                }
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_OPERA_MINI;
            $info['is-mobile'] = true;
            $info['is-desktop'] = false;
        } 
        else if($app->utils->strings->contains($info['agent'],'opera',false))
        {
            $results = [];
            $resultant = stristr($info['agent'],'opera');
            
            if(preg_match('/Version\/(1*.*)$/', $resultant, $results))
            {
                $info['browser-version'] = $results[1];
            } 
            else if(preg_match('/\//', $resultant))
            {
                $aresult = explode('/', str_replace("(", " ", $resultant));
                
                if(isset($aresult[1])  && is_string($aresult[1]))
                {
                    $aversion = explode(' ', $aresult[1]);
                    $info['browser-version'] = $aversion[0];
                }
            } 
            else
            {
                $aversion = explode(' ', stristr($resultant, 'opera'));
                $info['browser-version'] = isset($aversion[1]) ? $aversion[1] : '';
            }
            
            if($app->utils->strings->contains($info['agent'],'Opera Mobi',false))
            {
                $info['is-mobile'] = true;
                $info['is-desktop'] = false;
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_OPERA;
        } 
        else if($app->utils->strings->contains($info['agent'],'OPR',false))
        {
            $resultant = stristr($info['agent'],'OPR');
            
            if(preg_match('/\//', $resultant))
            {
                $aresult = explode('/', str_replace("(", " ", $resultant));
                
                if(isset($aresult[1]) && is_string($aresult[1]))
                {
                    $aversion = explode(' ', $aresult[1]);
                    $info['browser-version'] = $aversion[0];
                }
            }
            
            if($app->utils->strings->contains($info['agent'],'Mobile',false))
            {
                $info['is-mobile'] = true;
                $info['is-desktop'] = false;
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_OPERA;
        }
        else if($app->utils->strings->contains($info['agent'],'webtv',false))
        {
            $aresult = explode('/', stristr($info['agent'],'webtv'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['browser-name'] = RequestIdentifiers::BROWSER_WEBTV;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'NetPositive',false))
        {
            $aresult = explode('/', stristr($info['agent'],'NetPositive'));
            $info['browser-name'] = RequestIdentifiers::BROWSER_NETPOSITIVE;
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = str_replace(array('(', ')', ';'), '', $aversion[0]);
            }
        }
        else if($app->utils->strings->contains($info['agent'],'galeon',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_GALEON;
            $aresult = explode(' ', stristr($info['agent'],'galeon'));
            $aversion = explode('/', $aresult[0]);
            
            if(isset($aversion[1]) && is_string($aresult[1]))
            {
                $info['browser-version'] = $aversion[1];
            }
        }
        else if($app->utils->strings->contains($info['agent'],'Konqueror',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_KONQUEROR;
            $aresult = explode(' ', stristr($info['agent'],'Konqueror'));
            $aversion = explode('/', $aresult[0]);
            
            if(isset($aversion[1]) && is_string($aresult[1]))
            {
                $info['browser-version'] = $aversion[1];
            }
        }
        else if($app->utils->strings->contains($info['agent'],'icab',false))
        {
            $aversion = explode(' ', stristr(str_replace('/', ' ', $info['agent']), 'icab'));
            
            if(isset($aversion[1]) && is_string($aresult[1]))
            {
                $info['browser-version'] = $aversion[1];
                $info['browser-name'] = RequestIdentifiers::BROWSER_ICAB;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'omniweb',false))
        {
            $aresult = explode('/', stristr($info['agent'],'omniweb'));
            $aversion = explode(' ', isset($aresult[1]) && is_string($aresult[1]) ? $aresult[1] : '');
            $info['browser-version'] = $aversion[0];
            $info['browser-name'] = RequestIdentifiers::BROWSER_OMNIWEB;
        }
        else if($app->utils->strings->contains($info['agent'],'Phoenix',false))
        {
            $aversion = explode('/', stristr($info['agent'],'Phoenix'));
            
            if(isset($aversion[1]))
            {
                $info['browser-version'] = $aversion[1];
                $info['browser-name'] = RequestIdentifiers::BROWSER_PHOENIX;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'Firebird',false))
        {
            $aversion = explode('/', stristr($info['agent'],'Firebird'));
            
            if(isset($aversion[1]))
            {
                $info['browser-version'] = $aversion[1];
                $info['browser-name'] = RequestIdentifiers::BROWSER_FIREBIRD;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'Firefox',false) && preg_match('/Navigator\/([^ ]*)/i', $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_NETSCAPE_NAVIGATOR;
        } 
        else if(!$app->utils->strings->contains($info['agent'],'Firefox',false) && preg_match('/Netscape6?\/([^ ]*)/i', $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_NETSCAPE_NAVIGATOR;
        }
        else if($app->utils->strings->contains($info['agent'],'Mozilla',false) && preg_match('/Shiretoko\/([^ ]*)/i', $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_SHIRETOKO;
        }
        else if($app->utils->strings->contains($info['agent'],'Mozilla',false) && preg_match('/IceCat\/([^ ]*)/i', $info['agent'],$results))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_ICECAT;
        }
        else if(preg_match("/Nokia([^\/]+)\/([^ SP]+)/i", $info['agent'],$results))
        {
            $info['browser-version'] = $results[2];
            $info['is-mobile'] = true;
            $info['is-desktop'] = false;
            
            if($app->utils->strings->contains($info['agent'],'Series60',false) || $app->utils->strings->contains($info['agent'],'S60',false))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_NOKIA_S60;
            }
            else
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_NOKIA;
            }
        }
        else if(!$app->utils->strings->contains($info['agent'],'safari',false))
        {
            if(preg_match("/Palemoon[\/ \(]([^ ;\)]+)/i", $info['agent'],$results))
            {
                $info['browser-version'] = $results[1];
                $info['browser-name'] = RequestIdentifiers::BROWSER_PALEMOON;
            } 
            else if(preg_match("/Palemoon([0-9a-zA-Z\.]+)/i", $info['agent'],$results))
            {
                $info['browser-version'] = $results[1];
                $info['browser-name'] = RequestIdentifiers::BROWSER_PALEMOON;
            } 
            else if(preg_match("/Palemoon/i", $info['agent'],$results))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_PALEMOON;
            }
        }
        else if(preg_match('/UC ?Browser\/?([\d\.]+)/', $info['agent'],$results))
        {
            if(isset($results[1]))
            {
                $info['browser-version'] = $results[1];
            }
            
            if($app->utils->strings->contains($info['agent'],'Mobile',false))
            {
                $info['is-mobile'] = true;
                $info['is-desktop'] = false;
            } 
            else
            {
                $info['is-tablet'] = true;
                $info['is-desktop'] = false;
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_UCBROWSER;
        }
        else if($app->utils->strings->contains($info['agent'],'Iceweasel',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Iceweasel'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['browser-name'] = RequestIdentifiers::BROWSER_ICEWEASEL;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'mozilla',false) && preg_match('/rv:[0-9].[0-9][a-b]?/i', $info['agent']) && !$app->utils->strings->contains($info['agent'],'netscape',false))
        {
            $aversion = explode(' ', stristr($info['agent'],'rv:'));
            preg_match('/rv:[0-9].[0-9][a-b]?/i', $info['agent'],$aversion);
            $info['browser-version'] = str_replace('rv:', '', $aversion[0]);
            $info['browser-name'] = RequestIdentifiers::BROWSER_MOZILLA;
        }
        else if($app->utils->strings->contains($info['agent'],'mozilla',false) && preg_match('/rv:[0-9]\.[0-9]/i', $info['agent']) && !$app->utils->strings->contains($info['agent'],'netscape',false))
        {
            $aversion = explode('', stristr($info['agent'],'rv:'));
            $info['browser-version'] = str_replace('rv:', '', $aversion[0]);
            $info['browser-name'] = RequestIdentifiers::BROWSER_MOZILLA;
        } 
        else if($app->utils->strings->contains($info['agent'],'mozilla',false) && preg_match('/mozilla\/([^ ]*)/i', $info['agent'],$results) && !$app->utils->strings->contains($info['agent'],'netscape',false))
        {
            $info['browser-version'] = $results[1];
            $info['browser-name'] = RequestIdentifiers::BROWSER_MOZILLA;
        }
        else if($app->utils->strings->contains($info['agent'],'lynx',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Lynx'));
            $aversion = explode(' ', (isset($aresult[1])  && is_string($aresult[1]) ? $aresult[1] : ''));
            $info['browser-version'] = $aversion[0];
            $info['browser-name'] = RequestIdentifiers::BROWSER_LYNX;
        }
        else if($app->utils->strings->contains($info['agent'],'amaya',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_AMAYA;
            $aresult = explode('/', stristr($info['agent'],'Amaya'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
        }
        else if($app->utils->strings->contains($info['agent'],'Safari',false) && !$app->utils->strings->contains($info['agent'],'iPhone',false)
        && !$app->utils->strings->contains($info['agent'],'iPod',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Version'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            } 
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_SAFARI;
        }
        else if($app->utils->strings->contains($info['agent'],'SamsungBrowser',false))
        {

            $aresult = explode('/', stristr($info['agent'],'SamsungBrowser'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_SAMSUNG;
        }
        else if($app->utils->strings->contains($info['agent'],'Silk',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Silk'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            } 
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_SILK;
        }
        else if($app->utils->strings->contains($info['agent'],'Iframely',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Iframely'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            } 
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_I_FRAME;
        }
        else if($app->utils->strings->contains($info['agent'],'CocoaRestClient',false))
        {
            $aresult = explode('/', stristr($info['agent'],'CocoaRestClient'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            } 
            else
            {
                $info['browser-version'] = RequestIdentifiers::VERSION_UNKNOWN;
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_COCOA;
        }
        else if($app->utils->strings->contains($info['agent'],'iPhone',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_IPHONE;
            $info['is-mobile'] = true;
            $info['is-desktop'] = false;
            
            $aresult = explode('/', stristr($info['agent'],'Version'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
            
            $aresult = explode('/', stristr($info['agent'],'CriOS'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['browser-name'] = RequestIdentifiers::BROWSER_CHROME;
            }
            
            else if(stristr($info['agent'],'FBIOS'))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_FACEBOOK;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'iPod',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_IPOD;
            $info['is-mobile'] = true;
            $info['is-desktop'] = false;
            
            $aresult = explode('/', stristr($info['agent'],'Version'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
            
            $aresult = explode('/', stristr($info['agent'],'CriOS'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['browser-name'] = RequestIdentifiers::BROWSER_CHROME;
            }
            
            else if(stristr($info['agent'],'FBIOS'))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_FACEBOOK;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'iPad',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_IPAD;
            $info['is-tablet'] = true;
            
            $aresult = explode('/', stristr($info['agent'],'Version'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            }
            
            $aresult = explode('/', stristr($info['agent'],'CriOS'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['browser-name'] = RequestIdentifiers::BROWSER_CHROME;
            }
            
            else if(stristr($info['agent'],'FBIOS'))
            {
                $info['browser-name'] = RequestIdentifiers::BROWSER_FACEBOOK;
            }
        }
        else if(stristr($info['agent'],'FacebookExternalHit'))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_FACEBOOK;
            $info['is-bot'] = true;
        }
        else if($app->utils->strings->contains($info['agent'],'Android',false))
        {
            $aresult = explode(' ', stristr($info['agent'],'Android'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
            } 
            
            if($app->utils->strings->contains($info['agent'],'Mobile',false))
            {
                $info['is-mobile'] = true;
                $info['is-desktop'] = false;
            } 
            else
            {
                $info['is-tablet'] = true;
                $info['is-desktop'] = false;
            }
            
            $info['browser-name'] = RequestIdentifiers::BROWSER_ANDROID;
        }
        else if($app->utils->strings->contains($info['agent'],'Vivaldi',false))
        {
            $aresult = explode('/', stristr($info['agent'],'Vivaldi'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];
                $info['browser-name'] = RequestIdentifiers::BROWSER_VIVALDI;
            }
        }
        else if($app->utils->strings->contains($info['agent'],'YaBrowser',false))
        {
            $info['browser-name'] = RequestIdentifiers::BROWSER_YANDEX;
            $aresult = explode('/', stristr($info['agent'],'YaBrowser'));
            
            if(isset($aresult[1]) && is_string($aresult[1]))
            {
                $aversion = explode(' ', $aresult[1]);
                $info['browser-version'] = $aversion[0];

                if($app->utils->strings->contains($info['agent'],'iPad',false))
                {
                    $info['is-tablet'] = true;
                    $info['is-desktop'] = false;
                } 
                elseif($app->utils->strings->contains($info['agent'],'Mobile',false))
                {
                    $info['is-mobile'] = true;
                    $info['is-desktop'] = false;
                } 
                elseif($app->utils->strings->contains($info['agent'],'Android',false))
                {
                    $info['is-tablet'] = true;
                    $info['is-desktop'] = false;
                }
            }
        }
        else if($app->utils->strings->contains($info['agent'],'PlayStation ',false))
        {
            $aresult = explode(' ', stristr($info['agent'],'PlayStation '));
            $info['browser-name'] = RequestIdentifiers::BROWSER_PLAYSTATION;
            
            if(isset($aresult[0]) && is_string($aresult[1]))
            {
                $aversion = explode(')', $aresult[2]);
                $info['browser-version'] = $aversion[0];
                
                if($app->utils->strings->contains($info['agent'],'Portable)',false) || $app->utils->strings->contains($info['agent'],'Vita',false))
                {
                    $info['is-mobile'] = true;
                    $info['is-desktop'] = false;
                }
            }
        }
    }
    
    /**
     * @name _checkDevice
     * @description determine the user's device
     * @access protected
     */
    protected function _checkDevice(array &$info)
    {
        $app = Application::getCurrent();
        $info['device-name'] = RequestIdentifiers::DEVICE_UNKNOWN;
        
        if($info['is-mobile'] == true || $info['is-tablet'] == true)
        {
            $devices = $info['is-mobile'] == true ? RequestIdentifiers::PHONE_DEVICES : RequestIdentifiers::TABLET_DEVICES;

            # check device name 
            foreach ($devices as $name => $regex) 
            {
                $matches = [];
                $match = (bool) preg_match(sprintf('#%s#is', $regex),$info['agent'],$matches);

                if ($match) 
                {
                    $info['device-name'] = $name;
                }
            } 
        }
        else if($info['is-desktop'] == true)
        {
            $info['device-name'] = $app->utils->strings->contains($info['platform'],RequestIdentifiers::PLATFORM_MAC,false) ? 'Mac' : 'PC';
        }
    }
    
    /**
     * @name getInstance
     * @description singleton access to constructor
     * @access public | static
     * @return RequestParser
     */
    public static function getInstance() : RequestParser
    {
        if(self::$_instance == null)
        {
            self::$_instance = new RequestParser();
        }
        
        return self::$_instance;
    }
 
    /**
     * @name __construct
     * @description class constructor
     * @access private
     * @return RequestParser
     */
    private function __construct() {}

    /**
     * @name __clone
     * @description preventing cloning object
     * @access public
     * @return RequestParser
     */
    public function __clone()
    {
        return (self::$_instance != null) ? self::$_instance : new RequestParser();  
    }
    
    /** 
     * @readwrite
     * @access private 
     * @var RequestParser
     */ 
    private static $_instance;
}