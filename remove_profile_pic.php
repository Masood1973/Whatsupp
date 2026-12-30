<?php
session_start();
require_once 'db.php'; // Apni database connection file ka naam likhein

if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}

$user_id = (int)$_SESSION['user_id'];

try {
    // 1. Purani file ka naam nikal kar server folder se delete karein (optional, space bachane ke liye)
    $stmt = $pdo->prepare("SELECT profile_pic FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $oldPic = $stmt->fetchColumn();

    if ($oldPic && $oldPic !== 'default_avatar.png' && file_exists($oldPic)) {
        @unlink($oldPic);
    }

    // 2. Database mein profile_pic ko NULL ya default par set karein
    $update = $pdo->prepare("UPDATE users SET profile_pic = NULL WHERE id = ?");
    $update->execute([$user_id]);

    echo 'success';
} catch (Exception $e) {
    echo 'Failed: ' . $e->getMessage();
}
?>
