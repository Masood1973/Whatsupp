<?php
// Fetch recent statuses if statuses table exists
$status_list = [];
try {
    $s_stmt = $pdo->prepare("SELECT s.*, u.name AS user_name, u.profile_pic AS user_pic 
                             FROM statuses s 
                             JOIN users u ON s.user_id = u.id 
                             WHERE s.created_at >= NOW() - INTERVAL 1 DAY 
                             ORDER BY s.created_at DESC");
    $s_stmt->execute();
    $status_list = $s_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $status_list = [];
}
?>
<!-- Left Sidebar: Status -->
<div class="chats-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-title-dark">Status</div>
        <div class="header-tools">
            <a href="updates.php" target="rightFrame" onclick="showStage()" class="icon-action" title="Add status">➕</a>
            <a href="updates.php" target="rightFrame" onclick="showStage()" class="icon-action" title="Status options">⋮</a>
        </div>
    </div>

    <!-- My Status Row -->
    <a href="updates.php" target="rightFrame" onclick="showStage()" class="contact-item" style="border-bottom: none; padding-top: 8px;">
        <div style="position: relative; margin-right: 14px;">
            <?php if (!empty($my_pic) && file_exists($my_pic)): ?>
                <img src="<?= htmlspecialchars($my_pic) ?>" class="avatar" style="margin-right: 0;" alt="Me">
            <?php else: ?>
                <div class="avatar" style="margin-right: 0;"><?= $my_initial ?></div>
            <?php endif; ?>
            <span style="position: absolute; bottom: 0; right: 0; width: 18px; height: 18px; border-radius: 50%; background: #10B981; color: #fff; font-size: 13px; font-weight: bold; display: flex; align-items: center; justify-content: center; border: 2px solid #fff;">+</span>
        </div>
        <div>
            <strong style="font-size: 15.5px; display: block;">My status</strong>
            <span style="font-size: 13px; color: #667781;">Click to add status update</span>
        </div>
    </a>

    <div class="call-sec-head" style="color: #667781; font-weight: 600; font-size: 13px; margin-top: 6px;">
        <span>Recent</span>
    </div>

    <div class="contacts-list">
        <?php if (count($status_list) > 0): ?>
            <?php foreach ($status_list as $st): ?>
                <a href="updates.php?view_id=<?= $st['id'] ?>" target="rightFrame" onclick="showStage()" class="contact-item" style="border-bottom: none;">
                    <div style="padding: 2px; border: 2px solid #10B981; border-radius: 50%; margin-right: 14px;">
                        <?php if (!empty($st['user_pic']) && file_exists($st['user_pic'])): ?>
                            <img src="<?= htmlspecialchars($st['user_pic']) ?>" class="avatar" style="width: 44px; height: 44px; margin-right: 0;" alt="DP">
                        <?php else: ?>
                            <div class="avatar" style="width: 44px; height: 44px; margin-right: 0;"><?= strtoupper(substr($st['user_name'], 0, 1)) ?></div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <strong style="font-size: 15.5px; display: block;"><?= htmlspecialchars($st['user_name']) ?></strong>
                        <span style="font-size: 12.5px; color: #667781;">Today at <?= date('H:i', strtotime($st['created_at'])) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="padding: 28px 18px; text-align: center; color: #667781; font-size: 13.5px;">No recent status updates from contacts.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Right Stage: Share Statuses -->
<div class="main-stage">
    <div class="welcome-wrap" id="welcomeBox" style="display: flex;">
        <div style="width: 64px; height: 64px; border-radius: 50%; border: 4px dashed #8696a0; display: flex; align-items: center; justify-content: center; margin-bottom: 18px;">
            <div style="width: 24px; height: 24px; border-radius: 50%; background: #8696a0;"></div>
        </div>
        <h2 style="font-size: 24px; font-weight: 400; color: #111b21; margin-bottom: 10px;">Share statuses</h2>
        <p style="font-size: 14px; color: #667781; margin-bottom: 28px;">
            Share photos, videos and text that disappear after 24 hours.
        </p>

        <div class="calls-action-row">
            <a href="updates.php?mode=text" target="rightFrame" onclick="showStage()" class="call-circle-btn">
                <div class="circle-disc" style="background: #f0f2f5;">✏️</div>
                <span>Text status</span>
            </a>
            <a href="updates.php?mode=media" target="rightFrame" onclick="showStage()" class="call-circle-btn">
                <div class="circle-disc" style="background: #f0f2f5;">📷</div>
                <span>Photo and video</span>
            </a>
        </div>
    </div>
    <iframe name="rightFrame" id="rightFrame" style="display: none;"></iframe>
</div>
