<?php
try { $pdo->exec("ALTER TABLE communities ADD COLUMN invite_code VARCHAR(32) DEFAULT NULL"); } catch (Throwable $e) {}
try { $pdo->exec("ALTER TABLE communities ADD COLUMN icon VARCHAR(20) DEFAULT '🏘️'"); } catch (Throwable $e) {}
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        community_id INT NOT NULL,
        user_id INT NOT NULL,
        role ENUM('admin', 'member') DEFAULT 'member',
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_comm_member (community_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_groups (
        id INT AUTO_INCREMENT PRIMARY KEY,
        community_id INT NOT NULL,
        name VARCHAR(150) NOT NULL,
        icon VARCHAR(20) DEFAULT '💬',
        is_announcement TINYINT(1) DEFAULT 0,
        created_by INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_group_members (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        user_id INT NOT NULL,
        joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_cg_member (group_id, user_id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS community_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        group_id INT NOT NULL,
        sender_id INT NOT NULL,
        message TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Throwable $e) {}

$comm_msg = '';
$selected_comm_id = isset($_GET['comm_id']) ? (int)$_GET['comm_id'] : 0;
$active_cg_id = isset($_GET['cg_id']) ? (int)$_GET['cg_id'] : 0;

if (!empty($_GET['join_code'])) {
    $st = $pdo->prepare("SELECT id FROM communities WHERE invite_code = ? LIMIT 1");
    $st->execute([trim($_GET['join_code'])]);
    if ($fc = $st->fetch(PDO::FETCH_ASSOC)) {
        $cid = (int)$fc['id'];
        $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role) VALUES (?, ?, 'member')")->execute([$cid, $current_user_id]);
        $ann = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ? AND is_announcement = 1 LIMIT 1");
        $ann->execute([$cid]);
        if ($ar = $ann->fetch(PDO::FETCH_ASSOC)) {
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$ar['id'], $current_user_id]);
        }
        $selected_comm_id = $cid;
        $comm_msg = "You joined the community!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_community']) && !empty($_POST['comm_name'])) {
    $c_name = trim($_POST['comm_name']);
    $c_desc = trim($_POST['comm_desc'] ?? '');
    $c_icon = trim($_POST['comm_icon'] ?? '🏘️');
    $inv_code = bin2hex(random_bytes(6));

    $ins = $pdo->prepare("INSERT INTO communities (name, description, icon, created_by, invite_code) VALUES (?, ?, ?, ?, ?)");
    $ins->execute([$c_name, $c_desc, $c_icon, $current_user_id, $inv_code]);
    $new_cid = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role) VALUES (?, ?, 'admin')")->execute([$new_cid, $current_user_id]);
    $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, 'Announcements', '📢', 1, ?)")->execute([$new_cid, $current_user_id]);
    $ann_gid = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$ann_gid, $current_user_id]);

    $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, 'General', '💬', 0, ?)")->execute([$new_cid, $current_user_id]);
    $gen_gid = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$gen_gid, $current_user_id]);

    $selected_comm_id = $new_cid;
    $active_cg_id = $ann_gid;
    $comm_msg = "Community created!";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_community'])) {
    $cid = (int)$_POST['community_id'];
    $new_name = trim($_POST['edit_comm_name'] ?? '');
    $new_desc = trim($_POST['edit_comm_desc'] ?? '');
    if ($cid > 0 && !empty($new_name)) {
        $pdo->prepare("UPDATE communities SET name = ?, description = ? WHERE id = ?")->execute([$new_name, $new_desc, $cid]);
        $selected_comm_id = $cid;
        $comm_msg = "Community updated!";
    }
}

if (isset($_GET['remove_comm_member']) && $selected_comm_id > 0) {
    $rem_uid = (int)$_GET['remove_comm_member'];
    if ($rem_uid !== $current_user_id) {
        $pdo->prepare("DELETE FROM community_members WHERE community_id = ? AND user_id = ?")->execute([$selected_comm_id, $rem_uid]);
        $pdo->prepare("DELETE cgm FROM community_group_members cgm JOIN community_groups cg ON cgm.group_id = cg.id WHERE cg.community_id = ? AND cgm.user_id = ?")->execute([$selected_comm_id, $rem_uid]);
        $comm_msg = "Member removed from community.";
    }
}

