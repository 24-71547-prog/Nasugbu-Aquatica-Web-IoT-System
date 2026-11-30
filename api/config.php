<?php

date_default_timezone_set('Asia/Manila');

const API_KEY = 'aquatica123';

$hostname = 'localhost';
$username = 'root';
$password = '';
$dbname = 'nasugbu_aquatica';

try {
    $pdo = new PDO(
        "mysql:host={$hostname};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        )
    );
    $pdo->exec("SET time_zone = '+08:00'");
} catch (PDOException $error) {
    http_response_code(500);
    exit('Database connection failed.');
}

function json_response($data, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function require_api_key()
{
    $key = isset($_REQUEST['key']) ? (string) $_REQUEST['key'] : '';
    if ($key === '' || !hash_equals(API_KEY, $key)) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function post_integer($name, $minimum, $maximum)
{
    if (!isset($_POST[$name]) || filter_var($_POST[$name], FILTER_VALIDATE_INT) === false) {
        return null;
    }

    $value = (int) $_POST[$name];
    return ($value >= $minimum && $value <= $maximum) ? $value : null;
}
