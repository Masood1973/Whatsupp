function openAddStatusHub() {
    closeAllStatusModals();
    var el = document.getElementById('addStatusHubModal');
    if (el) el.style.display = 'flex';
}

function closeAllStatusModals() {
    var ids = ['addStatusHubModal', 'textStatusModal', 'layoutStatusModal', 'voiceStatusModal'];
    for (var i = 0; i < ids.length; i++) {
        var el = document.getElementById(ids[i]);
        if (el) el.style.display = 'none';
    }
}

var statusColors = ['#008069', '#5c5356', '#1d3557', '#8338ec', '#d62828', '#e76f51'];
var colorIdx = 0;

function openTextStatusModal() {
    closeAllStatusModals();
    document.getElementById('textStatusModal').style.display = 'flex';
}

function cycleStatusColor() {
    colorIdx = (colorIdx + 1) % statusColors.length;
    var c = statusColors[colorIdx];
    document.getElementById('textStatusModal').style.background = c;
    document.getElementById('textBgInput').value = c;
}

function previewHubMedia(input) {
    if (input.files && input.files.length > 0) {
        document.getElementById('hubMediaForm').submit();
    }
}

function openLayoutModal() {
    closeAllStatusModals();
    document.getElementById('layoutStatusModal').style.display = 'flex';
}

function generateCollagePreview(input) {
    var files = Array.prototype.slice.call(input.files, 0, 6);
    if (!files.length) return;
    var canvas = document.getElementById('collageCanvas');
    var ctx = canvas.getContext('2d');
    canvas.style.display = 'block';
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, 600, 600);

    var cols = files.length <= 2 ? files.length : (files.length <= 4 ? 2 : 3);
    var rows = Math.ceil(files.length / cols);
    var cellW = 600 / cols;
    var cellH = 600 / rows;
    var loaded = 0;

    files.forEach(function(file, i) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = new Image();
            img.onload = function() {
                var c = i % cols;
                var r = Math.floor(i / cols);
                ctx.drawImage(img, c * cellW + 2, r * cellH + 2, cellW - 4, cellH - 4);
                loaded++;
                if (loaded === files.length) {
                    document.getElementById('collageBase64Input').value = canvas.toDataURL('image/jpeg', 0.85);
                    document.getElementById('submitCollageBtn').disabled = false;
                }
            };
            img.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

var mediaRecorder = null;
var audioChunks = new Array();
var recInterval = null;
var recSeconds = 0;

function openVoiceModal() {
    closeAllStatusModals();
    document.getElementById('voiceStatusModal').style.display = 'flex';
}

function cycleVoiceBg() {
    colorIdx = (colorIdx + 1) % statusColors.length;
    var c = statusColors[colorIdx];
    document.getElementById('voiceStatusModal').style.background = c;
    document.getElementById('voiceBgInput').value = c;
}

async function startVoiceRec() {
    try {
        var stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        mediaRecorder = new MediaRecorder(stream);
        audioChunks = new Array();
        recSeconds = 0;
        document.getElementById('voiceHintText').innerText = 'Recording...';
        document.getElementById('holdRecordBtn').style.background = '#e63946';

        mediaRecorder.ondataavailable = function(e) {
            audioChunks.push(e.data);
        };

        mediaRecorder.onstop = function() {
            var blob = new Blob(audioChunks, { type: 'audio/webm' });
            var url = URL.createObjectURL(blob);
            var audioEl = document.getElementById('voiceAudioPreview');
            audioEl.src = url;
            audioEl.style.display = 'block';

            var file = new File([blob], 'voice_status.webm', { type: 'audio/webm' });
            var dt = new DataTransfer();
            dt.items.add(file);
            document.getElementById('voiceFileInput').files = dt.files;

            document.getElementById('voiceUploadForm').style.display = 'block';
            document.getElementById('voiceHintText').innerText = 'Ready to send!';
            stream.getTracks().forEach(function(t) { t.stop(); });
        };

        mediaRecorder.start();
        recInterval = setInterval(function() {
            recSeconds++;
            document.getElementById('voiceTimerText').innerText = '0:' + (recSeconds < 10 ? '0' + recSeconds : recSeconds);
        }, 1000);
    } catch (err) {
        alert('Microphone access allow karein!');
    }
}

function stopVoiceRec() {
    if (mediaRecorder && mediaRecorder.state !== 'inactive') {
        mediaRecorder.stop();
        clearInterval(recInterval);
        document.getElementById('holdRecordBtn').style.background = '#10B981';
    }
}
