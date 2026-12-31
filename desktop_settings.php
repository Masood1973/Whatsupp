<?php
$my_full_name = $me_user['name'] ?? 'User';
?>
<!-- Left Sidebar: Settings & Profile -->
<div class="chats-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-title-dark"><?= htmlspecialchars($my_full_name) ?></div>
    </div>

    <div class="search-wrap">
        <div class="search-input-box" style="border: 1.5px solid #10B981; background: #ffffff;">
            <span>🔍</span>
            <input type="text" id="settingSearch" onkeyup="filterSettings()" placeholder="Search">
        </div>
    </div>

    <div class="contacts-list" style="padding: 10px 16px;">
        <!-- Notification Banner Card -->
        <div style="border: 1px solid #e9edef; border-radius: 12px; padding: 12px 14px; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 18px;">
            <div style="font-size: 20px;">🔔</div>
            <div style="font-size: 12.5px; line-height: 1.4;">
                <strong style="display: block; color: #111b21; margin-bottom: 2px;">Choose your notifications</strong>
                <span style="color: #667781;">Get notifications for messages, groups or your status.</span>
            </div>
        </div>

        <!-- Centered Profile Avatar with Current Mood Pill -->
        <div style="display: flex; flex-direction: column; align-items: center; margin-bottom: 20px;">
            <div style="background: #ffffff; border: 1px solid #e9edef; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 5px 14px; border-radius: 16px; font-size: 12px; color: #54656f; margin-bottom: -10px; z-index: 2;">
                Current mood
            </div>
            <?php if (!empty($my_pic) && file_exists($my_pic)): ?>
                <img src="<?= htmlspecialchars($my_pic) ?>" style="width: 96px; height: 96px; border-radius: 50%; object-fit: cover; border: 2px solid #e9edef;" alt="Profile">
            <?php else: ?>
                <div style="width: 96px; height: 96px; border-radius: 50%; background: #008069; color: #fff; font-size: 34px; font-weight: 700; display: flex; align-items: center; justify-content: center;">
                    <?= $my_initial ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Settings Menu Rows -->
        <a href="settings.php" target="rightFrame" onclick="showStage()" class="contact-item setting-row" style="border-bottom: none; border-radius: 10px;">
            <div style="width: 36px; font-size: 19px; color: #54656f;">👤</div>
            <div>
                <strong style="font-size: 15px; display: block;">Profile</strong>
                <span style="font-size: 12.5px; color: #667781;">Name, profile picture, username</span>
            </div>
        </a>

        <a href="settings.php" target="rightFrame" onclick="showStage()" class="contact-item setting-row" style="border-bottom: none; border-radius: 10px;">
            <div style="width: 36px; font-size: 19px; color: #54656f;">🔑</div>
            <div>
                <strong style="font-size: 15px; display: block;">Account</strong>
                <span style="font-size: 12.5px; color: #667781;">Security notifications, account info</span>
            </div>
        </a>

        <a href="settings.php" target="rightFrame" onclick="showStage()" class="contact-item setting-row" style="border-bottom: none; border-radius: 10px;">
            <div style="width: 36px; font-size: 19px; color: #54656f;">🔒</div>
            <div>
                <strong style="font-size: 15px; display: block;">Privacy</strong>
                <span style="font-size: 12.5px; color: #667781;">Blocked contacts, disappearing messages</span>
            </div>
        </a>

        <a href="desktop.php" class="contact-item setting-row" style="border-bottom: none; border-radius: 10px;">
            <div style="width: 36px; font-size: 19px; color: #54656f;">💬</div>
            <div>
                <strong style="font-size: 15px; display: block;">Chats</strong>
                <span style="font-size: 12.5px; color: #667781;">Theme, wallpaper, chat settings</span>
            </div>
        </a>

        <a href="logout.php" class="contact-item setting-row" style="border-bottom: none; border-radius: 10px; color: #dc2626;">
            <div style="width: 36px; font-size: 19px;">🚪</div>
            <div>
                <strong style="font-size: 15px; display: block;">Log out</strong>
                <span style="font-size: 12.5px; color: #667781;">Sign out from CalyxChat Web</span>
            </div>
        </a>
    </div>
</div>

<!-- Right Stage: Promo Card & Quick Action Tiles -->
<div class="main-stage">
    <div class="welcome-wrap" id="welcomeBox" style="display: flex;">
        <div class="promo-card">
            <div style="font-size: 48px;">💻📱</div>
            <h3>Voice and video calling is now available</h3>
            <p>Now you can make and join calls on CalyxChat Web.</p>
            <a href="desktop.php?tab=calls" class="btn-calls">Go to Calls</a>
        </div>
        <div class="quick-grid">
            <a href="new_chat.php" target="rightFrame" onclick="showStage()" class="quick-tile"><div class="tile-box">📄</div><span class="tile-label">Send document</span></a>
            <a href="new_chat.php" target="rightFrame" onclick="showStage()" class="quick-tile"><div class="tile-box">👤</div><span class="tile-label">Add contact</span></a>
            <a href="groups.php" target="rightFrame" onclick="showStage()" class="quick-tile"><div class="tile-box">✉️</div><span class="tile-label">Invite a friend</span></a>
            <a href="desktop.php?tab=calls" class="quick-tile"><div class="tile-box">📹</div><span class="tile-label">New call</span></a>
            <a href="settings.php" target="rightFrame" onclick="showStage()" class="quick-tile"><div class="tile-box">⚙️</div><span class="tile-label">Settings</span></a>
        </div>
    </div>
    <iframe name="rightFrame" id="rightFrame" style="display: none;"></iframe>
</div>

<script>
    function filterSettings() {
        const q = document.getElementById('settingSearch').value.toLowerCase();
        document.querySelectorAll('.setting-row').forEach(r => {
            r.style.display = r.innerText.toLowerCase().includes(q) ? 'flex' : 'none';
        });
    }
</script>
