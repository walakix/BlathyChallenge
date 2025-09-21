<?php
require_once PROJECT_ROOT_PATH . "/Model/Database.php";
require PROJECT_ROOT_PATH . "../vendor/autoload.php";

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

class DataModel extends Database
{
    public $statusCode = 200;
    public $statusMsg = 'OK';

    public function mqtt_connect() {
        //$server   = 'test.mosquitto.org';
        //$server   = '141.147.47.82';
        $server   = 'mqtt';
        $port     = 1883;
        $clientId = 'rest-api';
        $user = "ipinfo";
        $password = "Password123";
        // Kapcsolódás
        $connectionSettings = (new ConnectionSettings)
            ->setUsername($user)
            ->setPassword($password);
        $mqtt = new MqttClient($server, $port, $clientId);
        // Csatlakozás a szerverhez
        $mqtt->connect($connectionSettings, true);
        return $mqtt;
    }


    public function getall()
    {
        $this->statusCode=200;
        $this->statusMsg='OK';
        return $this->select(DB_MODE_SELECT,"SELECT * FROM ".DB_TABLE." ORDER BY id");
    }

    public function getlast()
    {
        $this->statusCode=200;
        $this->statusMsg='OK';
        return $this->select(DB_MODE_SELECT,"SELECT * FROM ".DB_TABLE." ORDER BY date DESC LIMIT 1");
    }

    public function getstat()
    {
        $this->statusCode=200;
        $this->statusMsg='OK';
        //return $this->select(DB_MODE_SELECT,"SELECT * FROM ".DB_TABLE." ORDER BY datum DESC LIMIT 1");
        //SELECT level FROM `adatok` order by level DESC limit 1;
        $maxlevel = $this->select(DB_MODE_SELECT,"SELECT level AS 'maxlevel' FROM ".DB_TABLE." ORDER BY level DESC LIMIT 1"); 
        //SELECT level, count(level) FROM `adatok` GROUP BY level ORDER BY level
        $l1s = $this->select(DB_MODE_SELECT,"SELECT COUNT(level) AS 'l1s' FROM ".DB_TABLE." WHERE level=1"); 
        $l2s = $this->select(DB_MODE_SELECT,"SELECT COUNT(level) AS 'l2s'  FROM ".DB_TABLE." WHERE level=2");
        $l3s = $this->select(DB_MODE_SELECT,"SELECT COUNT(level) AS 'l3s'  FROM ".DB_TABLE." WHERE level=3");
        $l4s = $this->select(DB_MODE_SELECT,"SELECT COUNT(level) AS 'l4s'  FROM ".DB_TABLE." WHERE level=4");
        //SELECT COUNT(DISTINCT pin) FROM `adatok` where pin is not null;
        $pins = $this->select(DB_MODE_SELECT,"SELECT COUNT(DISTINCT pincode) AS 'pins'  FROM ".DB_TABLE." WHERE pincode IS NOT NULL");
        $ips = $this->select(DB_MODE_SELECT,"SELECT COUNT(DISTINCT ip) AS 'ips'  FROM ".DB_TABLE." WHERE ip IS NOT NULL");
        //SELECT pin, count(pin) FROM `adatok` where pin is not null group by pin order by count(pin) desc;
        $maxsamepins = $this->select(DB_MODE_SELECT,"SELECT COUNT(pincode) AS 'maxsamepins'  FROM ".DB_TABLE." WHERE pincode IS NOT NULL GROUP BY pincode ORDER BY COUNT(pincode) DESC LIMIT 1");
        $maxsameips = $this->select(DB_MODE_SELECT,"SELECT COUNT(ip) AS 'maxsameips'  FROM ".DB_TABLE." WHERE ip IS NOT NULL GROUP BY ip ORDER BY COUNT(ip) DESC LIMIT 1");
        $checkeds = $this->select(DB_MODE_SELECT,"SELECT COUNT(checked) AS checkeds FROM ".DB_TABLE." WHERE checked IS NOT NULL");
        $stats = array(array("maxlevel"=>$maxlevel[0]['maxlevel'], "l1s"=>$l1s[0]['l1s'], "l2s"=>$l2s[0]['l2s'], "l3s"=>$l3s[0]['l3s'], 
            "l4s"=>$l4s[0]['l4s'], "pins"=>$pins[0]['pins'], "ips"=>$ips[0]['ips'], "maxsamepins"=>$maxsamepins[0]['maxsamepins'], 
            "maxsameips"=>$maxsameips[0]['maxsameips'], "checkeds"=>$checkeds[0]['checkeds'] ));

        $mqtt = $this->mqtt_connect();
        $mqtt->publish("blathy/challenge/maxlevel", $maxlevel[0]['maxlevel'], 0, True);
        $mqtt->publish("blathy/challenge/l1s", $l1s[0]['l1s'], 0, True);
        $mqtt->publish("blathy/challenge/l2s", $l2s[0]['l2s'], 0, True);
        $mqtt->publish("blathy/challenge/l3s", $l3s[0]['l3s'], 0, True);
        $mqtt->publish("blathy/challenge/l4s", $l4s[0]['l4s'], 0, True);
        $mqtt->publish("blathy/challenge/pins", $pins[0]['pins'], 0, True);
        $mqtt->publish("blathy/challenge/ips", $ips[0]['ips'], 0, True);
        $mqtt->publish("blathy/challenge/maxsamepins", $maxsamepins[0]['maxsamepins'], 0, True);
        $mqtt->publish("blathy/challenge/maxsameips", $maxsameips[0]['maxsameips'], 0, True);
        $mqtt->publish("blathy/challenge/checkeds", $checkeds[0]['checkeds'], 0, True);
        $mqtt->disconnect();

        return $stats;

    }

