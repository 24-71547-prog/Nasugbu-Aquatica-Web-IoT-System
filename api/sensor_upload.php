<?php
require_once __DIR__ . '/config.php';
require_api_key();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(array('ok' => false, 'error' => 'POST required'), 405);
}

$payload = array();
$contentType = isset($_SERVER['CONTENT_TYPE']) ? (string) $_SERVER['CONTENT_TYPE'] : '';
if (stripos($contentType, 'application/json') !== false) {
    $payload = json_decode(file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        $payload = array();
    }
} else {
    $payload = $_POST;
}

$temperature = isset($payload['temperature']) ? filter_var($payload['temperature'], FILTER_VALIDATE_FLOAT) :
    (isset($payload['temp']) ? filter_var($payload['temp'], FILTER_VALIDATE_FLOAT) : false);
$humidity = isset($payload['humidity']) ? filter_var($payload['humidity'], FILTER_VALIDATE_FLOAT) :
    (isset($payload['hum']) ? filter_var($payload['hum'], FILTER_VALIDATE_FLOAT) : false);

if ($temperature === false || $humidity === false) {
    json_response(array('ok' => false, 'error' => 'temperature and humidity are required'), 400);
}

$insert = $pdo->prepare(
    'INSERT INTO sensor_readings (temperature, humidity) VALUES (?, ?)'
);
$insert->execute(array((float) $temperature, (float) $humidity));

json_response(array('ok' => true));
