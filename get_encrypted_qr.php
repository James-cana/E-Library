<?php
session_start();
require_once 'database.php';
require_once 'encryption_utils.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit();
}

// Get the request data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['borrow_code']) || !isset($data['item_id']) || !isset($data['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Missing required data']);
    exit();
}

// Get the data
$borrowCode = $data['borrow_code'];
$itemId = $data['item_id'];
$userId = $data['user_id'];

// Use the same encryption function as in borrow.php
$encryptedData = encryptBorrowData($borrowCode, $itemId, $userId);

// Return the encrypted data
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'encrypted_data' => $encryptedData
]);
?>