    public function getact()
    {
        $this->statusCode=200;
        $this->statusMsg='OK';
    
        // Konfiguráció

        $timeout  = 5; // másodperc
        $topics = array("blathy/challenge/online","blathy/challenge/level","blathy/challenge/source","blathy/challenge/ip","blathy/challenge/pincode","blathy/challenge/studentid");
        $shorttopics = array("online","level","source","ip","pincode","studentid");
        $values = array("-","-","-");

        $mqtt = $this->mqtt_connect();

        $mqttact = array();
        for($i=0;$i<count($topics);$i++) {
            $receivedMessage = false;
            $msg = "-";
            // Feliratkozás a topic-ra
            $t = $topics[$i];
            $mqtt->subscribe($t, function (string $t, string $message, bool $retained) use (&$mqtt, &$receivedMessage, &$msg) {
                $msg = $message;
                $receivedMessage = true;
                // Miután megkaptuk az első üzenetet, lecsatlakozunk
                $mqtt->interrupt();
            }, 0);
            // Feldolgozás - max $timeout ideig vár
            $mqtt->loop(true, true, $timeout);
            if ($receivedMessage) { $values[$i] = $msg; }
            $mqttact[$shorttopics[$i]] = $values[$i];
        }
        // Lezárás
        $mqtt->disconnect();

        //$mqttact = array(array($topic=>$msg)); 
    
        return array($mqttact);
    }



    public function add($data)
    {
        $sql="INSERT INTO ".DB_TABLE." SET ";
        $i=0;
        $missingStr="";
        $par=array();
        foreach($data as $k=>$v) {
            if ($v != "") {
                $kk=htmlspecialchars(strip_tags($k));
                $vv=htmlspecialchars(strip_tags($v));
                if(!in_array($kk, $this->attrs)) { 
                    $missingStr.=$kk." "; 
                }else{
                    if($i>0) {$sql.=", ";}
                    $sql.=$kk.'=:'.$kk;
                    $par[]=array(':'.$kk, $vv);
                    $i++;
                }
            }
        }
        $sql.=', clientip=:'.'clientip';
        $par[]=array(':'.'clientip', $_SERVER['REMOTE_ADDR']);
        echo "<br>sql=" . $sql . "<br>";
        print_r($par);
        //Array ( [0] => Array ( [0] => :forras [1] => 0 ) [1] => Array ( [0] => :level [1] => 1 ) [2] => Array ( [0] => :pin [1] => 6666 ) [3] => Array ( [0] => :clientip [1] => 172.18.0.1 ) )

        if ($i==0) {
            $this->statusCode=204;
            $this->statusMsg='No field in the table';
                //return array('message'=>'Nincs adatfelvétel! Nincs egyetlen megadott mező se az adatbázisban!');
        }
        $r=$this->select(DB_MODE_WRITE,$sql, $par);
        if ($missingStr!="") {
            $this->statusCode=201;
            $this->statusMsg='Missing fields: ' . $missingStr;
                //return array('message'=>'Hibás mezőnevek (Nincs ilyen mező az adatbázisban): '.$missingStr);
        }else{
            $this->statusCode=201;
            $this->statusMsg='OK';
//                return array('message'=>'Adat felvéve!');
        }

    }

}

?>
