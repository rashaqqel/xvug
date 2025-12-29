<?php
/**
 * @framework       iResponse Framework 
 * @version         1.0
 * @author          Amine Idrissi <contact@iresponse.tech>
 * @date            2019
 * @name            request
 */

# defining the maximum execution time to 1 hour
ini_set('max_execution_time', '3600');

# defining the socket timeout to 1 min
ini_set('default_socket_timeout', '60');

# defining the maximum memory limit 
ini_set('memory_limit', '-1');

# require the helper
require_once '/var/www/scripts/help.php';

# check params count 
if(!isset($argc) || $argc < 5) die('parameters not found !');
$url = base64_decode($argv[1]);
$controller = base64_decode($argv[2]);
$method = base64_decode($argv[3]);
$parameters = json_decode(base64_decode($argv[4]),true);

# check params
if(!filter_var($url,FILTER_VALIDATE_URL)) die(json_encode(['status' => '500' ,'message' => 'invalid api link !']));
if($controller == null || $controller == '') die(json_encode(['status' => '500' ,'message' => 'invalid api controller !']));
if($method == null || $method == '') die(json_encode(['status' => '500' ,'message' => 'invalid api method !']));
if(!is_array($parameters) || count($parameters) == 0) die(json_encode(['status' => '500' ,'message' => 'no parameters found for api request !']));

# execute request
die(sendPostRequest($url,['controller' => $controller,'action' => $method,'parameters' => $parameters]));