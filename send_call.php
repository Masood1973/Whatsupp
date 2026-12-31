<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// 1. Apne Firebase Project ki details yahan dalein:
$projectId = 'YOUR_FIREBASE_PROJECT_ID'; // e.g., leafchat-12345
$serviceAccountPath = __DIR__ . '/firebase-service-account.json'; // Firebase Console se download ki hui JSON file

$receiverId = intval($_POST['receiver_id'] ?? 0);
$callerName = trim($_POST['caller_name'] ?? 'CalyxChat User');
$callId     = trim($_POST['call_id'] ?? uniqid('call_'));

if ($receiverId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid receiver']);
    exit;
}

// 2. Database se receiver ka FCM Token nikalein
$stmt = $conn->prepare("SELECT fcm_token FROM users WHERE id = ?");
$stmt->bind_param("i", $receiverId);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$stmt->close();

if (empty($row['fcm_token'])) {
    echo json_encode(['status' => 'error', 'message' => 'User token not found']);
    exit;
}

$fcmToken = $row['fcm_token'];

// 3. Google OAuth2 Access Token hasil karein
function getFirebaseAccessToken($jsonPath) {
    $creds = json_decode(file_get_contents($jsonPath), true);
    $now = time();
    $header = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claim = base64_encode(json_encode([
        'iss'   => $creds['client_email'],
        'scope' => 'https://googleapis.com',
        'aud'   => 'https://googleapis.com',
        'exp'   => $now + 3600,
        'iat'   => $now
    ]));

    $signatureInput = "$header.$claim";
    openssl_sign($signatureInput, $signature, $creds['private_key'], 'SHA256');
    $jwt = "$signatureInput." . rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');

    $ch = curl_init('https://googleapis.com');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
        'assertion'  => $jwt
    ]));
    $response = json_decode(curl_exec($ch), true);
    curl_close($ch);

    return $response['access_token'] ?? null;
}

$accessToken = getFirebaseAccessToken($serviceAccountPath);

if (!$accessToken) {
    echo json_encode(['status' => 'error', 'message' => 'Firebase Auth Failed']);
    exit;
}

// 4. High-Priority Data-Only Payload bhejein (Jo band phone ko jagayega)
$url = "https://googleapis.com{$projectId}/messages:send";
$payload = [
    'message' => [
        'token' => $fcmToken,
        'android' => [
            'priority' => 'HIGH'
        ],
        'data' => [
            'type'        => 'incoming_call',
            'caller_name' => $callerName,
            'call_id'     => $callId
        ]
    ]
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $accessToken,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
$result = curl_exec($ch);
curl_close($ch);

echo $result;
?>
