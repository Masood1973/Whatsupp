<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    exit();
}

$uid = (int)$_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);

// 1. Auto-save user's timezone into Session & Database
if (!empty($data['timezone'])) {
    $tz = trim($data['timezone']);
    if (in_array($tz, timezone_identifiers_list())) {
        $_SESSION['user_timezone'] = $tz;
        try { $pdo->exec("ALTER TABLE users ADD COLUMN timezone VARCHAR(100) DEFAULT 'Asia/Qatar'"); } catch (Throwable $e) {}
        $pdo->prepare("UPDATE users SET timezone = ? WHERE id = ?")->execute([$tz, $uid]);
    }
}

// 2. Auto-save user's GPS / City Location into Database
if (!empty($data['location'])) {
    $loc = substr(trim($data['location']), 0, 200);
    try { $pdo->exec("ALTER TABLE users ADD COLUMN location VARCHAR(200) DEFAULT NULL"); } catch (Throwable $e) {}
    $pdo->prepare("UPDATE users SET location = ? WHERE id = ?")->execute([$loc, $uid]);
}
echo json_encode(['status' => 'ok']);
