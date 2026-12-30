var currentPlayingUrl = '';

function openMusicLibraryModal() {
    var modal = document.getElementById('musicStatusModal');
    if (modal) {
        modal.style.display = 'flex';
        searchMusicTracks('bollywood hits');
    }
}

function closeMusicModal() {
    var player = document.getElementById('musicPreviewPlayer');
    if (player) {
        player.pause();
        player.src = '';
    }
    currentPlayingUrl = '';
    var modal = document.getElementById('musicStatusModal');
    if (modal) modal.style.display = 'none';
}

function switchMusicTab(btn, query) {
    var tabs = document.querySelectorAll('.m-tab');
    for (var i = 0; i < tabs.length; i++) {
        tabs.item(i).style.background = '#f0f2f5';
        tabs.item(i).style.color = '#54656f';
    }
    btn.style.background = '#d9fdd3';
    btn.style.color = '#008069';
    searchMusicTracks(query);
}

function searchMusicTracks(query) {
    if (!query || !query.trim()) query = 'bollywood hits';
    var listEl = document.getElementById('musicTracksList');
    if (!listEl) return;
    listEl.innerHTML = '<p style="text-align:center; color:#667781; margin-top:40px;">Searching "' + query + '"...</p>';

    fetch('music_search.php?term=' + encodeURIComponent(query))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            renderMusicList(data.results || new Array());
        })
        .catch(function() {
            listEl.innerHTML = '<p style="text-align:center; color:#b91c1c; margin-top:40px;">Error loading music_search.php</p>';
        });
}

function renderMusicList(tracks) {
    var listEl = document.getElementById('musicTracksList');
    if (!tracks || !tracks.length) {
        listEl.innerHTML = '<p style="text-align:center; color:#667781; margin-top:40px;">No songs found.</p>';
        return;
    }

    var html = '';
    tracks.forEach(function(t) {
        if (!t.previewUrl) return;
        var title = (t.trackName || 'Unknown').replace(/'/g, "");
        var artist = (t.artistName || 'Artist').replace(/'/g, "");
        var cover = (t.artworkUrl100 || '').replace('100x100', '300x300');

        html += '<div style="display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f2f5; gap:10px;">' +
            '<div onclick="selectTrackForStatus(\'' + t.previewUrl + '\', \'' + cover + '\', \'' + title + ' - ' + artist + '\')" style="display:flex; align-items:center; gap:12px; flex:1; min-width:0; cursor:pointer;">' +
                '<img src="' + cover + '" style="width:50px; height:50px; border-radius:10px; object-fit:cover; flex-shrink:0;">' +
                '<div style="min-width:0;">' +
                    '<div style="font-weight:600; font-size:15px; color:#111b21; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + title + '</div>' +
                    '<div style="font-size:13px; color:#667781; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">' + artist + '</div>' +
                '</div>' +
            '</div>' +
            '<button type="button" onclick="togglePlayPreview(\'' + t.previewUrl + '\', this)" style="width:38px; height:38px; border-radius:50%; border:1px solid #d1d7db; background:#fff; font-size:14px; cursor:pointer; flex-shrink:0;">▶️</button>' +
        '</div>';
    });

    listEl.innerHTML = html;
}

function togglePlayPreview(url, btn) {
    var player = document.getElementById('musicPreviewPlayer');
    if (currentPlayingUrl === url && !player.paused) {
        player.pause();
        btn.innerText = '▶️';
        currentPlayingUrl = '';
        return;
    }
    var btns = document.querySelectorAll('#musicTracksList button');
    for (var i = 0; i < btns.length; i++) {
        btns.item(i).innerText = '▶️';
    }
    player.src = url;
    player.play();
    btn.innerText = '⏸️';
    currentPlayingUrl = url;
    player.onended = function() {
        btn.innerText = '▶️';
        currentPlayingUrl = '';
    };
}

function selectTrackForStatus(audioUrl, coverUrl, fullTitle) {
    document.getElementById('selMusicAudio').value = audioUrl;
    document.getElementById('selMusicCover').value = coverUrl;
    document.getElementById('selMusicTitle').value = fullTitle;
    document.getElementById('selMusicThumb').src = coverUrl;
    document.getElementById('selMusicLabel').innerText = fullTitle;
    document.getElementById('musicPostForm').style.display = 'flex';
}

function clearSelectedMusic() {
    document.getElementById('musicPostForm').style.display = 'none';
    document.getElementById('selMusicAudio').value = '';
}
