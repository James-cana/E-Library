<?php
session_start();
require_once 'database.php';
require_once 'encryption_utils.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

// Get user data
$userId = $_SESSION['user_id'];
$userQuery = "SELECT isAdmin FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$currentUser = $result->fetch_assoc();

// Verify user is admin
if (!$currentUser['isAdmin']) {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit();
}

// Handle two possible scenarios: encrypted data or plain borrow code
if (isset($_POST['encrypted_data'])) {
    // Handle encrypted QR code data
    $encryptedData = $_POST['encrypted_data'];

    // Attempt to decrypt and validate
    $payload = decryptBorrowData($encryptedData);

    if ($payload === false) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid or tampered QR code data'
        ]);
        exit();
    }

    // Get the borrow code from the decrypted payload
    $borrowCode = $payload['code'];

    // Find the borrow record with detailed information
    $findQuery = "SELECT b.*, i.title, i.id as item_id, u.firstName, u.lastName, u.studentNumber, u.id as user_id 
                FROM borrowed_items b 
                JOIN library_items i ON b.itemId = i.id 
                JOIN users u ON b.userId = u.id
                WHERE b.borrow_code = ? AND b.returned = 0";
    $stmt = $conn->prepare($findQuery);
    $stmt->bind_param("s", $borrowCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $item = $result->fetch_assoc();

        // Verify that the payload data matches the database record
        if (!validateQrPayload($payload, $item)) {
            echo json_encode([
                'success' => false,
                'message' => 'QR code data does not match database records. Possible forgery detected.'
            ]);
            exit();
        }

        // Return the item details with additional security verification flag
        echo json_encode([
            'success' => true,
            'item' => $item,
            'secureVerification' => true
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid borrow code or item already returned'
        ]);
    }
} elseif (isset($_POST['borrow_code'])) {
    // Legacy support for direct borrow code entry
    $borrowCode = trim($_POST['borrow_code']);

    // Find the borrow record with detailed information
    $findQuery = "SELECT b.*, i.title, i.id as item_id, u.firstName, u.lastName, u.studentNumber, u.id as user_id 
                FROM borrowed_items b 
                JOIN library_items i ON b.itemId = i.id 
                JOIN users u ON b.userId = u.id
                WHERE b.borrow_code = ? AND b.returned = 0";
    $stmt = $conn->prepare($findQuery);
    $stmt->bind_param("s", $borrowCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $item = $result->fetch_assoc();

        // Return the item details
        echo json_encode([
            'success' => true,
            'item' => $item,
            'secureVerification' => false
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid borrow code or item already returned'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Missing required parameters'
    ]);
}
?>