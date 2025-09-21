<?php

require __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

// Konfiguráció
$server   = 'test.mosquitto.org';
$port     = 1883;
$clientId = 'php-mqtt-once-reader';
$topic    = 'chatgpt/test2'; // Itt add meg a topicot
$timeout  = 5; // másodperc

// Kapcsolódás
$connectionSettings = (new ConnectionSettings)
    ->setUsername(null)
    ->setPassword(null);

$mqtt = new MqttClient($server, $port, $clientId);

// Csatlakozás a szerverhez
$mqtt->connect($connectionSettings, true);

// Változó a callback-ből való kilépéshez
$receivedMessage = false;

// Feliratkozás a topic-ra
$mqtt->subscribe($topic, function (string $topic, string $message, bool $retained) use (&$mqtt, &$receivedMessage) {
    echo "[$topic] => $message\n";
    $receivedMessage = true;

    // Miután megkaptuk az első üzenetet, lecsatlakozunk
    $mqtt->interrupt();
}, 0);

// Feldolgozás - max $timeout ideig vár
$mqtt->loop(true, true, $timeout);

if (!$receivedMessage) {
    echo "Nem érkezett üzenet a megadott idő alatt.\n";
}

// Lezárás
$mqtt->disconnect();

?>
