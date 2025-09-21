<?php
require __DIR__ . "/inc/bootstrap.php";
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

//echo __DIR__.'<br>';
//echo "REQUEST_URI: ".$_SERVER['REQUEST_URI'] . " * uri: ". $uri . ' * path: ' . substr(strtoupper($uri), 0,  13)."\n";

$auri = explode( '/', $uri );
//print_r($auri);
//echo "Link OK!<br>";

$apikey='A!89e#zu2.lS:56';
$headers = getallheaders();
//print_r($headers);
if (array_key_exists('Apikey', $headers)) {
    $getapikey=trim($headers['Apikey']);
} else {
    $getapikey = "";
}

$availablecmds=array("getall","getlast","getstat","add","getact"); //,"getone","writeone","deleteone", "deleteall", "updateone");

//if(substr($uri, 0,  13) == "/AB/api/v0.1/") {
switch (substr($uri, 0,  13)) {
    case "/BC/api/v0.1/":

        $cmd=$auri[4];
        if (count($auri) == 6) {
            $par=$auri[5];
        } else {
            $par="";
        }

        //echo "APIKey: $apikey / MD5: " .md5($apikey)." / getapikey: ". $getapikey.' / cmd: '. $cmd. ' / par: '.$par.' / api'.(1== 0)."\n";
        if (strtoupper($_SERVER["REQUEST_METHOD"])=='OPTIONS') {
            //Ilyenkor nem jön Apikey!!!!
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Headers: Content-Type, content-type, Apikey, apikey');
            header('Access-Control-Allow-Methods: OPTIONS, GET, POST, PUT, DELETE');
            header('HTTP/1.1 200 OK');
            return;
        }
        if (in_array($cmd, $availablecmds)) {
            //echo "OK";
            $Api = new DataController();
            $Api->{$cmd}($par);
        }else{
            header("HTTP/1.1 404 Not Found");
        }
        break;
    case "/BC/api/v0.2/":
        $cmd=$auri[4];
        $par=$auri[5];
        //echo "APIKey: $apikey / MD5: " .md5($apikey)." / getapikey: ". $getapikey.' / cmd: '. $cmd. ' / par: '.$par.' / api'.(1== 0)."\n";
        if (strtoupper($_SERVER["REQUEST_METHOD"])=='OPTIONS') {
            //Ilyenkor nem jön Apikey!!!!
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Headers: Content-Type, content-type, Apikey, apikey');
            header('Access-Control-Allow-Methods: OPTIONS, GET, POST, PUT, DELETE');
            header('HTTP/1.1 200 OK');
            return;
        }
        if ((md5($apikey) === $getapikey) && (in_array($cmd, $availablecmds))) {
            $Api = new DataController();
            $Api->{$cmd}($par);
        }else{
            header("HTTP/1.1 404 Not found");
        }
        break;
    default:
        header("HTTP/1.1 404 Not Found");
        break;
}



?>
