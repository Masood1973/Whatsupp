<?php
session_start();
require 'db.php';

// 1. Auto-switch request (jab user kisi saved account par tap kare)
if (isset($_GET['uid']) && isset($_GET['token'])) {
    $uid = (int)$_GET['uid'];
    $token = $_GET['token'];
    $expected = hash_hmac('sha256', 'lc_acc_' . $uid, 'LeafChat_MultiAcc_Secret_2026');

    if ($uid > 0 && hash_equals($expected, $token)) {
        $st = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
        $st->execute([$uid]);
        if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['user_name'] = $u['name'];
            header("Location: index.php");
            exit();
        }
    }
    header("Location: login.php");
    exit();
}

// 2. Current logged-in user ki details JSON mein return karein (localStorage sync ke liye)
if (isset($_GET['get_current']) && isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    $uid = (int)$_SESSION['user_id'];
    $st = $pdo->prepare("SELECT id, name, phone, username, profile_pic FROM users WHERE id = ?");
    $st->execute([$uid]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if ($u) {
        $u['token'] = hash_hmac('sha256', 'lc_acc_' . $uid, 'LeafChat_MultiAcc_Secret_2026');
        echo json_encode($u);
    } else {
        echo json_encode(null);
    }
    exit();
}
header("Location: index.php");
exit();
