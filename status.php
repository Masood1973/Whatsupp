<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Post a new 24-hour status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['post_status'])) {
    $content = trim($_POST['content']);
    $bg_color = $_POST['bg_color'] ?? '#0B3D2E';

    if (!empty($content)) {
        $expires_at = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $stmt = $pdo->prepare("INSERT INTO statuses (user_id, content, bg_color, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $content, $bg_color, $expires_at]);
        $msg = "Status lag gaya hai (24 ghantay ke liye)!";
    }
}

// Fetch active statuses (not expired)
$stmt = $pdo->prepare("
    SELECT s.*, u.name 
    FROM statuses s 
    JOIN users u ON s.user_id = u.id 
    WHERE s.expires_at > NOW() 
    ORDER BY s.created_at DESC
");
$stmt->execute();
$statuses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>CalyxChat Status</title>
    <style>
        body { font-family: Arial, sans-serif; background: #e5ddd5; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #0B3D2E; border-bottom: 2px solid #10B981; padding-bottom: 10px; }
        textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; resize: none; height: 80px; }
        .controls { display: flex; justify-content: space-between; align-items: center; margin-top: 10px; }
        button { padding: 10px 20px; background: #10B981; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .status-card { padding: 20px; border-radius: 8px; color: white; margin-top: 15px; }
        .status-meta { font-size: 12px; opacity: 0.9; margin-bottom: 8px; }
        .status-text { font-size: 18px; font-weight: bold; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0B3D2E; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Chats</a>
        <h2>CalyxChat Status (24 Hours)</h2>
        <?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

        <form method="POST">
            <textarea name="content" placeholder="Apna status likhein..." required></textarea>
            <div class="controls">
                <div>
                    <label>Background Color: </label>
                    <select name="bg_color">
                        <option value="#0B3D2E">Teal Green</option>
                        <option value="#128C7E">Light Green</option>
                        <option value="#3b5998">Blue</option>
                        <option value="#8e44ad">Purple</option>
                        <option value="#c0392b">Red</option>
                    </select>
                </div>
                <button type="submit" name="post_status">Post Status</button>
            </div>
        </form>

        <h3>Recent Updates</h3>
        <?php if (count($statuses) > 0): ?>
            <?php foreach ($statuses as $st): ?>
                <div class="status-card" style="background: <?php echo htmlspecialchars($st['bg_color']); ?>;">
                    <div class="status-meta">
                        <strong><?php echo htmlspecialchars($st['name']); ?></strong> &bull; Posted: <?php echo $st['created_at']; ?>
                    </div>
                    <div class="status-text"><?php echo nl2br(htmlspecialchars($st['content'])); ?></div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:gray;">Abhi koi active status mojood nahi hai.</p>
        <?php endif; ?>
    </div>
</body>
</html>