if (isset($_GET['delete_community']) && $selected_comm_id > 0) {
    $pdo->prepare("DELETE cm FROM community_messages cm JOIN community_groups cg ON cm.group_id = cg.id WHERE cg.community_id = ?")->execute([$selected_comm_id]);
    $pdo->prepare("DELETE cgm FROM community_group_members cgm JOIN community_groups cg ON cgm.group_id = cg.id WHERE cg.community_id = ?")->execute([$selected_comm_id]);
    $pdo->prepare("DELETE FROM community_groups WHERE community_id = ?")->execute([$selected_comm_id]);
    $pdo->prepare("DELETE FROM community_members WHERE community_id = ?")->execute([$selected_comm_id]);
    $pdo->prepare("DELETE FROM communities WHERE id = ?")->execute([$selected_comm_id]);
    $selected_comm_id = 0;
    $comm_msg = "Community deleted permanently.";
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_sub_group'])) {
    $cid = (int)$_POST['community_id'];
    $g_name = trim($_POST['sub_group_name'] ?? '');
    $g_icon = trim($_POST['sub_group_icon'] ?? '💬');
    if ($cid > 0 && !empty($g_name)) {
        $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, ?, ?, 0, ?)")->execute([$cid, $g_name, $g_icon, $current_user_id]);
        $new_gid = (int)$pdo->lastInsertId();
        $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$new_gid, $current_user_id]);
        $selected_comm_id = $cid;
        $active_cg_id = $new_gid;
        $comm_msg = "Group '$g_name' added!";
    }
}

if (isset($_GET['join_cg']) && $selected_comm_id > 0) {
    $join_gid = (int)$_GET['join_cg'];
    $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$join_gid, $current_user_id]);
    $active_cg_id = $join_gid;
}

if (isset($_GET['remove_cg_member']) && $selected_comm_id > 0 && $active_cg_id > 0) {
    $rem_uid = (int)$_GET['remove_cg_member'];
    if ($rem_uid !== $current_user_id) {
        $pdo->prepare("DELETE FROM community_group_members WHERE group_id = ? AND user_id = ?")->execute([$active_cg_id, $rem_uid]);
        $comm_msg = "Member removed from group.";
    }
}

if (isset($_GET['delete_cg']) && $selected_comm_id > 0) {
    $del_gid = (int)$_GET['delete_cg'];
    $pdo->prepare("DELETE FROM community_messages WHERE group_id = ?")->execute([$del_gid]);
    $pdo->prepare("DELETE FROM community_group_members WHERE group_id = ?")->execute([$del_gid]);
    $pdo->prepare("DELETE FROM community_groups WHERE id = ? AND community_id = ? AND is_announcement = 0")->execute([$del_gid, $selected_comm_id]);
    $active_cg_id = 0;
    $comm_msg = "Sub-group deleted.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invite_user_id'])) {
    $cid = (int)$_POST['community_id'];
    $inv_uid = (int)$_POST['invite_user_id'];
    if ($cid > 0 && $inv_uid > 0) {
        $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role) VALUES (?, ?, 'member')")->execute([$cid, $inv_uid]);
        $ann = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ? AND is_announcement = 1 LIMIT 1");
        $ann->execute([$cid]);
        if ($ar = $ann->fetch(PDO::FETCH_ASSOC)) {
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$ar['id'], $inv_uid]);
        }
        $selected_comm_id = $cid;
        $comm_msg = "Member added to community!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_cg_msg'])) {
    $gid = (int)$_POST['cg_id'];
    $cid = (int)$_POST['community_id'];
    $txt = trim($_POST['cg_message'] ?? '');
    if ($gid > 0 && !empty($txt)) {
        $pdo->prepare("INSERT INTO community_messages (group_id, sender_id, message) VALUES (?, ?, ?)")->execute([$gid, $current_user_id, $txt]);
        $selected_comm_id = $cid;
        $active_cg_id = $gid;
    }
}

