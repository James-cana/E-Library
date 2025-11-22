<?php
session_start();
require_once 'database.php';

// Check if user is logged in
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

// Check if the request contains a valid borrowed item ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: borrowed_items.php?error=Invalid+request");
    exit();
}

$borrowId = $_GET['id'];

// Verify this borrow belongs to the current user (unless admin)
$verifyQuery = "SELECT b.*, i.title 
               FROM borrowed_items b 
               JOIN library_items i ON b.itemId = i.id 
               WHERE b.id = ? AND (b.userId = ? OR ? = 1)";
$stmt = $conn->prepare($verifyQuery);
$stmt->bind_param("iii", $borrowId, $userId, $currentUser['isAdmin']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header("Location: borrowed_items.php?error=Item+not+found+or+unauthorized");
    exit();
}

$borrowedItem = $result->fetch_assoc();

// If item has already been requested for return, redirect
if ($borrowedItem['return_pending']) {
    header("Location: borrowed_items.php?error=Return+already+requested+for+this+item");
    exit();
}

// Handle form submission via AJAX for SweetAlert2 integration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Set item as pending return
    $updateQuery = "UPDATE borrowed_items SET return_pending = 1, return_requested_date = NOW() WHERE id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $borrowId);

    if ($stmt->execute()) {
        // For AJAX response - return JSON
        if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => "Return request for \"{$borrowedItem['title']}\" has been submitted. Please bring the book to the library and show your QR code for quick processing."
            ]);
            exit();
        }

        // For regular form submission - redirect with message
        $message = "Return request for \"{$borrowedItem['title']}\" has been submitted. Please bring the book to the library and show your QR code for quick processing.";
        header("Location: borrowed_items.php?message=" . urlencode($message));
        exit();
    } else {
        // For AJAX response
        if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => "Could not process return request"
            ]);
            exit();
        }

        // For regular form submission
        header("Location: borrowed_items.php?error=Could+not+process+return+request");
        exit();
    }
}

// For AJAX requests to get item details
if (isset($_GET['ajax']) && $_GET['ajax'] == 1 && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'item' => [
            'id' => $borrowedItem['id'],
            'title' => $borrowedItem['title'],
            'borrowDate' => date('M d, Y', strtotime($borrowedItem['borrowDate'])),
            'dueDate' => date('M d, Y', strtotime($borrowedItem['dueDate'])),
        ]
    ]);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Return</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/pending_returns.css">
</head>

<body class="<?php echo $currentUser['isAdmin'] ? 'admin-user' : 'student-user'; ?>">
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
                    <?php if (!$currentUser['isAdmin']): ?>
                        <a href="index.php" class="nav-books">Home</a>
                    <?php endif; ?>

                    <?php if ($currentUser['isAdmin']): ?>
                        <a href="http://localhost/phpmyadmin/index.php?route=/database/structure&db=library_system"
                            class="nav-books">Database</a>
                    <?php endif; ?>

                    <a href="about_us.php" class="nav-books">About Us</a>
                </div>
                <div class="user-auth">
                    <div class="user-welcome">
                        <span id="userName"><?php echo htmlspecialchars($currentUser['firstName']); ?>
                            <?php echo htmlspecialchars($currentUser['lastName']); ?></span>
                        <a href="logout.php" class="btn btn-outline" id="logoutBtn">Logout</a>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container" style="display: flex; gap: 20px; flex-wrap: wrap;">
            <!-- Sidebar Navigation -->
            <div class="sidebar" id="sidebar">
                <ul class="sidebar-menu">
                    <?php if (!$currentUser['isAdmin']): ?>
                        <li>
                            <a href="available_items.php" id="availableItemsLink">
                                <span>📋</span> Available Items
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="borrowed_items.php" id="borrowedItemsLink">
                            <span>🛒</span> Borrowed Items
                        </a>
                    </li>

                    <?php if ($currentUser['isAdmin']): ?>
                        <li>
                            <a href="pending_returns.php" id="pendingReturnsLink">
                                <span>🔄</span> Pending Returns
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (!$currentUser['isAdmin']): ?>
                        <li>
                            <a href="reservations.php" id="reservationsLink">
                                <span>🕒</span> Reservations
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($currentUser['isAdmin']): ?>
                        <li>
                            <a href="approve_reservations.php" id="approveReservationsLink">
                                <span>✓</span> Approve Reservations
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if ($currentUser['isAdmin']): ?>
                        <li>
                            <a href="manage_books.php" id="manageBooksLink">
                                <span>📚</span> Manage Books
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="account_settings.php" id="accountSettingsLink">
                            <span>⚙️</span> Account Settings
                        </a>
                    </li>
                </ul>

                <!-- sidebar footer for mobile view -->
                <div class="<?php echo $currentUser['isAdmin'] ? 'admin-user' : 'student-user'; ?>">
                    <div class="sidebar-footer">
                        <div class="user-welcome">
                            <span id="userNameMobile"><?php echo htmlspecialchars($currentUser['firstName']); ?>
                                <?php echo htmlspecialchars($currentUser['lastName']); ?></span>
                            <a href="logout.php" class="btn btn-primary" id="logoutBtnMobile">Logout</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <div class="section-header">
                    <h2>Request Book Return</h2>
                </div>

                <div class="return-form">
                    <div class="return-title">Return Request for:</div>
                    <div class="return-details">
                        <div class="return-detail-item">
                            <span class="return-detail-label">Title:</span>
                            <?php echo htmlspecialchars($borrowedItem['title']); ?>
                        </div>
                        <div class="return-detail-item">
                            <span class="return-detail-label">Borrow Date:</span>
                            <?php echo date('M d, Y', strtotime($borrowedItem['borrowDate'])); ?>
                        </div>
                        <div class="return-detail-item">
                            <span class="return-detail-label">Due Date:</span>
                            <?php echo date('M d, Y', strtotime($borrowedItem['dueDate'])); ?>
                        </div>
                    </div>

                    <div class="return-note">
                        <p>By requesting a return, you're indicating that you are ready to return this item to the
                            library. Once approved, the item will be marked as returned in the system.</p>
                    </div>

                    <div class="qr-note">
                        <div class="qr-icon">📱</div>
                        <div>
                            <p><strong>Quick Return Tip:</strong> Show your QR code to the librarian when returning the
                                book for faster processing!</p>
                        </div>
                    </div>

                    <div class="button-container">
                        <a href="borrowed_items.php" class="btn btn-outline">Cancel</a>
                        <form method="post" action="">
                            <button type="submit" class="btn btn-primary">Confirm Return Request</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
</body>

</html>