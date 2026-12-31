<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Automatically create linked_devices table if it does not exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS linked_devices (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        device_name VARCHAR(255) NOT NULL,
        session_token VARCHAR(255) NOT NULL,
        last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch (PDOException $e) {
    // Table creation handled
}

// Link a new simulated device
if (isset($_POST['link_device'])) {
    $device_name = trim($_POST['device_name']);
    if (!empty($device_name)) {
        $token = bin2hex(random_bytes(16));
        $stmt = $pdo->prepare("INSERT INTO linked_devices (user_id, device_name, session_token) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $device_name, $token]);
        $msg = "Device successfully link ho gayi!";
    }
}

// Log out a specific device
if (isset($_GET['logout_device'])) {
    $device_id = (int)$_GET['logout_device'];
    $stmt = $pdo->prepare("DELETE FROM linked_devices WHERE id = ? AND user_id = ?");
    $stmt->execute([$device_id, $user_id]);
    header("Location: linked_devices.php");
    exit;
}

// Fetch linked devices
$devices = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM linked_devices WHERE user_id = ? ORDER BY last_active DESC");
    $stmt->execute([$user_id]);
    $devices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $devices = [];
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Linked Devices - CalyxChat</title>
    <style>
        body { font-family: Arial, sans-serif; background: #e5ddd5; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: auto; background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #0B3D2E; border-bottom: 2px solid #10B981; padding-bottom: 10px; }
        .qr-box { text-align: center; padding: 20px; background: #f9f9f9; border: 1px dashed #0B3D2E; border-radius: 8px; margin-bottom: 20px; }
        .qr-placeholder { width: 150px; height: 150px; margin: 10px auto; background: #222; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px; border-radius: 4px; }
        input[type="text"] { padding: 8px; width: 65%; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: 9px 15px; background: #10B981; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold; }
        .device-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; border-bottom: 1px solid #eee; }
        .logout-btn { color: #d9534f; text-decoration: none; font-weight: bold; font-size: 14px; }
        .back-link { display: inline-block; margin-bottom: 15px; color: #0B3D2E; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-link">&larr; Back to Chats</a>
        <h2>Linked Devices</h2>
        <?php if(isset($msg)) echo "<p style='color:green;'>$msg</p>"; ?>

        <div class="qr-box">
            <p><strong>Link a Device (CalyxChat Web / Desktop)</strong></p>
            <div class="qr-placeholder">[ QR CODE SCANNER ]</div>
            <form method="POST">
                <input type="text" name="device_name" placeholder="Device Name (e.g. Chrome Windows, MacBook)" required>
                <button type="submit" name="link_device">Link Device</button>
            </form>
        </div>

        <h3>Device Status List</h3>
        <?php if (count($devices) > 0): ?>
            <?php foreach ($devices as $dev): ?>
                <div class="device-item">
                    <div>
                        <strong><?php echo htmlspecialchars($dev['device_name']); ?></strong><br>
                        <small style="color:gray;">Last active: <?php echo $dev['last_active']; ?></small>
                    </div>
                    <a href="?logout_device=<?php echo $dev['id']; ?>" class="logout-btn">Log out</a>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color:gray;">Koi device link nahi hai.</p>
        <?php endif; ?>
    </div>
</body>
</html>
