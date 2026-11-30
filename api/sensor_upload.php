<?php
require_once __DIR__ . '/config.php';
require_api_key();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('POST required');
}

$fields = array(
    'temperature' => array(-10, 80),
    'humidity' => array(0, 100),
    'ph' => array(0, 14),
);
$values = array();

foreach ($fields as $name => $range) {
    $value = isset($_POST[$name]) && $_POST[$name] !== ''
        ? filter_var($_POST[$name], FILTER_VALIDATE_FLOAT)
        : false;
    $values[$name] = $value !== false && is_finite((float) $value) &&
        $value >= $range[0] && $value <= $range[1]
        ? (float) $value
        : null;
}

if ($values['temperature'] === null && $values['humidity'] === null && $values['ph'] === null) {
    http_response_code(400);
    exit('No valid sensor values');
}

$insert = $pdo->prepare(
    'INSERT INTO sensor_readings (temperature, humidity, ph) VALUES (?, ?, ?)'
);
$insert->execute(array($values['temperature'], $values['humidity'], $values['ph']));

if (random_int(1, 1000) === 1) {
    $cleanup = $pdo->prepare(
        'DELETE FROM sensor_readings WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)'
    );
    $cleanup->execute();
}

header('Content-Type: text/plain; charset=utf-8');
echo 'OK';
