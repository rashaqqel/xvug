<?php declare(strict_types=1); namespace IR\App\Webservices; if (!defined('IR_START')) exit('<pre>No direct script access allowed</pre>');
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            Affiliate.php	
 */

# core 
use IR\Core\Base as Base;
use IR\Core\Application as Application;

# helpers 
use IR\App\Helpers\Authentication as Authentication;
use IR\App\Helpers\Permissions as Permissions;
use IR\App\Helpers\Page as Page;
use IR\App\Helpers\Api as Api;

# models
use IR\App\Models\Affiliate\Offer as Offer;
use IR\App\Models\Affiliate\Suppression as Suppression;
use IR\App\Models\Lists\DataList as DataList;
use IR\App\Models\Admin\Isp as Isp;

/**
 * @name Affiliate
 * @description Affiliate WebService
 */
class Affiliate extends Base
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
     * @name getOffers
     * @description get affiliate network offers action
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
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','suppression');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $affiliateNetworkIds = $this->app->utils->arrays->get($parameters,'affiliate-network-ids',[]);

        if(is_array($affiliateNetworkIds) && count($affiliateNetworkIds) > 0)
        {
            $offers = Offer::all(Offer::FETCH_ARRAY,['affiliate_network_id IN ?',[$affiliateNetworkIds]],['id','name','production_id','affiliate_network_name']);

            if(count($offers) == 0)
            {
                Page::printApiResults(500,'Offers not found !');
            }

            Page::printApiResults(200,'',['offers' => $offers]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect affiliate network id !');
        }
    }

    /**
     * @name getOffersDetails
     * @description get affiliate network offers details action
     * @before init
     */
    public function getOffersDetails($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','main');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $offerIds = $this->app->utils->arrays->get($parameters,'offers-ids',[]);

        if(is_array($offerIds) && count($offerIds) > 0)
        {
            $offers = Offer::all(Offer::FETCH_ARRAY,['id IN ?',[$offerIds]],['id','name','description','rules']);
            
            if(count($offers) == 0)
            {
                Page::printApiResults(500,'No offers found !');
            }
            
            $table = "<table class='table table-bordered table-striped table-condensed'>";
            $table .= "<thead><tr>";
            $table .= "<th>Id</th><th style='width: 15%;'>Name</th><th style='width: 35%;'>Description</th><th>Rules</th>";
            $table .= "</tr></thead>";
            $table .= "<tbody>";
            
            foreach ($offers as $offer)
            {
                $table .= "<tr>";
                $table .= "<td>{$offer['id']}</td>";
                $table .= "<td>{$offer['name']}</td>";
                $table .= "<td>" . str_replace(["\r\n","\r","\n"],'<br/>',base64_decode($offer['description'])) . "</td>";
                $table .= "<td>" . str_replace(["\r\n","\r","\n"],'<br/>',base64_decode($offer['rules'])) . "</td>";
                $table .= "</tr>";
                
            }
            
            $table .= "</tbody></table>";
            
            Page::printApiResults(200,'',['details' => $table]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect offers ids !');
        }
    }
    
    /**
     * @name startSuppression
     * @description start suppression action
     * @before init
     */
    public function startSuppression($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','suppression');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $username = Authentication::getAuthenticatedUser()->getEmail();
		
        $offerIds = $this->app->utils->arrays->get($parameters,'offers',[]);

        if(!is_array($offerIds) || count($offerIds) == 0)
        {
            Page::printApiResults(500,'Please provide at least one offer !');
        }
        
        $listsIds = $this->app->utils->arrays->get($parameters,'lists',[]);

        if(!is_array($listsIds) || count($listsIds) == 0)
        {
            Page::printApiResults(500,'Please provide at least one list !');
        }
        
        $ispsIds = $this->app->utils->arrays->get($parameters,'isps',[]);

        if(!is_array($ispsIds) || count($ispsIds) == 0)
        {
            Page::printApiResults(500,'Please provide at least one isp !');
        }

        foreach ($offerIds as $offerId)
        {
            $offer = Offer::first(Offer::FETCH_ARRAY,['id = ?',[$offerId]],['production_id','affiliate_network_id','affiliate_network_name','name']);
            
            if(count($offer))
            { 
                $supp = Suppression::first(Suppression::FETCH_ARRAY,['offer_id = ? AND status = ?',[$offerId,'In Progress']],['id']);

                if(count($supp) == 0)
                {
                    # create a process object
                    $process = new Suppression();
                    $process->setStatus('In Progress');
                    $process->setAffiliateNetworkId($offer['affiliate_network_id']);
                    $process->setAffiliateNetworkName($offer['affiliate_network_name']);
                    $process->setOfferId($offerId);
                    $process->setOfferName('( ' . $offer['production_id'] . ' ) ' . $offer['name']);
                    $process->setListsIds(implode(',',$listsIds));
                    $process->setIspsIds(implode(',',$ispsIds));
                    $process->setProgress('0%');
                    $process->setCreatedBy($username);
                    $process->setEmailsFound('0');
                    $process->setStartTime(date('Y-m-d H:i:s'));    
                    $process->setFinishTime(null);    

                    # call affiliate api
                    Api::callAffiliate('Affiliate','startSuppression',['process-id' => $process->insert()],true);
                }
                else
                {
                    Page::printApiResults(500,"Offer  : {$offer['name']} has already a running suppression with id : {$supp['id']} !");
                }
            }
            else
            {
                Page::printApiResults(500,"Offer with Id : {$offerId} does not exists !");
            }
        }
        
        Page::printApiResults(200,'Suppression process(es) started');
    }
    
    /**
     * @name getSupressionDetails
     * @description get suppression details action
     * @before init
     */
    public function getSupressionDetails($parameters = [])
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','suppression');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $processesId = $this->app->utils->arrays->get($parameters,'processes-id',0);

        if($processesId > 0)
        {
            $process = Suppression::first(Suppression::FETCH_ARRAY,['id = ?',$processesId],['id','details']);
            
            if(count($process) == 0)
            {
                Page::printApiResults(500,'No processes found !');
            }
            
            if($process['details'] == null || $process['details'] == '')
            {
                Page::printApiResults(500,'No details found !');
            }
            
            $json = json_decode($process['details'],true);
            
            $table = "<table class='table table-bordered table-striped table-condensed'>";
            $table .= "<thead><tr>";
            $table .= "<th>Affiliate Network</th><th>Offer</th><th>Status</th><th>Emails Found</th>";
            $table .= "</tr></thead>";
            $table .= "<tbody>";
            
            foreach ($json as $row)
            {
                $table .= "<tr>";
                $table .= "<td>{$row['affiliate-netwrok']}</td>";
                $table .= "<td>{$row['offer-name']}</td>";
                $table .= "<td>{$row['suppression-status']}</td>";
                $table .= "<td>{$row['emails-found']}</td>";
                $table .= "</tr>";
            }
            
            $table .= "</tbody></table>";
            
            Page::printApiResults(200,'',['details' => $table]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect processes ids !');
        }
    }
    
    /**
     * @name stopSupressionProcesses
     * @description stop suppression processes action
     * @before init
     */
    public function stopSupressionProcesses($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }

        # check users roles 
        Authentication::checkUserRoles();
        
        # check for permissions
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','suppression');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }
        
        $processesIds = $this->app->utils->arrays->get($parameters,'processes-ids',[]);

        if(!is_array($processesIds) || count($processesIds) == 0)
        {
            Page::printApiResults(500,'No processes found !');
        }
        
        # call affiliate api
        $result = Api::callAffiliate('Affiliate','stopSupressionProcesses',['processes-ids' => $processesIds]);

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
     * @name getSuppressionProcessLists
     * @description getSuppressionProcessLists action
     * @before init
     */
    public function getSuppressionProcessLists($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','suppression');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $id = intval($this->app->utils->arrays->get($parameters,'id'));
           
        if($id > 0)
        {
            $process = Suppression::first(Suppression::FETCH_ARRAY,['id = ?',$id],['id','lists_ids']);
            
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
                $table .= "<tr><td>";

                foreach (explode(',',$process['lists_ids']) as $listId) 
                {
                    if(key_exists($listId,$datalists))
                    {
                        $table .= "{$datalists[$listId]} <br/>";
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
     * @name getSuppressionProcessIsps
     * @description getSuppressionProcessIsps action
     * @before init
     */
    public function getSuppressionProcessIsps($parameters = []) 
    { 
        # check for authentication
        if(!Authentication::isUserAuthenticated())
        {
            Page::printApiResults(401,'Only logged-in access allowed !');
        }
        
        # check users roles 
        Authentication::checkUserRoles();
        
        $access = Permissions::checkForAuthorization(Authentication::getAuthenticatedUser(),'Offers','suppression');

        if($access == false)
        {
            Page::printApiResults(403,'Access Denied !');
        }

        $id = intval($this->app->utils->arrays->get($parameters,'id'));
           
        if($id > 0)
        {
            $process = Suppression::first(Suppression::FETCH_ARRAY,['id = ?',$id],['id','isps_ids']);
            
            if(count($process) == 0)
            {
                Page::printApiResults(500,'No process found !');
            }
            
            $ispsList = [];
            $res = Isp::all(Isp::FETCH_ARRAY,['status = ?','Activated'],['id','name']);
            
            foreach ($res as $row) 
            {
                $ispsList[$row['id']] = $row['name'];
            }
            
            $table = "<table class='table table-bordered table-striped table-condensed'>";
            $table .= "<thead><tr>";
            $table .= "<td>IspS Lists</td>";
            $table .= "</tr></thead>";
            $table .= "<tbody>";
            
            if(count($process))
            {
                $table .= "<tr><td>";

                foreach (explode(',',$process['isps_ids']) as $ispId) 
                {
                    if(key_exists($ispId,$ispsList))
                    {
                        $table .= "{$ispsList[$ispId]} <br/>";
                    }
                }

                $table = rtrim($table,'<br/>');
                $table .= "</td>";
                $table .= "</tr>";
            }
            
            $table .= "</tbody></table>";
            Page::printApiResults(200,'',['isps' => $table]);
        }
        else
        {
            Page::printApiResults(500,'Incorrect process id !');
        }
    }
}
