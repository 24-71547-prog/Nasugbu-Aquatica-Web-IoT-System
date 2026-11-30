<?php
require_once __DIR__ . '/config.php';

function valid_feed_time($value)
{
    return is_string($value) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value);
}

function schedule_list($pdo)
{
    $rows = $pdo->query(
        'SELECT id, feed_time, is_enabled FROM feeder_schedules ORDER BY feed_time, id'
    )->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['is_enabled'] = (bool) $row['is_enabled'];
        $row['feed_time'] = substr($row['feed_time'], 0, 5);
    }
    return $rows;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    json_response(array('ok' => true, 'schedules' => schedule_list($pdo)));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(array('ok' => false, 'error' => 'GET or POST required'), 405);
}

$action = isset($_POST['action']) ? (string) $_POST['action'] : '';
try {
    if ($action === 'add') {
        $time = isset($_POST['feed_time']) ? (string) $_POST['feed_time'] : '';
        if (!valid_feed_time($time)) {
            json_response(array('ok' => false, 'error' => 'Enter a valid time.'), 400);
        }
        if ((int) $pdo->query('SELECT COUNT(*) FROM feeder_schedules')->fetchColumn() >= 8) {
            json_response(array('ok' => false, 'error' => 'Maximum of 8 alarms reached.'), 409);
        }
        $duplicate = $pdo->prepare('SELECT id FROM feeder_schedules WHERE feed_time = ? LIMIT 1');
        $duplicate->execute(array($time . ':00'));
        if ($duplicate->fetch()) {
            json_response(array('ok' => false, 'error' => 'An alarm already uses that time.'), 409);
        }
        $insert = $pdo->prepare(
            'INSERT INTO feeder_schedules (feed_time) VALUES (?)'
        );
        $insert->execute(array($time . ':00'));
    } elseif ($action === 'toggle') {
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : false;
        if ($id === false || $id < 1) {
            json_response(array('ok' => false, 'error' => 'Invalid alarm id.'), 400);
        }
        $toggle = $pdo->prepare(
            'UPDATE feeder_schedules SET is_enabled = IF(is_enabled = 1, 0, 1) WHERE id = ?'
        );
        $toggle->execute(array($id));
    } elseif ($action === 'delete') {
        $id = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : false;
        if ($id === false || $id < 1) {
            json_response(array('ok' => false, 'error' => 'Invalid alarm id.'), 400);
        }
        $delete = $pdo->prepare('DELETE FROM feeder_schedules WHERE id = ?');
        $delete->execute(array($id));
    } else {
        json_response(array('ok' => false, 'error' => 'Unknown action.'), 400);
    }
} catch (PDOException $error) {
    json_response(array('ok' => false, 'error' => 'Could not update alarms.'), 500);
}

json_response(array('ok' => true, 'schedules' => schedule_list($pdo)));
