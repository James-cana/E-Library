<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in']);
        exit();
    } else {
        header("Location: index.php");
        exit();
    }
}

// Get user data
$userId = $_SESSION['user_id'];
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$currentUser = $result->fetch_assoc();

// Check if borrow ID is provided
if (!isset($_GET['id'])) {
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'No item specified']);
        exit();
    } else {
        header("Location: borrowed_items.php?error=No item specified");
        exit();
    }
}

$borrowId = intval($_GET['id']);

// Verify the user owns this borrowed item or is an admin
$verifyQuery = "SELECT b.*, i.title FROM borrowed_items b 
                JOIN library_items i ON b.itemId = i.id 
                WHERE b.id = ? AND (b.userId = ? OR ? = 1)";
$stmt = $conn->prepare($verifyQuery);
$isAdmin = $currentUser['isAdmin'] ? 1 : 0;
$stmt->bind_param("iii", $borrowId, $userId, $isAdmin);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'Item not found or you don\'t have permission']);
        exit();
    } else {
        header("Location: borrowed_items.php?error=Item not found or you don't have permission");
        exit();
    }
}

$borrowedItem = $result->fetch_assoc();

// Verify the item is currently in pending return status
if ($borrowedItem['return_pending'] != 1) {
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'This item is not pending return']);
        exit();
    } else {
        header("Location: borrowed_items.php?error=This item is not pending return");
        exit();
    }
}

// If this is an AJAX request just to get item details (GET request)
if (isset($_GET['ajax']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => true,
        'item' => [
            'title' => $borrowedItem['title'],
            'borrowDate' => date('M d, Y', strtotime($borrowedItem['borrowDate'])),
            'dueDate' => date('M d, Y', strtotime($borrowedItem['dueDate'])),
        ]
    ]);
    exit();
}

// Only process cancel operation on POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Update the borrowed_items table to remove pending status
    $updateQuery = "UPDATE borrowed_items SET 
                    return_pending = 0, 
                    return_requested_date = NULL
                    WHERE id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $borrowId);
    $success = $stmt->execute();

    if ($success) {
        // Log the cancel action
        $logQuery = "INSERT INTO system_logs (userId, action, itemId, details, timestamp) 
                    VALUES (?, 'cancel_return', ?, ?, NOW())";
        $details = "Cancelled return request for item: " . $borrowedItem['title'];
        $stmt = $conn->prepare($logQuery);
        $stmt->bind_param("iis", $userId, $borrowedItem['itemId'], $details);
        $stmt->execute();

        if (isset($_GET['ajax'])) {
            echo json_encode(['success' => true, 'message' => 'Return request cancelled successfully']);
        } else {
            header("Location: borrowed_items.php?message=Return request cancelled successfully");
        }
    } else {
        if (isset($_GET['ajax'])) {
            echo json_encode(['success' => false, 'message' => 'Error cancelling return request']);
        } else {
            header("Location: borrowed_items.php?error=Error cancelling return request");
        }
    }
} else {
    // If not a POST request and not just getting item details, redirect
    if (isset($_GET['ajax'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    } else {
        header("Location: borrowed_items.php?error=Invalid request method");
    }
    exit();
}
