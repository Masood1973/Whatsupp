<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $sender_id = $_SESSION['user_id'];
    $receiver_id = (int)$_POST['receiver_id'];
    $caption = trim($_POST['caption'] ?? '');

    if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $file_tmp = $_FILES['media_file']['tmp_name'];
        $original_name = basename($_FILES['media_file']['name']);
        $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

        $allowed_images = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $allowed_docs = ['pdf', 'doc', 'docx', 'txt', 'zip'];
        $allowed_all = array_merge($allowed_images, $allowed_docs);

        if (in_array($ext, $allowed_all)) {
            $new_filename = uniqid('wa_', true) . '.' . $ext;
            $destination = $upload_dir . $new_filename;

            if (move_uploaded_file($file_tmp, $destination)) {
                $media_type = in_array($ext, $allowed_images) ? 'image' : 'document';
                $msg_text = !empty($caption) ? $caption : $original_name;

                $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, media_path, media_type) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$sender_id, $receiver_id, $msg_text, $destination, $media_type]);
            }
        }
    }
    header("Location: index.php?chat_with=" . $receiver_id);
    exit;
}
?>
