<?php
require_once __DIR__ . '/config.php';

$row = $pdo->query(
    'SELECT temperature, humidity, created_at FROM sensor_readings ORDER BY id DESC LIMIT 1'
)->fetch();

json_response(array(
    'temperature' => $row ? (float) $row['temperature'] : null,
    'humidity' => $row ? (float) $row['humidity'] : null,
    'updated_at' => $row ? $row['created_at'] : null,
));
