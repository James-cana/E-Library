<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if an item ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$userId = $_SESSION['user_id'];
$itemId = $_GET['id'];
$message = '';

// Get user information
$userQuery = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Skip borrow limit check for admin users
if (!$user['isAdmin']) {
    // Check how many books the user has currently borrowed
    $borrowedQuery = "SELECT COUNT(*) as borrowed_count FROM borrowed_items WHERE userId = ? AND returned = 0";
    $stmt = $conn->prepare($borrowedQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $borrowedResult = $stmt->get_result();
    $borrowedCount = $borrowedResult->fetch_assoc()['borrowed_count'];

    // If user has 2 or more books, prevent further borrowing or reserving
    if ($borrowedCount >= 2) {
        $message = "You have already borrowed 2 books. Please return at least one book before borrowing or reserving more.";
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Reservation Status</title>
            <link rel="icon" type="image/png" href="cmulogo.png">
            <link rel="stylesheet" type="text/css" href="css/styles.css">
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
            <style>
                body {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    background-color: #f8f9fa;
                }
                .redirect-text {
                    text-align: center;
                    margin-top: 20px;
                    color: #666;
                }
            </style>
        </head>
        <body>
            <div id="loading">
                <p class="redirect-text">Checking borrowing limits...</p>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        title: "Borrowing Limit Reached",
                        text: "<?php echo $message; ?>",
                        showConfirmButton: true,
                        confirmButtonColor: '#4361ee',
                        confirmButtonText: "View My Borrowed Items",
                        showCancelButton: true,
                        cancelButtonText: "Return to Library"
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = "borrowed_items.php";
                        } else {
                            window.location.href = "available_items.php";
                        }
                    });
                });
            </script>
        </body>
        </html>
        <?php
        exit();
    }
}

// Check if the item is available
$checkItem = "SELECT * FROM library_items WHERE id = ? AND status = 'available'";
$stmt = $conn->prepare($checkItem);
$stmt->bind_param("i", $itemId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Item is available, proceed with reservation
    $item = $result->fetch_assoc();

    $reservationDate = date('Y-m-d H:i:s');

    // Start transaction
    $conn->begin_transaction();

    try {
        // If user is admin, automatically approve the reservation and add to borrowed items
        $approved = ($user['isAdmin']) ? 1 : 0;

        // Add to reservations table
        $reserveQuery = "INSERT INTO reservations (userId, itemId, reservationDate, approved) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($reserveQuery);
        $stmt->bind_param("iisi", $userId, $itemId, $reservationDate, $approved);
        $stmt->execute();

        // Update item status based on approval
        if ($approved) {
            $status = 'borrowed';

            // Also add to borrowed items for admin
            $borrowDate = $reservationDate;
            $dueDate = date('Y-m-d H:i:s', strtotime('+7 days')); // Set due date to 7 days from now
            // Generate a unique borrow code if needed
            $borrowCode = uniqid('BRW', true);

            $addBorrowed = "INSERT INTO borrowed_items (userId, itemId, borrowDate, dueDate, returned, borrow_code) VALUES (?, ?, ?, ?, 0, ?)";
            $stmt = $conn->prepare($addBorrowed);
            $stmt->bind_param("iisss", $userId, $itemId, $borrowDate, $dueDate, $borrowCode);
            $stmt->execute();
        } else {
            $status = 'available'; // Keep as available until approved
        }

        $updateItem = "UPDATE library_items SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($updateItem);
        $stmt->bind_param("si", $status, $itemId);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        if ($user['isAdmin']) {
            $message = "You have successfully reserved and borrowed \"{$item['title']}\". The due date is " . date('M d, Y', strtotime('+7 days')) . ".";
        } else {
            $message = "Your reservation request for \"{$item['title']}\" has been submitted and is pending approval from a librarian.";
        }
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
    }
} else {
    $message = "This item is not available for reservation.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Status</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f8f9fa;
        }
        .redirect-text {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
    </style>
</head>

<body>
    <div id="loading">
        <p class="redirect-text">Processing your reservation...</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const message = "<?php echo addslashes($message); ?>";
            const isAdmin = <?php echo ($user['isAdmin']) ? 'true' : 'false'; ?>;
            
            Swal.fire({
                position: "center",
                icon: "<?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>",
                title: "Reservation Status",
                text: message,
                showConfirmButton: true,
                confirmButtonColor: '#4361ee',
                confirmButtonText: isAdmin ? "View Borrowed Items" : "View My Reservations",
                showCancelButton: true,
                cancelButtonText: "Return to Library"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = isAdmin ? "borrowed_items.php" : "reservations.php";
                } else {
                    window.location.href = "index.php";
                }
            });
        });
    </script>
</body>
</html>