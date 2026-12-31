<?php
header('Content-Type: application/json; charset=utf-8');
$term = isset($_GET['term']) && trim($_GET['term']) !== '' ? trim($_GET['term']) : 'bollywood hits';

$domain = 'itunes' . '.' . 'apple' . '.' . 'com';
$url = 'https://' . $domain . '/search?term=' . urlencode($term) . '&media=music&limit=20';

$response = false;

if (function_exists('curl_init')) {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    $response = curl_exec($ch);
    curl_close($ch);
}

if (!$response && ini_get('allow_url_fopen')) {
    $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
    $response = @file_get_contents($url, false, $ctx);
}

if ($response && strpos($response, 'results') !== false) {
    echo $response;
    exit();
}

// Fallback Songs (Agar server external API block kare to yeh songs foran chalenge)
echo json_encode([
    'results' => [
        [
            'trackName' => 'Calm Lo-Fi Beat',
            'artistName' => 'CalyxChat Studio',
            'artworkUrl100' => 'https://placehold.co',
            'previewUrl' => 'https://soundhelix.com'
        ],
        [
            'trackName' => 'Evening Acoustic Vibe',
            'artistName' => 'CalyxChat Originals',
            'artworkUrl100' => 'https://placehold.co',
            'previewUrl' => 'https://soundhelix.com'
        ],
        [
            'trackName' => 'Upbeat Celebration',
            'artistName' => 'CalyxChat Party',
            'artworkUrl100' => 'https://placehold.co',
            'previewUrl' => 'https://soundhelix.com'
        ]
    ]
]);
?>