$my_communities = $pdo->query("SELECT * FROM communities ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

$active_comm = null;
$ann_group = null;
$joined_groups = [];
$available_groups = [];
$is_comm_admin = false;
$comm_member_count = 1;

if ($selected_comm_id > 0) {
    $c_st = $pdo->prepare("SELECT * FROM communities WHERE id = ?");
    $c_st->execute([$selected_comm_id]);
    $active_comm = $c_st->fetch(PDO::FETCH_ASSOC);

    if ($active_comm) {
        if (empty($active_comm['invite_code'])) {
            $new_code = bin2hex(random_bytes(6));
            $pdo->prepare("UPDATE communities SET invite_code = ? WHERE id = ?")->execute([$new_code, $selected_comm_id]);
            $active_comm['invite_code'] = $new_code;
        }
        $is_owner = ((int)$active_comm['created_by'] === $current_user_id);
        $pdo->prepare("INSERT IGNORE INTO community_members (community_id, user_id, role) VALUES (?, ?, ?)")->execute([$selected_comm_id, $current_user_id, ($is_owner ? 'admin' : 'member')]);
        $role_st = $pdo->prepare("SELECT role FROM community_members WHERE community_id = ? AND user_id = ?");
        $role_st->execute([$selected_comm_id, $current_user_id]);
        $is_comm_admin = ($role_st->fetchColumn() === 'admin' || $is_owner);

        $chk_ann = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ? AND is_announcement = 1 LIMIT 1");
        $chk_ann->execute([$selected_comm_id]);
        if (!$chk_ann->fetch()) {
            $pdo->prepare("INSERT INTO community_groups (community_id, name, icon, is_announcement, created_by) VALUES (?, 'Announcements', '📢', 1, ?)")->execute([$selected_comm_id, $active_comm['created_by']]);
            $aid = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT IGNORE INTO community_group_members (group_id, user_id) VALUES (?, ?)")->execute([$aid, $current_user_id]);
        }

        if ($active_cg_id === 0) {
            $first_g = $pdo->prepare("SELECT id FROM community_groups WHERE community_id = ? ORDER BY is_announcement DESC, id ASC LIMIT 1");
            $first_g->execute([$selected_comm_id]);
            $active_cg_id = (int)$first_g->fetchColumn();
        }

        $cnt_s = $pdo->prepare("SELECT COUNT(*) FROM community_members WHERE community_id = ?");
        $cnt_s->execute([$selected_comm_id]);
        $comm_member_count = max(1, (int)$cnt_s->fetchColumn());

        $cg_stmt = $pdo->prepare("SELECT cg.*,
            (SELECT COUNT(*) FROM community_group_members WHERE group_id = cg.id AND user_id = ?) AS is_joined,
            (SELECT message FROM community_messages WHERE group_id = cg.id ORDER BY created_at DESC LIMIT 1) AS last_msg
            FROM community_groups cg WHERE cg.community_id = ? ORDER BY cg.is_announcement DESC, cg.created_at ASC");
        $cg_stmt->execute([$current_user_id, $selected_comm_id]);
        foreach ($cg_stmt->fetchAll(PDO::FETCH_ASSOC) as $g) {
            if ((int)$g['is_announcement'] === 1) {
                $ann_group = $g;
            } elseif ((int)$g['is_joined'] > 0) {
                $joined_groups[] = $g;
            } else {
                $available_groups[] = $g;
            }
        }
    }
}
?>
<style>
    /* 1. Left Sidebar Top Bar (56px Theme Color) */
    .chats-sidebar .sidebar-header {
        background: var(--lc-accent, #008069) !important;
        background-color: var(--lc-accent, #008069) !important;
        color: #ffffff !important;
        height: 56px !important;
        min-height: 56px !important;
        padding: 0 18px !important;
        display: flex !important;
        align-items: center !important;
        box-sizing: border-box !important;
        border-bottom: 1px solid rgba(0, 0, 0, 0.12) !important;
    }
    .chats-sidebar .sidebar-header * {
        color: #ffffff !important;
    }

    /* 2. Right Panel Welcome Card (Clean Single Card, No Extra Box) */
    .main-stage .welcome-wrap {
        background: transparent !important;
        box-shadow: none !important;
        border: none !important;
        height: auto !important;
    }
    .main-stage .promo-card {
        background: #ffffff !important;
        color: #111b21 !important;
        height: auto !important;
        border-radius: 18px !important;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05) !important;
        border: 1px solid #e9edef !important;
    }
    .main-stage .promo-card h3 { color: #111b21 !important; }
    .main-stage .promo-card p { color: #667781 !important; }

    /* 3. Community Tree & Rows */
    .comm-section-label { padding: 14px 18px 6px; font-size: 12.5px; font-weight: 600; color: #667781; background: #f7f8fa; border-top: 1px solid #e9edef; border-bottom: 1px solid #f0f2f5; }
    .comm-tree-header { padding: 16px 18px; display: flex; align-items: center; gap: 14px; background: #ffffff; border-bottom: 1px solid #e9edef; }
    .comm-squircle { width: 48px; height: 48px; border-radius: 14px; background: #d9fdd3; color: #008069; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0; }
    .ann-icon { width: 44px; height: 44px; border-radius: 12px; background: #d9fdd3; color: #008069; display: flex; align-items: center; justify-content: center; font-size: 20px; margin-right: 14px; flex-shrink: 0; }

    /* 4. Buttons & Modals */
    .btn-pill-green { background: var(--lc-accent, #008069) !important; color: #ffffff !important; border: none; border-radius: 24px; padding: 11px 20px; font-size: 14px; font-weight: 600; cursor: pointer; width: 100%; display: flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none; }
    .join-pill { background: #f0f2f5; color: var(--lc-accent, #008069); font-size: 12px; font-weight: 700; padding: 5px 12px; border-radius: 14px; text-decoration: none; }
    .comm-modal { display: none; position: fixed; inset: 0; background: rgba(0, 0, 0, 0.45); z-index: 99999; align-items: center; justify-content: center; padding: 16px; }
    .comm-modal.open { display: flex; }
    .comm-modal-card { background: #ffffff; border-radius: 16px; width: 100%; max-width: 400px; padding: 22px; box-shadow: 0 8px 30px rgba(0, 0, 0, 0.2); max-height: 85vh; overflow-y: auto; }
    .comm-input { width: 100%; padding: 11px 12px; border: 1px solid #d1d7db; border-radius: 10px; font-size: 14px; margin-bottom: 12px; outline: none; }
    .comm-input:focus { border-color: var(--lc-accent, #008069); }
    .del-badge { color: #d93025; font-size: 12px; font-weight: 700; text-decoration: none; background: #fdecea; padding: 4px 10px; border-radius: 12px; }
</style>




<div class="chats-sidebar" style="display: flex; flex-direction: column;">
    <?php if (!empty($comm_msg)): ?>
        <div style="background: #d9fdd3; color: #008069; padding: 10px 16px; font-size: 13px; font-weight: 600;">
            ✅ <?= htmlspecialchars($comm_msg) ?>
        </div>
    <?php endif; ?>

    <?php if (!$active_comm): ?>
        <div class="sidebar-header">
            <div class="sidebar-title-dark">Communities</div>
            <button type="button" class="icon-action" onclick="document.getElementById('newCommModal').classList.add('open')" title="New community">➕</button>
        </div>

        <div class="contacts-list">
            <div class="contact-item" style="cursor: pointer;" onclick="document.getElementById('newCommModal').classList.add('open')">
                <div class="comm-squircle" style="background: #10B981; color: #fff; margin-right: 14px;">👥+</div>
                <div>
                    <strong style="font-size: 15.5px; display: block;">New community</strong>
                    <span style="font-size: 12.5px; color: #667781;">Bring members together in topic-based groups</span>
                </div>
            </div>

            <div class="comm-section-label">Your communities</div>

            <?php if (count($my_communities) > 0): ?>
                <?php foreach ($my_communities as $c): ?>
                    <a href="desktop.php?tab=communities&comm_id=<?= $c['id'] ?>" class="contact-item">
                        <div class="comm-squircle" style="margin-right: 14px;"><?= htmlspecialchars($c['icon'] ?? '🏘️') ?></div>
                        <div style="flex: 1; min-width: 0;">
                            <strong style="font-size: 15.5px; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($c['name']) ?></strong>
                            <span style="font-size: 12.5px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;">
                                <?= !empty($c['description']) ? htmlspecialchars($c['description']) : 'Tap to manage groups & members' ?>
                            </span>
                        </div>
                        <span style="color: #8696a0; font-size: 18px;">›</span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="padding: 32px 20px; text-align: center; color: #667781; font-size: 13.5px;">
                    No communities yet. Click <strong>New community</strong> above to start one.
                </p>
            <?php endif; ?>
        </div>

    <?php else: ?>
        <div class="sidebar-header" style="border-bottom: 1px solid #f0f2f5;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <a href="desktop.php?tab=communities" style="text-decoration: none; color: #111b21; font-size: 20px; font-weight: bold;">←</a>
                <span style="font-size: 16px; font-weight: 600;">Community info</span>
            </div>
            <div class="header-tools">
                <button type="button" class="icon-action" onclick="document.getElementById('inviteCommModal').classList.add('open')" title="Invite members">🔗</button>
                <?php if ($is_comm_admin): ?>
                    <button type="button" class="icon-action" onclick="document.getElementById('editCommModal').classList.add('open')" title="Edit community">✏️</button>
                    <button type="button" class="icon-action" onclick="document.getElementById('commSettingsModal').classList.add('open')" title="Members & Delete">⚙️</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="comm-tree-header">
            <div class="comm-squircle"><?= htmlspecialchars($active_comm['icon'] ?? '🏘️') ?></div>
            <div style="flex: 1; min-width: 0;">
                <strong style="font-size: 17px; display: block;"><?= htmlspecialchars($active_comm['name']) ?></strong>
                <span style="font-size: 12.5px; color: #667781;">Community · <?= $comm_member_count ?> members</span>
                <?php if (!empty($active_comm['description'])): ?>
                    <div style="font-size: 12px; color: #54656f; margin-top: 2px;"><?= htmlspecialchars($active_comm['description']) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="contacts-list" style="flex: 1; overflow-y: auto;">
            <?php if ($ann_group): ?>
                <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&cg_id=<?= $ann_group['id'] ?>" class="contact-item <?= $active_cg_id === (int)$ann_group['id'] ? 'active' : '' ?>">
                    <div class="ann-icon">📢</div>
                    <div style="flex: 1; min-width: 0;">
                        <strong style="font-size: 15.5px; display: block;">Announcements</strong>
                        <span style="font-size: 13px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;">
                            <?= $ann_group['last_msg'] ? htmlspecialchars($ann_group['last_msg']) : 'Admin announcements for everyone' ?>
                        </span>
                    </div>
                </a>
            <?php endif; ?>

            <div class="comm-section-label">Groups you're in</div>
            <?php foreach ($joined_groups as $jg): ?>
                <div class="contact-item <?= $active_cg_id === (int)$jg['id'] ? 'active' : '' ?>" style="justify-content: space-between;">
                    <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&cg_id=<?= $jg['id'] ?>" style="display: flex; align-items: center; flex: 1; min-width: 0; text-decoration: none; color: inherit;">
                        <div class="avatar" style="background: #e7fce3; color: #008069; font-size: 20px;"><?= htmlspecialchars($jg['icon']) ?></div>
                        <div style="flex: 1; min-width: 0;">
                            <strong style="font-size: 15px; display: block;"><?= htmlspecialchars($jg['name']) ?></strong>
                            <span style="font-size: 13px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;">
                                <?= $jg['last_msg'] ? htmlspecialchars($jg['last_msg']) : 'Tap to open group chat' ?>
                            </span>
                        </div>
                    </a>
                    <?php if ($is_comm_admin): ?>
                        <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&delete_cg=<?= $jg['id'] ?>" onclick="return confirm('Delete group <?= htmlspecialchars($jg['name']) ?>?');" style="text-decoration: none; font-size: 15px; padding: 6px;" title="Delete group">🗑️</a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <?php if (count($available_groups) > 0): ?>
                <div class="comm-section-label">Groups you can join</div>
                <?php foreach ($available_groups as $ag): ?>
                    <div class="contact-item" style="justify-content: space-between;">
                        <div style="display: flex; align-items: center; min-width: 0;">
                            <div class="avatar" style="background: #f0f2f5; font-size: 20px;"><?= htmlspecialchars($ag['icon']) ?></div>
                            <div>
                                <strong style="font-size: 15px; display: block;"><?= htmlspecialchars($ag['name']) ?></strong>
                                <span style="font-size: 12px; color: #10B981; font-weight: 600;">New</span>
                            </div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&join_cg=<?= $ag['id'] ?>" class="join-pill">Join</a>
                            <?php if ($is_comm_admin): ?>
                                <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&delete_cg=<?= $ag['id'] ?>" onclick="return confirm('Delete group <?= htmlspecialchars($ag['name']) ?>?');" style="text-decoration: none; font-size: 15px;" title="Delete group">🗑️</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div style="padding: 12px 16px; background: #ffffff; border-top: 1px solid #e9edef; margin-top: auto;">
            <button type="button" class="btn-pill-green" onclick="document.getElementById('addGroupModal').classList.add('open')">
                + Add group
            </button>
        </div>
    <?php endif; ?>
</div>
<!-- Right Stage: Active Community Group Chat & Typing Bar -->
<div class="main-stage" style="<?= ($active_comm && $active_cg_id > 0) ? 'display: flex !important;' : '' ?>">
    <?php if ($active_comm && $active_cg_id > 0):
        $cg_info = $pdo->prepare("SELECT * FROM community_groups WHERE id = ? AND community_id = ?");
        $cg_info->execute([$active_cg_id, $selected_comm_id]);
        $curr_cg = $cg_info->fetch(PDO::FETCH_ASSOC);

        $msgs_stmt = $pdo->prepare("SELECT cm.*, u.name AS sender_name FROM community_messages cm JOIN users u ON cm.sender_id = u.id WHERE cm.group_id = ? ORDER BY cm.created_at ASC");
        $msgs_stmt->execute([$active_cg_id]);
        $cg_messages = $msgs_stmt->fetchAll(PDO::FETCH_ASSOC);
        $can_post = ((int)$curr_cg['is_announcement'] === 0) || $is_comm_admin;
    ?>
        <!-- Chat Top Header -->
        <div style="width: 100%; background: #f0f2f5; padding: 12px 18px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e9edef;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>" style="text-decoration: none; color: #111b21; font-size: 20px; font-weight: bold;">←</a>
                <div class="ann-icon" style="width: 40px; height: 40px; margin-right: 4px;"><?= htmlspecialchars($curr_cg['icon']) ?></div>
                <div>
                    <strong style="font-size: 15.5px; display: block;"><?= htmlspecialchars($curr_cg['name']) ?></strong>
                    <span style="font-size: 12px; color: #667781;"><?= htmlspecialchars($active_comm['name']) ?></span>
                </div>
            </div>
            <?php if ($is_comm_admin): ?>
                <button type="button" class="icon-action" onclick="document.getElementById('deskCgManageModal').classList.add('open')" title="Manage Group Members & Delete">ℹ️</button>
            <?php endif; ?>
        </div>

        <!-- Messages List -->
        <div style="flex: 1; width: 100%; overflow-y: auto; padding: 18px; background: #EDF7F1; display: flex; flex-direction: column; gap: 10px;">
            <?php if (count($cg_messages) === 0): ?>
                <div style="margin: auto; background: #ffffff; padding: 12px 18px; border-radius: 12px; font-size: 13px; color: #667781; text-align: center; max-width: 320px;">
                    <?= (int)$curr_cg['is_announcement'] === 1 ? '📢 Welcome to Announcements! Admins can broadcast updates here.' : '💬 Start the conversation in ' . htmlspecialchars($curr_cg['name']) ?>
                </div>
            <?php endif; ?>

            <?php foreach ($cg_messages as $m): $is_me = ((int)$m['sender_id'] === $current_user_id); ?>
                <div style="align-self: <?= $is_me ? 'flex-end' : 'flex-start' ?>; background: <?= $is_me ? '#d9fdd3' : '#ffffff' ?>; padding: 8px 13px; border-radius: 10px; max-width: 72%; box-shadow: 0 1px 2px rgba(0,0,0,0.08);">
                    <?php if (!$is_me): ?>
                        <div style="font-size: 11.5px; font-weight: 700; color: #008069; margin-bottom: 2px;"><?= htmlspecialchars($m['sender_name']) ?></div>
                    <?php endif; ?>
                    <div style="font-size: 14px; color: #111b21; line-height: 1.4;"><?= nl2br(htmlspecialchars($m['message'])) ?></div>
                    <div style="font-size: 10.5px; color: #667781; text-align: right; margin-top: 3px;"><?= date('h:i A', strtotime($m['created_at'])) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Typing Bar (Bottom) -->
        <?php if ($can_post): ?>
            <form method="POST" style="width: 100%; background: #f0f2f5; padding: 10px 16px; display: flex; gap: 10px; align-items: center;">
                <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
                <input type="hidden" name="cg_id" value="<?= $active_cg_id ?>">
                <input type="text" name="cg_message" required placeholder="Type a message..." style="flex: 1; padding: 11px 16px; border: none; border-radius: 22px; outline: none; font-size: 14px;">
                <button type="submit" name="send_cg_msg" style="background: #10B981; color: #fff; border: none; width: 42px; height: 42px; border-radius: 50%; font-size: 17px; cursor: pointer;">➤</button>
            </form>
        <?php else: ?>
            <div style="width: 100%; background: #f0f2f5; padding: 14px; text-align: center; font-size: 13px; color: #667781;">
                Only community <strong>admins</strong> can send messages to Announcements.
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="welcome-wrap" style="display: flex;">
            <div class="promo-card">
                <div style="font-size: 48px;">🌐🏘️</div>
                <h3>Stay connected with a community</h3>
                <p>Communities bring members together in topic-based groups, and make it easy to get admin announcements.</p>
                <button type="button" class="btn-calls" style="border: none; cursor: pointer;" onclick="document.getElementById('newCommModal').classList.add('open')">Start your community</button>
            </div>
        </div>
    <?php endif; ?>
</div>
<div class="comm-modal" id="newCommModal">
    <div class="comm-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <strong style="font-size: 17px;">New community</strong>
            <button type="button" onclick="document.getElementById('newCommModal').classList.remove('open')" style="border: none; background: none; font-size: 18px; cursor: pointer;">✕</button>
        </div>
        <form method="POST">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Community Icon (Emoji)</label>
            <input type="text" name="comm_icon" class="comm-input" value="🏘️" maxlength="10">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Community Name</label>
            <input type="text" name="comm_name" class="comm-input" placeholder="e.g. Park Apartments" required>
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Description</label>
            <input type="text" name="comm_desc" class="comm-input" placeholder="What is this community about?">
            <button type="submit" name="create_community" class="btn-pill-green">Create Community ✓</button>
        </form>
    </div>
</div>

<?php if ($active_comm): ?>
<div class="comm-modal" id="addGroupModal">
    <div class="comm-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <strong style="font-size: 17px;">Add group to <?= htmlspecialchars($active_comm['name']) ?></strong>
            <button type="button" onclick="document.getElementById('addGroupModal').classList.remove('open')" style="border: none; background: none; font-size: 18px; cursor: pointer;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Group Icon (Emoji)</label>
            <input type="text" name="sub_group_icon" class="comm-input" value="💬" maxlength="10">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Group Name</label>
            <input type="text" name="sub_group_name" class="comm-input" placeholder="e.g. Maintenance Requests" required>
            <button type="submit" name="add_sub_group" class="btn-pill-green">+ Add Group</button>
        </form>
    </div>
</div>

<div class="comm-modal" id="inviteCommModal">
    <div class="comm-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <strong style="font-size: 17px;">Invite to Community</strong>
            <button type="button" onclick="document.getElementById('inviteCommModal').classList.remove('open')" style="border: none; background: none; font-size: 18px; cursor: pointer;">✕</button>
        </div>
        <?php $invite_url = "https://" . $_SERVER['HTTP_HOST'] . "/desktop.php?tab=communities&join_code=" . urlencode($active_comm['invite_code']); ?>
        <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Shareable Invite Link (Click to copy)</label>
        <input type="text" class="comm-input" value="<?= htmlspecialchars($invite_url) ?>" readonly onclick="this.select(); document.execCommand('copy');">

        <form method="POST">
            <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Or Add Contact Directly</label>
            <select name="invite_user_id" class="comm-input" required>
                <option value="">-- Select Contact --</option>
                <?php foreach ($contacts as $ct): ?>
                    <option value="<?= $ct['id'] ?>"><?= htmlspecialchars($ct['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-pill-green">Add Member</button>
        </form>
    </div>
</div>

<div class="comm-modal" id="editCommModal">
    <div class="comm-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <strong style="font-size: 17px;">Edit Community</strong>
            <button type="button" onclick="document.getElementById('editCommModal').classList.remove('open')" style="border: none; background: none; font-size: 18px; cursor: pointer;">✕</button>
        </div>
        <form method="POST">
            <input type="hidden" name="edit_community" value="1">
            <input type="hidden" name="community_id" value="<?= $selected_comm_id ?>">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Community Name</label>
            <input type="text" name="edit_comm_name" value="<?= htmlspecialchars($active_comm['name']) ?>" required class="comm-input">
            <label style="font-size: 12.5px; color: #667781; font-weight: 600;">Description</label>
            <input type="text" name="edit_comm_desc" value="<?= htmlspecialchars($active_comm['description'] ?? '') ?>" class="comm-input">
            <button type="submit" class="btn-pill-green">Save Changes ✓</button>
        </form>
    </div>
</div>
<?php
    $cm_list_st = $pdo->prepare("SELECT u.id, u.name FROM community_members cm JOIN users u ON cm.user_id = u.id WHERE cm.community_id = ? ORDER BY u.name ASC");
    $cm_list_st->execute([$selected_comm_id]);
    $comm_members_list = $cm_list_st->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="comm-modal" id="commSettingsModal">
    <div class="comm-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <strong style="font-size: 17px;">Community Settings</strong>
            <button type="button" onclick="document.getElementById('commSettingsModal').classList.remove('open')" style="border: none; background: none; font-size: 18px; cursor: pointer;">✕</button>
        </div>

        <div style="font-size: 12.5px; font-weight: 600; color: #667781; margin-bottom: 8px;">
            All Community Members (<?= count($comm_members_list) ?>)
        </div>
        <div style="max-height: 200px; overflow-y: auto; border: 1px solid #f0f2f5; border-radius: 10px; margin-bottom: 16px;">
            <?php foreach ($comm_members_list as $cm_item): ?>
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; border-bottom: 1px solid #f5f6f6;">
                    <span style="font-size: 14px; color: #111b21;"><?= htmlspecialchars($cm_item['name']) ?></span>
                    <?php if ((int)$cm_item['id'] !== $current_user_id): ?>
                        <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&remove_comm_member=<?= $cm_item['id'] ?>"
                           onclick="return confirm('Remove <?= htmlspecialchars($cm_item['name']) ?> from the entire community?');"
                           class="del-badge">Remove</a>
                    <?php else: ?>
                        <span style="font-size: 11px; color: #008069; font-weight: 600;">Admin (You)</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($is_comm_admin): ?>
            <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&delete_community=1"
               onclick="return confirm('Delete this ENTIRE community, all groups, and all messages permanently?');"
               style="display: block; text-align: center; background: #d93025; color: #fff; text-decoration: none; padding: 11px; border-radius: 22px; font-size: 14px; font-weight: 600;">
                🗑️ Delete Entire Community
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<?php if ($active_comm && $active_cg_id > 0 && $is_comm_admin):
    $gm_stmt = $pdo->prepare("SELECT u.id, u.name FROM community_group_members cgm JOIN users u ON cgm.user_id = u.id WHERE cgm.group_id = ? ORDER BY u.name ASC");
    $gm_stmt->execute([$active_cg_id]);
    $group_members = $gm_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="comm-modal" id="deskCgManageModal">
    <div class="comm-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
            <strong style="font-size: 17px;">Manage Group</strong>
            <button type="button" onclick="document.getElementById('deskCgManageModal').classList.remove('open')" style="border: none; background: none; font-size: 18px; cursor: pointer;">✕</button>
        </div>

        <div style="font-size: 12.5px; font-weight: 600; color: #667781; margin-bottom: 8px;">
            Group Members (<?= count($group_members) ?>)
        </div>
        <div style="max-height: 200px; overflow-y: auto; border: 1px solid #f0f2f5; border-radius: 10px; margin-bottom: 16px;">
            <?php foreach ($group_members as $gm): ?>
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px 12px; border-bottom: 1px solid #f5f6f6;">
                    <span style="font-size: 14px; color: #111b21;"><?= htmlspecialchars($gm['name']) ?></span>
                    <?php if ((int)$gm['id'] !== $current_user_id): ?>
                        <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&cg_id=<?= $active_cg_id ?>&remove_cg_member=<?= $gm['id'] ?>"
                           onclick="return confirm('Remove <?= htmlspecialchars($gm['name']) ?> from this group?');"
                           class="del-badge">Remove</a>
                    <?php else: ?>
                        <span style="font-size: 11px; color: #008069; font-weight: 600;">Admin (You)</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (isset($curr_cg) && (int)$curr_cg['is_announcement'] === 0): ?>
            <a href="desktop.php?tab=communities&comm_id=<?= $selected_comm_id ?>&delete_cg=<?= $active_cg_id ?>"
               onclick="return confirm('Delete this group and all its messages permanently?');"
               style="display: block; text-align: center; background: #d93025; color: #fff; text-decoration: none; padding: 11px; border-radius: 22px; font-size: 14px; font-weight: 600;">
                🗑️ Delete Group
            </a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
