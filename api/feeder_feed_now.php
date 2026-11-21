<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(array('ok' => false, 'error' => 'POST required'), 405);
}

$busy = $pdo->query(
    "SELECT id FROM feeder_commands WHERE status IN ('pending', 'sent') LIMIT 1"
)->fetch();
if ($busy) {
    json_response(array('ok' => false, 'error' => 'Feeder is busy'), 409);
}

$insert = $pdo->prepare(
    "INSERT INTO feeder_commands (source, status) VALUES ('manual', 'pending')"
);
$insert->execute();
json_response(array('ok' => true));
