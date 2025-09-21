<?php
require __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

$server   = 'mqtt';
$port     = 1883;
$clientId = 'php-mqtt-worker';
$username = 'ipinfo'; // ha van user/pass, itt add meg
$password = 'Password123';

$mysqlHost  = 'ab';
$mysqlDb    = 'db_blathy_challenge';
$mysqlTable = 'adatok';
$mysqlUser  = 'user_blathy_challenge';
$mysqlPass  = 'Password123';

$topics = array("blathy/challenge/online","blathy/challenge/level","blathy/challenge/source","blathy/challenge/ip","blathy/challenge/pincode","blathy/challenge/studentid");
$shorttopics = array("online","level","source","ip","pincode","studentid");

$event = array( "source"=>-1, "ip"=>"-", "level"=>0, "pincode"=>"-", "studentid"=>"-", "leveltime"=>0);
$level = 0;


function select($query) {
    global $pdo;
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getStats() {
    //AB statisztika számítás és MQTT-re írás
    global $mqtt, $pdo, $mysqlTable;
    $maxlevel = select("SELECT level AS 'maxlevel' FROM ".$mysqlTable." ORDER BY level DESC LIMIT 1");
    //print_r($maxlevel);

    $l1s = select("SELECT COUNT(level) AS 'l1s' FROM ".$mysqlTable." WHERE level=1");
    $l2s = select("SELECT COUNT(level) AS 'l2s' FROM ".$mysqlTable." WHERE level=2");
    $l3s = select("SELECT COUNT(level) AS 'l3s' FROM ".$mysqlTable." WHERE level=3");
    $l4s = select("SELECT COUNT(level) AS 'l4s' FROM ".$mysqlTable." WHERE level=4");

    $pins = select("SELECT COUNT(DISTINCT pincode) AS 'pins'  FROM ".$mysqlTable." WHERE pincode IS NOT NULL");
    $ips = select("SELECT COUNT(DISTINCT ip) AS 'ips'  FROM ".$mysqlTable." WHERE ip IS NOT NULL");
    $maxsamepins = select("SELECT COUNT(pincode) AS 'maxsamepins'  FROM ".$mysqlTable." WHERE pincode IS NOT NULL GROUP BY pincode ORDER BY COUNT(pincode) DESC LIMIT 1");
    $maxsameips = select("SELECT COUNT(ip) AS 'maxsameips'  FROM ".$mysqlTable." WHERE ip IS NOT NULL GROUP BY ip ORDER BY COUNT(ip) DESC LIMIT 1");
    $checkeds = select("SELECT COUNT(checked) AS checkeds FROM ".$mysqlTable." WHERE checked IS NOT NULL");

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

}

try {
    // MySQL kapcsolat létrehozása
    $pdo = new PDO("mysql:host=$mysqlHost;dbname=$mysqlDb;charset=utf8mb4", $mysqlUser, $mysqlPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "✅ MySQL kapcsolat létrejött\n";

    // MQTT kliens inicializálása
    $connectionSettings = (new ConnectionSettings)
        ->setUsername($username)
        ->setPassword($password)
        ->setKeepAliveInterval(60);

    $mqtt = new MqttClient($server, $port, $clientId);
    $mqtt->connect($connectionSettings, true);

    echo "✅ MQTT kapcsolódva a $server:$port címen\n";

    getStats();

    // Feliratkozás topicokra
    foreach ($topics as $topic) {
        $mqtt->subscribe($topic, function (string $topic, string $message, bool $retained) use ($mqtt, $pdo, $topics, &$level, &$event) {
            if ($retained) {
                echo "📦 [RETAINED] $topic = $message\n";
                if ($topic == $topics[1]) {
                    $level = $message;
                }
            } else {

                /*
                Adott level növekedés hatására gyűjtöm a topic adatokat, majd ha level változás van, AB-be teszem.

                */

                echo "📩 [LIVE] $topic = $message ($level)\n";
                if ($topic == $topics[1]) {  //level
                    if ($message != $level) {
                        //echo "different level\n";

                        if (($level != 0) && ($event["source"] != -1)) {
                            print_r($event);
                            //Az event mehet AB-be!
                            $stmt = $pdo->prepare("INSERT INTO adatok (source, level, pincode, ip, studentid) VALUES (?, ?, ?, ?, ?)");
                            //Kellenének SQL injection védelmek!
                            $stmt->execute([
                                $event["source"],
                                $event["level"], 
                                ($event["pincode"]!="-") ? $event["pincode"] : null, 
                                ($event["ip"]!="-") ? $event["ip"] : null,
                                ($event["studentid"]!="-") ? $event["studentid"] : null
                            ]);

                            //Lehet statisztikát is számítani!
                            getStats();
                            //echo "getStats után\n";
                        }
                        //Tisztalap
                        //1 -> 0 -nál nem hajtódik végre!!!!!!!!!!!!!!! Hibás volt az sql!!!
                        //echo "level change $level -> $message\n";
                        $level = $message;
                        $event = array( "source"=>-1, "ip"=>"-", "level"=>$level, "pincode"=>"-", "studentid"=>"-", "leveltime"=>time());
                        if ($level == 0) {
                            // Máskor nem kell, mert a kütyü nem küldi megint ki a source és ip adatokat!
                            $mqtt->publish("blathy/challenge/source", -1, 0, True);
                            $mqtt->publish("blathy/challenge/ip", "-", 0, True);
                            $mqtt->publish("blathy/challenge/pincode", "-", 0, True);
                            $mqtt->publish("blathy/challenge/studentid", "-", 0, True);
                        }

                    }
                }
                if ($topic == $topics[2]) {  //source
                    $event["source"] = $message;
                }
                if ($topic == $topics[3]) {  //ip
                    $event["ip"] = $message;
                }
                if ($topic == $topics[4]) {  //pincode
                    $event["pincode"] = $message;
                }
                if ($topic == $topics[5]) {  //studentid
                    $event["studentid"] = $message;
                }
            }

        }, 0);
    }

    // Végtelen loop, figyeljük az MQTT-t
//    $mqtt->loop(true);
    $loopStartedAt = microtime(true);
    while (true) {
        /*
        Itt kell lekezelni, ha level>0 és x mp-n belül nem változik, akkor 0-zni kell!!!!

        */
        $mqtt->loopOnce($loopStartedAt);

        $now = time();
        if (($level>0) && ($now - $event["leveltime"] > 30)) {
            echo "⏰ Timeout level ($level) → 0 érték írása!\n";
            $mqtt->publish($topics[1], 0, 0, True);
            // Frissítjük az utolsó időpontot, hogy ne írjon folyamatosan 0-t
            $event["leveltime"]  = time();
        }
        usleep(500_000); // 0.5 s
    }


} catch (Exception $e) {
    echo "❌ Hiba: " . $e->getMessage() . "\n";
    exit(1);
}
