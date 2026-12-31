<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'chat';
$success_msg = '';
$error_msg = '';

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_contacts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        owner_id INT NOT NULL,
        contact_user_id INT NOT NULL,
        custom_name VARCHAR(150) NOT NULL,
        is_favorite TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_owner_contact (owner_id, contact_user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_name VARCHAR(255) NOT NULL,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS group_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL
    )");
} catch (Exception $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_contact'])) {
    $search_val = trim($_POST['contact_query'] ?? '');
    $custom_name = trim($_POST['custom_name'] ?? '');

    if (empty($search_val) || empty($custom_name)) {
        $error_msg = "Please enter both a phone/name and a contact name.";
    } else {
        $u_find = $pdo->prepare("SELECT id, name FROM users WHERE (phone = ? OR name = ? OR REPLACE(phone, ' ', '') = ?) AND id != ? LIMIT 1");
        $clean_q = str_replace(' ', '', $search_val);
        $u_find->execute([$search_val, $search_val, $clean_q, $current_user_id]);
        $found_user = $u_find->fetch(PDO::FETCH_ASSOC);

        if ($found_user) {
            $ins = $pdo->prepare("INSERT INTO user_contacts (owner_id, contact_user_id, custom_name) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE custom_name = VALUES(custom_name)");
            $ins->execute([$current_user_id, (int)$found_user['id'], $custom_name]);
            $success_msg = "Contact '$custom_name' saved!";
            $mode = 'chat';
        } else {
            $error_msg = "No CalyxChat user found with '$search_val'.";
        }
    }
}

if (isset($_GET['delete_contact'])) {
    $del_id = (int)$_GET['delete_contact'];
    $del = $pdo->prepare("DELETE FROM user_contacts WHERE owner_id = ? AND contact_user_id = ?");
    $del->execute([$current_user_id, $del_id]);
    header("Location: new_chat.php?msg=deleted");
    exit();
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $success_msg = "Contact removed from your list.";
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_group'])) {
    $g_name = trim($_POST['group_name']);
    if (empty($g_name)) {
        $error_msg = "Please enter a group name.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO chat_groups (group_name, created_by) VALUES (?, ?)");
        $stmt->execute([$g_name, $current_user_id]);
        $group_id = $pdo->lastInsertId();

        $m_stmt = $pdo->prepare("INSERT INTO group_members (group_id, user_id) VALUES (?, ?)");
        $m_stmt->execute([$group_id, $current_user_id]);

        header("Location: group_chat.php?group_id=" . $group_id);
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_broadcast'])) {
    $b_msg = trim($_POST['broadcast_msg']);
    $recipients = isset($_POST['members']) ? array_unique(array_map('intval', $_POST['members'])) : [];

    if (empty($b_msg)) {
        $error_msg = "Please type a broadcast message.";
    } elseif (count($recipients) === 0) {
        $error_msg = "Please select at least one contact.";
    } else {
        $msg_stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        foreach ($recipients as $r_id) {
            if ($r_id > 0 && $r_id !== $current_user_id) {
                $msg_stmt->execute([$current_user_id, $r_id, "📢 [Broadcast] " . $b_msg]);
            }
        }
        $success_msg = "Broadcast sent to " . count($recipients) . " contacts!";
    }
}

