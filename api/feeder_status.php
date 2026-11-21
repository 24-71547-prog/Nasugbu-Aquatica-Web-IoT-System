<?php
require_once __DIR__ . '/config.php';

$trySensorTable = $pdo->query(
    "SELECT created_at FROM sensor_readings ORDER BY id DESC LIMIT 1"
);
$latestReading = $trySensorTable->fetch();
$online = $latestReading && strtotime($latestReading['created_at']) >= time() - 15;

$pending = $pdo->query("SELECT id FROM feeder_commands WHERE status = 'pending' LIMIT 1")->fetch();
$sent = $pdo->query("SELECT id FROM feeder_commands WHERE status = 'sent' LIMIT 1")->fetch();
$state = $sent ? 'feeding' : ($pending ? 'waiting' : 'idle');

$lastFed = $pdo->query(
    "SELECT done_at, source FROM feeder_commands
     WHERE status = 'done' ORDER BY done_at DESC, id DESC LIMIT 1"
)->fetch();

$next = $pdo->query(
    "SELECT DATE_FORMAT(feed_time, '%H:%i') AS feed_time
     FROM feeder_schedules
     WHERE is_enabled = 1 AND feed_time >= CURTIME()
     ORDER BY feed_time LIMIT 1"
)->fetchColumn();
if (!$next) {
    $next = $pdo->query(
        "SELECT DATE_FORMAT(feed_time, '%H:%i') AS feed_time
         FROM feeder_schedules WHERE is_enabled = 1 ORDER BY feed_time LIMIT 1"
    )->fetchColumn();
}

$history = $pdo->query(
    "SELECT id, source, status, created_at, done_at
     FROM feeder_commands ORDER BY created_at DESC, id DESC LIMIT 5"
)->fetchAll();
foreach ($history as &$row) {
    $row['id'] = (int) $row['id'];
}

json_response(array(
    'online' => (bool) $online,
    'state' => $state,
    'last_fed' => $lastFed ? array(
        'time' => $lastFed['done_at'],
        'source' => $lastFed['source'],
    ) : null,
    'next_feed' => $next ?: null,
    'history' => $history,
));
