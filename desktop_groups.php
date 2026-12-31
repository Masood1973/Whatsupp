<?php
// Fetch pending group invitations for this user
$grp_invites = [];
try {
    $iq = $pdo->prepare("SELECT gi.id AS invite_id, gi.group_id, g.group_name, COALESCE(u.name, 'A user') AS inviter_name 
                         FROM group_invites gi
                         JOIN chat_groups g ON gi.group_id = g.id
                         LEFT JOIN users u ON gi.invited_by = u.id
                         WHERE gi.user_id = ?
                         ORDER BY gi.created_at DESC");
    $iq->execute([$current_user_id]);
    $grp_invites = $iq->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Fetch user's groups (created or joined)
$my_groups = [];
try {
    $gq = $pdo->prepare("SELECT DISTINCT g.id, g.group_name, g.created_by, g.created_at,
                         (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) AS member_count
                         FROM chat_groups g
                         LEFT JOIN group_members gm ON g.id = gm.group_id
                         WHERE g.created_by = ? OR gm.user_id = ?
                         ORDER BY g.created_at DESC");
    $gq->execute([$current_user_id, $current_user_id]);
    $my_groups = $gq->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!-- Left Sidebar: Groups & Pending Invitations -->
<div class="chats-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-title-dark">Groups</div>
        <div class="header-tools">
            <a href="new_chat.php?mode=group" target="rightFrame" onclick="showStage()" class="btn-green-call" title="New Group">➕</a>
        </div>
    </div>

    <div class="search-wrap">
        <div class="search-input-box">
            <span>🔍</span>
            <input type="text" id="deskGrpSearch" onkeyup="filterDeskGroups()" placeholder="Search groups">
        </div>
    </div>

    <div class="contacts-list">
        <?php if (count($grp_invites) > 0): ?>
            <div class="call-sec-head" style="background: #dcfce7; color: #166534; font-size: 12px;">
                <span>GROUP INVITATIONS (<?= count($grp_invites) ?>)</span>
            </div>
            <?php foreach ($grp_invites as $inv): ?>
                <div style="background: #f0fdf4; padding: 12px 16px; border-bottom: 1px solid #bbf7d0; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                    <div>
                        <strong style="font-size: 14.5px; display: block;">📩 <?= htmlspecialchars($inv['group_name']) ?></strong>
                        <span style="font-size: 12px; color: #15803d;">Invited by <strong><?= htmlspecialchars($inv['inviter_name']) ?></strong></span>
                    </div>
                    <div style="display: flex; gap: 6px;">
                        <a href="groups.php?accept_invite=<?= $inv['invite_id'] ?>" target="rightFrame" onclick="showStage()" style="background:#10B981; color:#fff; padding:5px 10px; border-radius:14px; font-size:11.5px; font-weight:600; text-decoration:none;">Accept</a>
                        <a href="groups.php?decline_invite=<?= $inv['invite_id'] ?>" style="background:#fee2e2; color:#dc2626; padding:5px 10px; border-radius:14px; font-size:11.5px; font-weight:600; text-decoration:none;">Decline</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (count($my_groups) > 0): ?>
            <?php foreach ($my_groups as $g): ?>
                <a href="group_chat.php?group_id=<?= $g['id'] ?>" target="rightFrame" onclick="openChat(this)" class="contact-item desk-grp-row">
                    <div class="avatar" style="background: #10B981; color: #fff;">👥</div>
                    <div style="flex: 1; min-width: 0;">
                        <strong style="font-size: 15.5px; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= htmlspecialchars($g['group_name']) ?>
                        </strong>
                        <span style="font-size: 13px; color: #667781;"><?= $g['member_count'] ?> members</span>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="padding: 50px 20px; text-align: center; color: #667781;">
                <div style="font-size: 42px; margin-bottom: 10px;">👥</div>
                <strong style="display: block; color: #111b21; font-size: 15px; margin-bottom: 6px;">No groups yet</strong>
                <span style="font-size: 13px;">Create a group or accept an invitation to start chatting.</span>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Right Stage: Group Welcome Card or Active Group Chat -->
<div class="main-stage">
    <div class="welcome-wrap" id="welcomeBox" style="display: flex;">
        <div class="promo-card">
            <div style="font-size: 48px;">👥💬</div>
            <h3>CalyxChat Groups</h3>
            <p>Select a group on the left to chat, invite members, or create a new group.</p>
            <a href="new_chat.php?mode=group" target="rightFrame" onclick="showStage()" class="btn-calls">+ Create New Group</a>
        </div>
    </div>
    <iframe name="rightFrame" id="rightFrame" style="display: none; width: 100%; height: 100%; border: none;"></iframe>
</div>

<script>
    function filterDeskGroups() {
        const q = document.getElementById('deskGrpSearch').value.toLowerCase();
        document.querySelectorAll('.desk-grp-row').forEach(row => {
            const name = row.querySelector('strong').innerText.toLowerCase();
            row.style.display = name.includes(q) ? 'flex' : 'none';
        });
    }
</script>
