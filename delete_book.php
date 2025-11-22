<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get user data to verify admin status
$userId = $_SESSION['user_id'];
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$currentUser = $result->fetch_assoc();

// Check if user is admin
if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']) {
    header("Location: index.php");
    exit();
}

// Verify book ID was provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    // Set error directly in the URL as a query parameter
    header("Location: manage_books.php?error=" . urlencode("No book ID provided."));
    exit();
}

$bookId = $_GET['id'];

// Start transaction
$conn->begin_transaction();

try {
    // Check if the book exists and get information
    $checkBookQuery = "SELECT * FROM library_items WHERE id = ?";
    $stmt = $conn->prepare($checkBookQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Book not found.");
    }
    
    $book = $result->fetch_assoc();
    
    // Check if book is currently borrowed
    $checkBorrowedQuery = "SELECT * FROM borrowed_items WHERE itemId = ? AND returned = 0";
    $stmt = $conn->prepare($checkBorrowedQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $borrowedResult = $stmt->get_result();
    
    if ($borrowedResult->num_rows > 0) {
        throw new Exception("Cannot delete book as it is currently borrowed.");
    }
    
    // Delete related reservations first (to maintain referential integrity)
    $deleteReservationsQuery = "DELETE FROM reservations WHERE itemId = ?";
    $stmt = $conn->prepare($deleteReservationsQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    
    // Delete past borrowing records
    $deleteBorrowedQuery = "DELETE FROM borrowed_items WHERE itemId = ?";
    $stmt = $conn->prepare($deleteBorrowedQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    
    // Delete the book
    $deleteBookQuery = "DELETE FROM library_items WHERE id = ?";
    $stmt = $conn->prepare($deleteBookQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    
    // Check if deletion was successful
    if ($stmt->affected_rows === 0) {
        throw new Exception("Failed to delete book.");
    }
    
    // If book has a cover image that's not an SVG, delete the file
    if ($book['cover'] && strpos($book['cover'], 'data:image/svg') === false && file_exists($book['cover'])) {
        unlink($book['cover']);
    }
    
    // Commit the transaction
    $conn->commit();
    
    // Set success message in URL
    header("Location: manage_books.php?success=" . urlencode("Book deleted successfully."));
    exit();
    
} catch (Exception $e) {
    // Rollback the transaction in case of error
    $conn->rollback();
    
    // Set error message in URL
    header("Location: manage_books.php?error=" . urlencode("Error: " . $e->getMessage()));
    exit();
}
?>