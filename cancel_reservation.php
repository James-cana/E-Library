<?php
session_start();
require_once 'database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Check if a reservation ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: reservations.php");
    exit();
}

$userId = $_SESSION['user_id'];
$reservationId = $_GET['id'];
$message = '';

// Get reservation details
$reservationQuery = "SELECT r.*, i.title, i.status FROM reservations r 
                    JOIN library_items i ON r.itemId = i.id 
                    WHERE r.id = ? AND r.userId = ?";
$stmt = $conn->prepare($reservationQuery);
$stmt->bind_param("ii", $reservationId, $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Reservation found, proceed with cancellation
    $reservation = $result->fetch_assoc();
    $itemId = $reservation['itemId'];
    $approved = $reservation['approved'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Delete reservation
        $deleteQuery = "DELETE FROM reservations WHERE id = ?";
        $stmt = $conn->prepare($deleteQuery);
        $stmt->bind_param("i", $reservationId);
        $stmt->execute();

        // Only update item status if reservation was approved and item status is "reserved"
        if ($approved && $reservation['status'] == 'reserved') {
            $updateItem = "UPDATE library_items SET status = 'available' WHERE id = ?";
            $stmt = $conn->prepare($updateItem);
            $stmt->bind_param("i", $itemId);
            $stmt->execute();
        }

        // Commit transaction
        $conn->commit();

        $message = "You have successfully canceled your reservation for \"{$reservation['title']}\".";
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
    }
} else {
    $message = "This reservation was not found or doesn't belong to you.";
}

// Get user information for header display
$userQuery = "SELECT firstName, isAdmin FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$currentUser = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Cancellation</title>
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
        <p class="redirect-text">Processing your cancellation...</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const message = "<?php echo addslashes($message); ?>";
            const isAdmin = <?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'true' : 'false'; ?>;

            Swal.fire({
                position: "center",
                icon: "<?php echo strpos($message, 'Error') !== false ? 'error' : 'success'; ?>",
                title: "Reservation Cancellation",
                text: message,
                showConfirmButton: true,
                confirmButtonColor: '#4361ee',
                confirmButtonText: "View My Reservations",
                showCancelButton: true,
                cancelButtonText: "Return to Library"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "reservations.php";
                } else {
                    window.location.href = "index.php";
                }
            });
        });
    </script>
</body>

</html>