$users = [];
try {
    $stmt = $pdo->prepare("SELECT u.id, uc.custom_name AS name, u.name AS account_name, u.phone, u.profile_pic 
                           FROM user_contacts uc 
                           JOIN users u ON uc.contact_user_id = u.id 
                           WHERE uc.owner_id = :me 
                           ORDER BY uc.custom_name ASC");
    $stmt->execute(['me' => $current_user_id]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

$back_url = ($mode === 'group') ? 'groups.php' : (($mode === 'broadcast') ? 'new_chat.php' : 'index.php');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Chat - CalyxChat</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; margin: 0; background: #ffffff; color: #111b21; }
        .header { background: #ffffff; color: #111b21; padding: 15px 16px; display: flex; align-items: center; gap: 15px; border-bottom: 1px solid #e9edef; position: sticky; top: 0; z-index: 10; }
        .back-btn { text-decoration: none; color: #111b21; font-size: 20px; font-weight: bold; }
        .action-row { display: flex; align-items: center; gap: 15px; padding: 14px 16px; text-decoration: none; color: #111b21; font-weight: 600; border-bottom: 1px solid #f0f2f5; cursor: pointer; }
        .action-row:hover { background: #f5f6f6; }
        .circle-icon { width: 42px; height: 42px; border-radius: 50%; background: #10B981; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 18px; flex-shrink: 0; }
        .avatar { width: 40px; height: 40px; border-radius: 50%; background: #dfe5e7; color: #54656f; display: flex; align-items: center; justify-content: center; font-weight: bold; object-fit: cover; flex-shrink: 0; }
        .section-label { padding: 10px 16px; font-size: 12px; color: #667781; font-weight: 600; background: #f0f2f5; }
        .form-box { padding: 18px 16px; background: #f9f9f9; border-bottom: 1px solid #e9edef; }
        .input-field { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 8px; margin-bottom: 12px; box-sizing: border-box; font-size: 15px; }
        .btn-submit { width: 100%; padding: 12px; background: #10B981; color: #fff; border: none; border-radius: 24px; font-weight: bold; font-size: 15px; cursor: pointer; }
        .alert-success { background: #d9fdd3; color: #008069; padding: 12px 16px; font-size: 14px; font-weight: 600; }
        .alert-error { background: #fee2e2; color: #dc2626; padding: 12px 16px; font-size: 14px; font-weight: 600; }
        .chk-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #f0f2f5; cursor: pointer; }
        .contact-manage-row { display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #f0f2f5; }
        .contact-manage-row:hover { background: #f5f6f6; }
        .c-tool-btn { background: none; border: none; font-size: 16px; cursor: pointer; padding: 6px; text-decoration: none; }
    .header, .top-bar {
    background: #008069 !important;
    color: #ffffff !important;
}
.header *, .top-bar * {
    color: #ffffff !important;
}

    </style>
</head>
<body>
    <div class="header">
        <a href="<?= $back_url ?>" class="back-btn">←</a>
        <div>
            <div style="font-size: 18px; font-weight: 600;">
                <?= $mode === 'group' ? 'New group' : ($mode === 'broadcast' ? 'New broadcast' : 'Select contact') ?>
            </div>
            <div style="font-size: 12px; color: #667781;">
                <?= $mode === 'group' ? 'Step 1: Name your community group' : count($users) . ' saved contacts' ?>
            </div>
        </div>
    </div>

    <?php if (!empty($success_msg)): ?>
        <div class="alert-success">✅ <?= htmlspecialchars($success_msg) ?></div>
    <?php endif; ?>

    <?php if (!empty($error_msg)): ?>
        <div class="alert-error">⚠️ <?= htmlspecialchars($error_msg) ?></div>
    <?php endif; ?>

    <?php if ($mode === 'chat'): ?>
        <!-- New Group, New Contact & New Broadcast Rows -->
        <a href="new_chat.php?mode=group" class="action-row">
            <div class="circle-icon">👥</div>
            <div>New group</div>
        </a>
        <div class="action-row" onclick="toggleAddContact()">
            <div class="circle-icon">👤+</div>
            <div>New contact</div>
        </div>
        <a href="new_chat.php?mode=broadcast" class="action-row">
            <div class="circle-icon">📢</div>
            <div>New broadcast</div>
        </a>

        <!-- Collapsible Add / Edit Contact Form -->
        <div id="addContactBox" class="form-box" style="display: none;">
            <form method="POST">
                <div style="font-size: 14px; font-weight: 700; color: #008069; margin-bottom: 10px;" id="contactFormTitle">Add New Contact</div>
                <input type="text" name="custom_name" id="cCustomName" class="input-field" placeholder="Contact Name (e.g. Ali Bhai)" required>
                <input type="text" name="contact_query" id="cQueryInput" class="input-field" placeholder="Phone Number or Registered Name (e.g. +923124003613)" required>
                <button type="submit" name="save_contact" class="btn-submit">Save Contact ✓</button>
            </form>
        </div>

        <div class="section-label">SAVED CONTACTS ON CalyxChat</div>
        <?php if (count($users) > 0): ?>
            <?php foreach ($users as $u): ?>
                <div class="contact-manage-row">
                    <a href="chat.php?chat_with=<?= $u['id'] ?>" style="display: flex; align-items: center; gap: 14px; flex: 1; min-width: 0; text-decoration: none; color: inherit;">
                        <?php if (!empty($u['profile_pic']) && file_exists($u['profile_pic'])): ?>
                            <img src="<?= htmlspecialchars($u['profile_pic']) ?>" class="avatar" alt="DP">
                        <?php else: ?>
                            <div class="avatar"><?= strtoupper(substr($u['name'], 0, 1)) ?></div>
                        <?php endif; ?>
                        <div style="min-width: 0;">
                            <div style="font-weight: 600; font-size: 15.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($u['name']) ?>
                            </div>
                            <div style="font-size: 12px; color: #667781;">
                                <?= !empty($u['phone']) ? htmlspecialchars($u['phone']) : htmlspecialchars($u['account_name']) ?>
                            </div>
                        </div>
                    </a>

                    <!-- Edit Name & Delete Contact Buttons -->
                    <div style="display: flex; align-items: center; gap: 4px;">
                        <button type="button" class="c-tool-btn" title="Edit Contact Name"
                                onclick="editSavedContact('<?= htmlspecialchars(addslashes($u['name'])) ?>', '<?= htmlspecialchars(addslashes(!empty($u['phone']) ? $u['phone'] : $u['account_name'])) ?>')">
                            ✏️
                        </button>
                        <a href="new_chat.php?delete_contact=<?= $u['id'] ?>" class="c-tool-btn" title="Delete Contact"
                           onclick="return confirm('Delete <?= htmlspecialchars($u['name']) ?> from your contacts?');">
                            🗑️
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding: 36px 20px; text-align: center; color: #667781; font-size: 14px;">
                No saved contacts yet. Tap <strong>New contact</strong> above to add someone by phone number or name!
            </p>
        <?php endif; ?>

    <?php elseif ($mode === 'group'): ?>
        <form method="POST" class="form-box">
            <input type="text" name="group_name" class="input-field" placeholder="Enter Group Name..." required autofocus>
            <button type="submit" name="create_group" class="btn-submit">Create Group</button>
            <p style="font-size: 12px; color: #667781; text-align: center; margin-top: 12px;">
                Your group will be visible in the CalyxChat Community. You can invite members, rename, or delete it after creation.
            </p>
        </form>

    <?php else: ?>
        <form method="POST">
            <div class="form-box">
                <input type="text" name="broadcast_msg" class="input-field" placeholder="Type broadcast message..." required>
                <button type="submit" name="send_broadcast" class="btn-submit">Send Broadcast</button>
            </div>
            <div class="section-label">SELECT CONTACTS</div>
            <?php foreach ($users as $u): ?>
                <label class="chk-row">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div class="avatar"><?= strtoupper(substr($u['name'], 0, 1)) ?></div>
                        <span><?= htmlspecialchars($u['name']) ?></span>
                    </div>
                    <input type="checkbox" name="members[]" value="<?= $u['id'] ?>" style="width:18px; height:18px; accent-color:#10B981;">
                </label>
            <?php endforeach; ?>
        </form>
    <?php endif; ?>

    <script>
        function toggleAddContact() {
            const box = document.getElementById('addContactBox');
            document.getElementById('contactFormTitle').innerText = 'Add New Contact';
            document.getElementById('cCustomName').value = '';
            document.getElementById('cQueryInput').value = '';
            box.style.display = (box.style.display === 'none') ? 'block' : 'none';
            if (box.style.display === 'block') document.getElementById('cCustomName').focus();
        }
        function editSavedContact(currentName, phoneOrAccount) {
            const box = document.getElementById('addContactBox');
            document.getElementById('contactFormTitle').innerText = 'Edit Contact Name';
            document.getElementById('cCustomName').value = currentName;
            document.getElementById('cQueryInput').value = phoneOrAccount;
            box.style.display = 'block';
            document.getElementById('cCustomName').focus();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    </script>
<?php if (file_exists('leafchat_modern_ui.php')) include_once 'leafchat_modern_ui.php'; ?>
</body>
</html>
