<?php
if (isset($_GET['embedded'])) { return; }
?>
<div id="lcLockScreenOverlay" style="display:none; position:fixed; inset:0; background:#ffffff; color:#111b21; z-index:2147483647; flex-direction:column; align-items:center; justify-content:center; padding:24px; text-align:center;">
    <div style="width:74px; height:74px; border-radius:50%; background:#e7fce8; color:#10B981; display:flex; align-items:center; justify-content:center; font-size:36px; margin-bottom:16px; box-shadow:0 4px 14px rgba(0,168,132,0.18);">
        🔒
    </div>
    <h2 style="font-size:21px; font-weight:700; margin-bottom:6px;">CalyxChat Locked</h2>
    <p id="lcLockErrMsg" style="font-size:13.5px; color:#667781; margin-bottom:26px;">Verify your fingerprint to continue</p>

    <button type="button" onclick="triggerLcBiometric()" style="display:flex; align-items:center; gap:10px; background:#10B981; color:#ffffff; border:none; padding:14px 28px; border-radius:28px; font-size:15.5px; font-weight:700; cursor:pointer; box-shadow:0 6px 18px rgba(0,168,132,0.28);">
        <span style="font-size:20px;">👆</span>
        <span>Unlock with Fingerprint</span>
    </button>
</div>

<script>
(function initBiometricOnlyLock() {
    // Purana 4-digit PIN agar save ho toh hamesha ke liye clear kar dein
    localStorage.removeItem('lc_app_lock_pin');

    const isBioEnabled = localStorage.getItem('lc_bio_lock_enabled') === '1';
    const isUnlocked = sessionStorage.getItem('lc_bio_unlocked') === '1';

    window.unlockLcScreenNow = function() {
        sessionStorage.setItem('lc_bio_unlocked', '1');
        const ov = document.getElementById('lcLockScreenOverlay');
        if (ov) ov.style.display = 'none';
    };

    window.triggerLcBiometric = function() {
        const errEl = document.getElementById('lcLockErrMsg');
        if (window.LeafNativeBio && typeof window.LeafNativeBio.authenticate === 'function') {
            if (errEl) errEl.innerText = 'Touch the fingerprint sensor...';
            window.LeafNativeBio.authenticate();
        } else {
            // Browser ya bina fingerprint sensor wale device par auto-unlock
            unlockLcScreenNow();
        }
    };

    window.toggleLcBiometricLock = function(enable) {
        if (enable) {
            localStorage.setItem('lc_bio_lock_enabled', '1');
            alert('✅ Fingerprint Lock Enabled!');
        } else {
            localStorage.removeItem('lc_bio_lock_enabled');
            sessionStorage.removeItem('lc_bio_unlocked');
            alert('🔓 Fingerprint Lock Disabled.');
        }
    };

        // Settings / Privacy ke App Lock button ke liye clean Fingerprint Toggle Modal
    window.openLcAppLockSetup = function() {
        let modal = document.getElementById('lcBioSetupModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'lcBioSetupModal';
            modal.onclick = function(e) { if (e.target === modal) modal.style.display = 'none'; };
            modal.style.cssText = 'display:flex; position:fixed; inset:0; background:rgba(0,0,0,0.55); z-index:2147483647; align-items:center; justify-content:center; padding:16px;';
            modal.innerHTML = `
                <div style="background:#ffffff; color:#111b21; border-radius:20px; width:100%; max-width:340px; padding:22px; text-align:center; box-shadow:0 12px 32px rgba(0,0,0,0.3);">
                    <div style="font-size:38px; margin-bottom:8px;">👆</div>
                    <h3 style="font-size:18px; margin-bottom:6px;">Fingerprint App Lock</h3>
                    <p id="lcBioStatusLabel" style="font-size:13.5px; color:#667781; margin-bottom:18px;"></p>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <button type="button" onclick="toggleLcBiometricLock(true); document.getElementById('lcBioSetupModal').style.display='none';" style="padding:12px; border-radius:22px; border:none; background:#10B981; color:#ffffff; font-weight:700; font-size:14.5px; cursor:pointer;">✅ Enable Fingerprint Lock</button>
                        <button type="button" onclick="toggleLcBiometricLock(false); document.getElementById('lcBioSetupModal').style.display='none';" style="padding:12px; border-radius:22px; border:1px solid #d1d7db; background:#f8fafc; color:#ea4335; font-weight:700; font-size:14.5px; cursor:pointer;">🔓 Disable Fingerprint Lock</button>
                        <button type="button" onclick="document.getElementById('lcBioSetupModal').style.display='none'" style="padding:8px; border:none; background:none; color:#667781; font-size:13.5px; cursor:pointer;">Close</button>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
        }
        const enabled = localStorage.getItem('lc_bio_lock_enabled') === '1';
        document.getElementById('lcBioStatusLabel').innerText = enabled
            ? 'Status: Currently ON (Protected by Fingerprint)'
            : 'Status: Currently OFF';
        modal.style.display = 'flex';
    };

    window.openAppLockModal = window.openLcAppLockSetup;
    window.openAppLockSetup = window.openLcAppLockSetup;
    window.toggleLcAppLock = window.openLcAppLockSetup;


    if (isBioEnabled && !isUnlocked) {
        const ov = document.getElementById('lcLockScreenOverlay');
        if (ov) {
            ov.style.display = 'flex';
            setTimeout(() => triggerLcBiometric(), 250);
        }
    }
})();
</script>
