<?php
require 'db.php';
require_once 'send_call_push.php';

$uid = (int)($_GET['uid'] ?? 1);
$stmt = $pdo->prepare("SELECT fcm_token FROM users WHERE id = ?");
$stmt->execute([$uid]);
$token = $stmt->fetchColumn();

echo "Token length: " . strlen((string)$token) . "<br><br>";

// send_call_push.php mein curl_exec ka response dekhne ke liye:
$res = sendIncomingCallPush($pdo, $uid, "CalyxChat Test", 999, "voice", 2);
echo "Firebase Result: ";
var_dump($res);
?>
