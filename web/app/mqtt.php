<?php

require __DIR__ . '/vendor/autoload.php';

use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;

// MQTT szerver adatai
$server   = 'localhost'; // nyilvános MQTT broker tesztelésre
$port     = 1883;
$clientId = 'php-mqtt-client-' . rand(1000, 9999);

// Kapcsolati beállítások
$connectionSettings = (new ConnectionSettings)
    ->setUsername(null)
    ->setPassword(null)
    ->setKeepAliveInterval(60);

// MQTT kapcsolat létrehozása és üzenetküldés
$mqtt = new MqttClient($server, $port, $clientId);
$mqtt->connect($connectionSettings, true);
$mqtt->publish('blathy/challenge/level', 'Maraggyámeg', 0, True);
$mqtt->disconnect();

echo "MQTT üzenet elküldve a 'chatgpt/test' topicra.";

?>
