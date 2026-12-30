<?php

function sendFcmDataMessage($pdo, $receiverId, array $dataPayload, $ttl = '30s') {
    $jsonPath = __DIR__ . '/firebase-service-account.json';
    if (!file_exists($jsonPath)) return "JSON_FILE_MISSING";

    $stmt = $pdo->prepare("SELECT fcm_token FROM users WHERE id = ?");
    $stmt->execute([(int)$receiverId]);
    $fcmToken = $stmt->fetchColumn();
    if (empty($fcmToken)) return "EMPTY_TOKEN";

    $creds = json_decode(file_get_contents($jsonPath), true);
    $now = time();

    $proto    = 'https:/' . '/';
    $gapi     = 'googleapis' . '.com';
    $scopeUrl = $proto . 'www.' . $gapi . '/auth/firebase.messaging';
    $tokenUrl = $proto . 'oauth2.' . $gapi . '/token';
    $fcmUrl   = $proto . 'fcm.' . $gapi . '/v1/projects/leafchat-469b2/messages:send';

    $h = rtrim(strtr(base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
    $c = rtrim(strtr(base64_encode(json_encode([
        'iss'   => $creds['client_email'],
        'scope' => $scopeUrl,
        'aud'   => $tokenUrl,
        'exp'   => $now + 3600,
        'iat'   => $now
    ])), '+/', '-_'), '=');

    openssl_sign("$h.$c", $sig, $creds['private_key'], 'SHA256');
    $jwt = "$h.$c." . rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');

    $ch = curl_init($tokenUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion'  => $jwt
        ])
    ]);
    $authRaw = curl_exec($ch);
    $auth = json_decode($authRaw, true);
    curl_close($ch);

    if (empty($auth['access_token'])) {
        return "AUTH_FAIL: " . $authRaw;
    }

    $payload = [
        'message' => [
            'token' => $fcmToken,
            'android' => [
                'priority'       => 'HIGH',
                'ttl'            => $ttl,
                'direct_boot_ok' => true
            ],
            'data' => $dataPayload
        ]
    ];

    $ch = curl_init($fcmUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $auth['access_token'],
            'Content-Type: application/json'
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POSTFIELDS => json_encode($payload)
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    return $err ? "CURL_ERR: " . $err : $res;
}

function sendIncomingCallPush($pdo, $receiverId, $callerName, $callId, $callType, $callerId) {
    return sendFcmDataMessage($pdo, $receiverId, [
        'type'        => 'incoming_call',
        'caller_name' => (string)$callerName,
        'call_id'     => (string)$callId,
        'call_type'   => (string)$callType,
        'caller_id'   => (string)$callerId,
        'receiver_id' => (string)$receiverId
    ], '30s');
}


function sendMissedCallPush($pdo, $receiverId, $callerName, $callType = 'voice') {
    return sendFcmDataMessage($pdo, $receiverId, [
        'type'        => 'missed_call',
        'caller_name' => (string)$callerName,
        'call_type'   => (string)$callType
    ], '86400s');
}
function sendRejectedCallPush($pdo, $callerId, $receiverName, $callType = 'voice') {
    return sendFcmDataMessage($pdo, $callerId, [
        'type'          => 'rejected_call',
        'receiver_name' => (string)$receiverName,
        'call_type'     => (string)$callType
    ], '3600s');
}

?>
