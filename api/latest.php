<?php
require_once __DIR__ . '/config.php';

$row = $pdo->query(
    "SELECT
        (SELECT temperature FROM sensor_readings WHERE temperature IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS temperature,
        (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings WHERE temperature IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS temperature_age,
        (SELECT humidity FROM sensor_readings WHERE humidity IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS humidity,
        (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings WHERE humidity IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS humidity_age,
        (SELECT ph FROM sensor_readings WHERE ph IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS ph,
        (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings WHERE ph IS NOT NULL ORDER BY created_at DESC, id DESC LIMIT 1) AS ph_age,
        (SELECT created_at FROM sensor_readings ORDER BY created_at DESC, id DESC LIMIT 1) AS created_at,
        (SELECT TIMESTAMPDIFF(SECOND, created_at, NOW()) FROM sensor_readings ORDER BY created_at DESC, id DESC LIMIT 1) AS age_seconds"
)->fetch();

json_response(array(
    'temperature' => $row['temperature'] !== null ? (float) $row['temperature'] : null,
    'humidity' => $row['humidity'] !== null ? (float) $row['humidity'] : null,
    'ph' => $row['ph'] !== null ? (float) $row['ph'] : null,
    'temperature_age' => $row['temperature_age'] !== null ? (int) $row['temperature_age'] : null,
    'humidity_age' => $row['humidity_age'] !== null ? (int) $row['humidity_age'] : null,
    'ph_age' => $row['ph_age'] !== null ? (int) $row['ph_age'] : null,
    'age_seconds' => $row['age_seconds'] !== null ? (int) $row['age_seconds'] : null,
    'created_at' => $row['created_at'],
));
