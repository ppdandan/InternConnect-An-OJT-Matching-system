<?php
require_once __DIR__.'/../config/config.php';
secureSessionStart();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
$pdo = getDBConnection();
$uid = (int)$_SESSION['user_id'];
$staff = $_SESSION['role'] === 'coordinator';
$id = (int)($_GET['id'] ?? $_GET['student_id'] ?? 0);

function requireAccess($allowed, $code=403) {
    if (!$allowed) {
        http_response_code($code);
        exit('This record is unavailable.');
    }
}
function rows($sql, ...$values) {
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($values);
    return $stmt->fetchAll();
}
function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function detail($title, $fields) {
    global $staff;
    $back = $staff ? 'coordinator-dashboard.php' : 'std_dashboard.php';
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><link rel="stylesheet" href="assets/home.css"><title>'.h($title).' | InternConnect</title><body><header><a href="'.$back.'">← Dashboard</a>InternConnect</header><main><h2>'.h($title).'</h2>';
    foreach ($fields as $label=>$value) {
        echo '<h3>'.h($label).'</h3><p>'.nl2br(h($value ?: 'No details available')).'</p>';
    }
}
