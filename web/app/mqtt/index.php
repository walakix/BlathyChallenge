<?php
require('phpMQTT.php');

$message = '';
$receivedMessage = '';

$messageReceived = false;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $broker = $_POST['broker'] ?? 'localhost';
    $port = intval($_POST['port'] ?? 1883);
    $topic = $_POST['topic'] ?? '';
    $msg = $_POST['message'] ?? '';
    $action = $_POST['action'] ?? '';
    $client_id = 'phpMQTT-web-' . rand();
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $will = [
        "topic"   => $topic,
        "content" => "0",
        "qos"     => 0,
        "retain"  => true // fontos lehet, hogy mások is lássák
    ];    

    $mqtt = new Bluerhinos\phpMQTT($broker, $port, $client_id);

    if ($mqtt->connect(true, NULL, $username, $password)) {
//    if ($mqtt->connect(true, $will, $username, $password)) {  //Hosszú folyamat esetén, ha közben szakad, normál kilépés nélkül is egy idő múlva akkor is 0-ra áll!
        if ($action == 'publish') {
//            $mqtt->publish($topic, $msg, 0);
            $mqtt->publish($topic, $msg, 0, true); //A true retain módban küld adatot, ami azt jelenti hogy ott is marad! A false nem marad ott!
            $message = "Üzenet elküldve a(z) <b>$topic</b> topic-ra: <i>$msg</i>";
        } elseif ($action == 'subscribe') {
            $mqtt->subscribe([$topic => ['qos' => 0, 'function' => 'displayMessage']]);

            $startTime = time();
            while (time() - $startTime < 5 && !$messageReceived) {
                $mqtt->proc();
                usleep(100000); // 100ms szünet
            }   
            $mqtt->close();
        }
    } else {
        $message = "Nem sikerült kapcsolódni a MQTT szerverhez: $broker:$port";
    }
}

// Callback a beérkező üzenethez
function displayMessage($topic, $msg) {
    global $receivedMessage, $messageReceived;
    $receivedMessage = "Fogadott üzenet a <b>$topic</b> topic-ról: <i>$msg</i>";
    $messageReceived = true;
}
?>

<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>PHP MQTT Webclient</title>
</head>
<body>
    <h2>MQTT Webes kliens (PHP)</h2>

    <form method="post">
        <label>Broker címe: <input type="text" name="broker" value="<?= htmlspecialchars($_POST['broker'] ?? 'mqtt') ?>"></label><br><br>
        <label>Port: <input type="number" name="port" value="<?= htmlspecialchars($_POST['port'] ?? 1883) ?>"></label><br><br>
        <label>Felhasználónév: <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? 'ipinfo') ?>"></label><br><br>
        <label>Jelszó: <input type="password" name="password" value="<?= htmlspecialchars($_POST['password'] ?? 'Password123') ?>"></label><br><br>
        <label>Topic: <input type="text" name="topic" value="<?= htmlspecialchars($_POST['topic'] ?? 'blathy/challenge/level') ?>"></label><br><br>
        <label>Üzenet: <input type="text" name="message" value="<?= htmlspecialchars($_POST['message'] ?? '') ?>"></label><br><br>

        <button type="submit" name="action" value="publish">Küldés</button>
        <button type="submit" name="action" value="subscribe">Lekérdezés</button>
    </form>

    <br>
    <?php if (!empty($message)): ?>
        <div style="color: green;"><?= $message ?></div>
    <?php endif; ?>

    <?php if (!empty($receivedMessage)): ?>
        <div style="color: blue;"><?= $receivedMessage ?></div>
    <?php endif; ?>
</body>
</html>
