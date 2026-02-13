<?php
// Simple CORS test endpoint
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Untuk test - echo semua data yang diterima
$input = file_get_contents('php://input');
$data = json_decode($input, true);

echo json_encode([
    'status' => 'success',
    'message' => 'CORS Test berhasil!',
    'received' => $data,
    'method' => $_SERVER['REQUEST_METHOD'],
    'headers' => getallheaders()
]);
