<?php
// Fetch contacts who have starred messages with the logged-in user
$starred_contacts = [];
try {
    $st_stmt = $pdo->prepare("SELECT u.id, u.name, u.profile_pic,
                              COUNT(m.id) AS star_count,
                              MAX(m.message) AS sample_msg,
                              MAX(m.created_at) AS last_star_time
                              FROM messages m
                              JOIN users u ON (CASE WHEN m.sender_id = :me THEN m.receiver_id ELSE m.sender_id END) = u.id
                              WHERE (m.sender_id = :me OR m.receiver_id = :me)
                                AND m.is_starred = 1
                              GROUP BY u.id, u.name, u.profile_pic
                              ORDER BY last_star_time DESC");
    $st_stmt->execute(['me' => $current_user_id]);
    $starred_contacts = $st_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $starred_contacts = [];
}
?>
<!-- Left Sidebar: Starred Contacts -->
<div class="chats-sidebar">
    <div class="sidebar-header">
        <div class="sidebar-title-dark">Starred messages</div>
    </div>

    <div class="search-wrap">
        <div class="search-input-box">
            <span>🔍</span>
            <input type="text" id="starSearch" onkeyup="filterStarred()" placeholder="Search starred contacts">
        </div>
    </div>

    <div class="contacts-list">
        <?php if (count($starred_contacts) > 0): ?>
            <?php foreach ($starred_contacts as $sc): ?>
                <a href="chat.php?chat_with=<?= $sc['id'] ?>" target="rightFrame" onclick="openChat(this)" class="contact-item star-row">
                    <?php if (!empty($sc['profile_pic']) && file_exists($sc['profile_pic'])): ?>
                        <img src="<?= htmlspecialchars($sc['profile_pic']) ?>" class="avatar" alt="DP">
                    <?php else: ?>
                        <div class="avatar"><?= strtoupper(substr($sc['name'], 0, 1)) ?></div>
                    <?php endif; ?>
                    <div style="flex: 1; min-width: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                            <strong style="font-size: 15.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                <?= htmlspecialchars($sc['name']) ?>
                            </strong>
                            <span style="font-size: 11.5px; color: #008069; font-weight: 600;">
                                ⭐ <?= (int)$sc['star_count'] ?>
                            </span>
                        </div>
                        <div style="font-size: 13.5px; color: #667781; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <?= htmlspecialchars($sc['sample_msg']) ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="padding: 50px 20px; text-align: center; color: #667781;">
                <div style="font-size: 40px; margin-bottom: 10px;">⭐</div>
                <strong style="display: block; color: #111b21; font-size: 15px; margin-bottom: 6px;">No starred contacts</strong>
                <span style="font-size: 13px;">Contacts with starred messages will appear here.</span>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Right Stage: Multicolor Chat + Star Logo (Opens Chat Iframe When Contact Clicked) -->
<div class="main-stage">
    <div class="welcome-wrap" id="welcomeBox" style="display: flex;">
        <div style="width: 112px; height: 112px; border-radius: 30px; background: linear-gradient(135deg, #e7fce3 0%, #d1f4fa 100%); display: flex; align-items: center; justify-content: center; margin-bottom: 20px; box-shadow: 0 6px 18px rgba(0, 168, 132, 0.14);">
            <svg width="68" height="68" viewBox="0 0 64 64" fill="none" xmlns="http://w3.org">
                <defs>
                    <linearGradient id="bubbleGrad" x1="8" y1="10" x2="48" y2="46" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#10B981"/>
                        <stop offset="100%" stop-color="#008069"/>
                    </linearGradient>
                    <linearGradient id="starGrad" x1="34" y1="30" x2="58" y2="56" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#ffd54f"/>
                        <stop offset="100%" stop-color="#ff8f00"/>
                    </linearGradient>
                </defs>
                <!-- Multicolor Chat Bubble -->
                <path d="M16 12H44C49.5228 12 54 16.4772 54 22V36C54 41.5228 49.5228 46 44 46H25L15 54V46H16C10.4772 46 6 41.5228 6 36V22C6 16.4772 10.4772 12 16 12Z" fill="url(#bubbleGrad)"/>
                <!-- Message Lines Inside Bubble -->
                <rect x="17" y="23" width="24" height="4" rx="2" fill="#ffffff"/>
                <rect x="17" y="31" width="16" height="4" rx="2" fill="#d9fdd3"/>
                <!-- Golden Star Badge -->
                <path d="M46 28L49.3 34.7L56.7 35.8L51.3 41L52.6 48.4L46 44.9L39.4 48.4L40.7 41L35.3 35.8L42.7 34.7L46 28Z" fill="url(#starGrad)" stroke="#ffffff" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </div>

        <h2 style="font-size: 23px; font-weight: 500; color: #111b21; margin-bottom: 8px;">Starred messages</h2>
        <p style="font-size: 14px; color: #667781; max-width: 360px; line-height: 1.5;">
            Select a contact on the left to open their chat and view your starred messages.
        </p>
    </div>

    <iframe name="rightFrame" id="rightFrame" style="display: none; width: 100%; height: 100%; border: none;"></iframe>
</div>

<script>
    function filterStarred() {
        const q = document.getElementById('starSearch').value.toLowerCase();
        document.querySelectorAll('.star-row').forEach(row => {
            const name = row.querySelector('strong').innerText.toLowerCase();
            row.style.display = name.includes(q) ? 'flex' : 'none';
        });
    }
</script>
