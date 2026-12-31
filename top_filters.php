<?php
// Current active filter maloom karne ke liye (default 'all' hoga)
$active_filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
?>

<style>
    /* Top Filter Pills Bar */
    .wa-filter-bar {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        background-color: #ffffff;
        border-bottom: 1px solid #f0f2f5;
        overflow-x: auto;
        white-space: nowrap;
        scrollbar-width: none; /* Firefox ke liye scrollbar chupayein */
    }
    .wa-filter-bar::-webkit-scrollbar {
        display: none; /* Chrome/Safari ke liye scrollbar chupayein */
    }

    .wa-pill {
        text-decoration: none;
        background-color: #f0f2f5;
        color: #54656f;
        font-size: 13px;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 20px;
        transition: all 0.2s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .wa-pill:hover {
        background-color: #e9edef;
    }

    /* Active Pill (CalyxChat Light Green) */
    .wa-pill.active {
        background-color: #d9fdd3;
        color: #008069;
    }

    /* Plus (+) Button Pill */
    .wa-pill-plus {
        font-size: 18px;
        font-weight: bold;
        padding: 4px 12px;
        line-height: 1;
    }
</style>

<div class="wa-filter-bar">
    <!-- 1. All Tab -->
    <a href="index.php?filter=all" class="wa-pill <?= $active_filter == 'all' ? 'active' : '' ?>">
        All
    </a>

    <!-- 2. Unread Tab -->
    <a href="index.php?filter=unread" class="wa-pill <?= $active_filter == 'unread' ? 'active' : '' ?>">
        Unread
    </a>

    <!-- 3. Favorites Tab -->
    <a href="index.php?filter=favorites" class="wa-pill <?= $active_filter == 'favorites' ? 'active' : '' ?>">
        Favorites
    </a>

    <!-- 4. Communities Tab -->
    <a href="communities.php" class="wa-pill">
        Communities
    </a>

    <!-- 5. Plus (+) Tab (New Chat / Group ke liye) -->
    <a href="new_chat.php" class="wa-pill wa-pill-plus" title="New Chat or List">
        +
    </a>
</div>
