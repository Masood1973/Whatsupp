<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$current_user_id = (int)$_SESSION['user_id'];

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS user_custom_lists (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        list_name VARCHAR(100) NOT NULL,
        member_ids TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_custom_list_btn'])) {
    $lname = trim($_POST['custom_list_name'] ?? '');
    $mids = isset($_POST['list_members']) && is_array($_POST['list_members']) ? implode(',', array_map('intval', $_POST['list_members'])) : '';
    if ($lname !== '') {
        $pdo->prepare("INSERT INTO user_custom_lists (user_id, list_name, member_ids) VALUES (?, ?, ?)")->execute([$current_user_id, $lname, $mids]);
    }
    header("Location: lists_settings.php?ok=1");
    exit();
}

if (isset($_GET['del'])) {
    $lid = (int)$_GET['del'];
    $pdo->prepare("DELETE FROM user_custom_lists WHERE id = ? AND user_id = ?")->execute([$lid, $current_user_id]);
    header("Location: lists_settings.php");
    exit();
}

$fav_names = [];
try {
    $fst = $pdo->prepare("SELECT custom_name FROM user_contacts WHERE owner_id = ? AND is_favorite = 1");
    $fst->execute([$current_user_id]);
    $fav_names = $fst->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $e) {}

$my_custom_lists = [];
try {
    $cl_st = $pdo->prepare("SELECT * FROM user_custom_lists WHERE user_id = ? ORDER BY id DESC");
    $cl_st->execute([$current_user_id]);
    $my_custom_lists = $cl_st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$all_my_contacts = [];
try {
    $ac_st = $pdo->prepare("SELECT contact_user_id, custom_name FROM user_contacts WHERE owner_id = ? ORDER BY custom_name ASC");
    $ac_st->execute([$current_user_id]);
    $all_my_contacts = $ac_st->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lists - CalyxChat</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: #f6f7f8; color: #111b21; padding-bottom: 40px; }
        .lst-bar { position: sticky; top: 0; z-index: 50; background: var(--lc-accent, #008069) !important; color: #ffffff !important; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; }
.lst-bar-left { display: flex; align-items: center; gap: 16px; }
.lst-bar *, .lst-title { color: #ffffff !important; fill: #ffffff !important; }
.lst-title { font-size: 20px; font-weight: 600; }

        .lst-hero { text-align: center; padding: 14px 24px 20px; }
        .lst-badges { display: inline-flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 14px; }
        .lst-pill-ico { width: 58px; height: 42px; border-radius: 22px; background: #d8fdd2; border: 2px solid #111b21; box-shadow: -3px 3px 0 #ffffff, -4px 4px 0 #111b21; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .lst-desc { font-size: 14px; color: #667781; line-height: 1.4; max-width: 280px; margin: 0 auto 18px; }
        .lst-create-btn { display: flex; align-items: center; justify-content: center; gap: 8px; width: calc(100% - 32px); margin: 0 auto; padding: 13px; border-radius: 26px; background: #d8fdd2; color: #005c4b; border: none; font-size: 15px; font-weight: 600; cursor: pointer; }
        .lst-sec-lbl { padding: 20px 20px 8px; font-size: 13.5px; font-weight: 600; color: #667781; }
        .lst-group { background: #ffffff; margin: 0 14px; border-radius: 18px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.04); }
        .lst-row { display: flex; align-items: center; justify-content: space-between; padding: 15px 18px; border-bottom: 1px solid #f1f5f9; text-decoration: none; color: #111b21; }
        .lst-row:last-child { border-bottom: none; }
        .lst-row-name { font-size: 16px; font-weight: 500; color: #111b21; }
        .lst-row-sub { font-size: 13.5px; color: #667781; margin-top: 2px; }
        .lst-add-pill { background: #d8fdd2; color: #005c4b; font-size: 13.5px; font-weight: 600; padding: 6px 18px; border-radius: 20px; text-decoration: none; }
        .lst-del-btn { display: none; background: #fee2e2; color: #dc2626; font-size: 12px; font-weight: 700; padding: 5px 11px; border-radius: 14px; text-decoration: none; }
        body.edit-lists-mode .lst-del-btn { display: inline-block; }
        .lc-modal { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 99999; align-items: center; justify-content: center; padding: 16px; }
        .lc-card { background: #ffffff; color: #111b21; border-radius: 22px; width: 100%; max-width: 375px; padding: 22px; box-shadow: 0 18px 45px rgba(0,0,0,0.25); }
        .lc-inp { width: 100%; padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 14.5px; margin-bottom: 12px; outline: none; }
        .lc-btn { width: 100%; padding: 12px; border: none; border-radius: 22px; background: #10B981; color: #ffffff; font-size: 14.5px; font-weight: 700; cursor: pointer; }
    </style>
</head>
<body>
    <div class="lst-bar">
        <div class="lst-bar-left">
            <a href="settings.php" style="text-decoration:none; color:#111b21; display:inline-flex;">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            </a>
            <div class="lst-title">Lists</div>
        </div>
        <button type="button" onclick="document.body.classList.toggle('edit-lists-mode')" style="background:none; border:none; font-size:20px; color:#111b21; cursor:pointer; padding:4px 8px;" title="Edit lists">✏️</button>
    </div>

    <?php if (isset($_GET['ok'])): ?>
        <div style="background:#d1fae5; color:#065f46; padding:9px 16px; margin:0 14px 8px; border-radius:12px; font-size:13px; font-weight:600; text-align:center;">
            ✅ Custom list created!
        </div>
    <?php endif; ?>

    <div class="lst-hero">
        <div class="lst-badges">
            <div class="lst-pill-ico">💚</div>
            <div class="lst-pill-ico">💼</div>
            <div class="lst-pill-ico">➕</div>
        </div>
        <div class="lst-desc">Any list you create becomes a filter at the top of your Chats tab.</div>
        <button type="button" class="lst-create-btn" onclick="document.getElementById('createListModal').style.display='flex'">
            <span style="font-size:18px;">+</span> Create a custom list
        </button>
    </div>

    <div class="lst-sec-lbl">Your lists</div>
    <div class="lst-group">
        <a href="index.php?filter=favorites" class="lst-row">
            <div>
                <div class="lst-row-name">Favorites</div>
                <div class="lst-row-sub"><?= !empty($fav_names) ? htmlspecialchars(implode(', ', $fav_names)) : 'Add favorite contacts' ?></div>
            </div>
        </a>
        <a href="communities.php" class="lst-row">
            <div>
                <div class="lst-row-name">Communities</div>
                <div class="lst-row-sub">Preset</div>
            </div>
        </a>
        <a href="index.php?filter=unread" class="lst-row">
            <div>
                <div class="lst-row-name">Unread</div>
                <div class="lst-row-sub">Preset</div>
            </div>
        </a>
        <?php foreach ($my_custom_lists as $cl):
            $m_count = !empty($cl['member_ids']) ? count(explode(',', $cl['member_ids'])) : 0;
        ?>
            <div class="lst-row">
                <div>
                    <div class="lst-row-name"><?= htmlspecialchars($cl['list_name']) ?></div>
                    <div class="lst-row-sub"><?= $m_count ?> people</div>
                </div>
                <a href="lists_settings.php?del=<?= (int)$cl['id'] ?>" onclick="return confirm('Delete this list?')" class="lst-del-btn">Delete</a>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="lst-sec-lbl">Available presets</div>
    <div class="lst-group">
        <div class="lst-row">
            <div>
                <div class="lst-row-name">Groups</div>
                <div class="lst-row-sub">Preset</div>
            </div>
            <a href="groups.php" class="lst-add-pill">Add</a>
        </div>
    </div>

    <!-- Create Custom List Modal -->
    <div id="createListModal" class="lc-modal" onclick="if(event.target===this) this.style.display='none'">
        <form method="POST" class="lc-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <strong style="font-size:17px;">New Custom List</strong>
                <button type="button" onclick="document.getElementById('createListModal').style.display='none'" style="border:none; background:none; font-size:20px; cursor:pointer;">✕</button>
            </div>
            <input type="text" name="custom_list_name" required placeholder="List name (e.g. Work, Family, Friends)" class="lc-inp">
            <div style="font-size:12.5px; font-weight:700; color:#667781; margin:6px 0 8px;">Select people to include:</div>
            <div style="max-height:180px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:12px; padding:8px; margin-bottom:14px;">
                <?php if (!empty($all_my_contacts)): ?>
                    <?php foreach ($all_my_contacts as $mc): ?>
                        <label style="display:flex; align-items:center; gap:10px; padding:7px 6px; font-size:14px; cursor:pointer;">
                            <input type="checkbox" name="list_members[]" value="<?= (int)$mc['contact_user_id'] ?>" style="width:17px; height:17px; accent-color:#10B981;">
                            <span><?= htmlspecialchars($mc['custom_name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="font-size:13px; color:#667781; padding:8px;">No saved contacts yet.</div>
                <?php endif; ?>
            </div>
            <button type="submit" name="create_custom_list_btn" class="lc-btn">Create List ✓</button>
        </form>
    </div>

    <?php if (file_exists('leafchat_app_lock.php')) include_once 'leafchat_app_lock.php'; ?>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
<style>
    /* Har page ki sticky top bar ko green karne ke liye */
    [class*="-bar"], .top-bar, .chat-header, .st-top-bar {
        background: #008069 !important;
        background-color: #008069 !important;
        color: #ffffff !important;
        border-bottom: 1px solid #006d59 !important;
    }
    [class*="-bar"] *, .top-bar *, .chat-header *, .st-top-bar * {
        color: #ffffff !important;
    }
    [class*="-bar"] svg, .top-bar svg, .chat-header svg {
        fill: #ffffff !important;
        stroke: #ffffff !important;
    }
 
</style>
<?php if (file_exists('leafchat_appearance.php')) include_once 'leafchat_appearance.php'; ?>
</body>
</html>
