<?php
session_start();
require_once 'database.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Get user data
$userId = $_SESSION['user_id'];
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$currentUser = $result->fetch_assoc();

// Verify user is admin
if (!$currentUser['isAdmin']) {
    header("Location: index.php");
    exit();
}

// Check if a borrowed item ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: borrowed_items.php");
    exit();
}

$borrowedId = $_GET['id'];
$message = '';

// Get item details
$itemQuery = "SELECT b.*, i.title, i.id as itemId, u.firstName, u.lastName, u.studentNumber 
             FROM borrowed_items b 
             JOIN library_items i ON b.itemId = i.id 
             JOIN users u ON b.userId = u.id
             WHERE b.id = ? AND b.returned = 0";
$stmt = $conn->prepare($itemQuery);
$stmt->bind_param("i", $borrowedId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Item found, proceed with return
    $borrowedItem = $result->fetch_assoc();
    $itemId = $borrowedItem['itemId'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Mark as returned
        $updateBorrowed = "UPDATE borrowed_items SET returned = 1, return_pending = 0 WHERE id = ?";
        $stmt = $conn->prepare($updateBorrowed);
        $stmt->bind_param("i", $borrowedId);
        $stmt->execute();

        // Update item status to available
        $updateItem = "UPDATE library_items SET status = 'available' WHERE id = ?";
        $stmt = $conn->prepare($updateItem);
        $stmt->bind_param("i", $itemId);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        $message = "The item \"{$borrowedItem['title']}\" has been marked as returned from " .
            htmlspecialchars($borrowedItem['firstName'] . ' ' . $borrowedItem['lastName']) .
            " (" . htmlspecialchars($borrowedItem['studentNumber']) . ").";
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
    }
} else {
    $message = "This borrowed item was not found or has already been returned.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Item as Returned</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
</head>

<body>
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="index.php" style="text-decoration: none; color: inherit;">
                    <div class="logo" style="cursor: pointer;">
                        <img src="cmulogo.png" alt="CMU Logo" width="30" height="30">
                        <span>CMU Library</span>
                    </div>
                </a>
                <button class="mobile-toggle">☰</button>
                <div class="nav-links">
                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <a href="books.php" class="nav-books">Home</a>
                    <?php endif; ?>
                    <a href="about_us.php" class="nav-books">About Us</a>
                </div>
                <div class="user-auth">
                    <div class="user-welcome">
                        Welcome, <span id="userName"><?php echo htmlspecialchars($currentUser['firstName']); ?></span>!
                        <span class="admin-badge">(Admin)</span>
                        <a href="logout.php" class="btn btn-outline" id="logoutBtn">Logout</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="message-container">
            <div class="container">
                <div class="message-box">
                    <h2>Item Return Status</h2>
                    <p><?php echo $message; ?></p><br><br>
                    <div class="action-buttons">
                        <a href="borrowed_items.php" class="btn btn-primary">Back to Borrowed Items</a>
                        <a href="pending_returns.php" class="btn btn-primary">View Pending Returns</a>
                        <a href="index.php" class="btn btn-primary">Return to Library</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
</body>

</html>