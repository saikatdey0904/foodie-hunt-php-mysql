<?php
// Simple proxy to fetch pincode data from Indian Post API and return sanitized JSON
header('Content-Type: application/json');

$pincode = isset($_GET['pincode']) ? trim($_GET['pincode']) : '';
if (!preg_match('/^[0-9]{6}$/', $pincode)) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid pincode']);
    exit;
}

$api = "https://api.postalpincode.in/pincode/" . urlencode($pincode);
$opts = [
    'http' => [
        'method' => 'GET',
        'timeout' => 5,
        'header' => "User-Agent: FoodieHunt/1.0\r\n"
    ]
];
$context = stream_context_create($opts);
$response = @file_get_contents($api, false, $context);
if ($response === false) {
    echo json_encode(['status' => 'error', 'message' => 'Failed to fetch pincode data']);
    exit;
}

$data = json_decode($response, true);
if (!is_array($data) || count($data) === 0) {
    echo json_encode(['status' => 'error', 'message' => 'No data']);
    exit;
}

$first = $data[0];
if ($first['Status'] !== 'Success') {
    echo json_encode(['status' => 'error', 'message' => 'Pincode not found']);
    exit;
}

$postOffices = [];
foreach ($first['PostOffice'] as $po) {
    $postOffices[] = [
        'name' => $po['Name'],
        'taluk' => $po['Taluk'] ?? '',
        'district' => $po['District'] ?? '',
        'state' => $po['State'] ?? '',
        'pincode' => $po['Pincode'] ?? ''
    ];
}

echo json_encode(['status' => 'success', 'postOffices' => $postOffices]);
exit;