<?php
session_start();
require_once 'database.php';
require_once 'encryption_utils.php';
require_once 'mail_utils.php'; // Include the new mail utilities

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

// Function to generate borrow code
function generateBorrowCode()
{
    $prefix = "CMU";
    $randomPart = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
    return $prefix . "" . $randomPart;
}

// Handle reservation approval
if (isset($_GET['approve']) && is_numeric($_GET['approve'])) {
    $reservationId = $_GET['approve'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get reservation info with user email
        $getReservation = "SELECT r.userId, r.itemId, i.title, u.email, u.firstName, u.lastName 
                          FROM reservations r 
                          JOIN library_items i ON r.itemId = i.id 
                          JOIN users u ON r.userId = u.id 
                          WHERE r.id = ?";

        $stmt = $conn->prepare($getReservation);
        $stmt->bind_param("i", $reservationId);
        $stmt->execute();
        $result = $stmt->get_result();
        $reservation = $result->fetch_assoc();

        if ($reservation) {
            // Generate a borrow code using the new function
            $borrowCode = generateBorrowCode();

            // Update reservation status
            $updateReservation = "UPDATE reservations SET approved = 1 WHERE id = ?";
            $stmt = $conn->prepare($updateReservation);
            $stmt->bind_param("i", $reservationId);
            $stmt->execute();

            // Update item status
            $updateItem = "UPDATE library_items SET status = 'borrowed' WHERE id = ?";
            $stmt = $conn->prepare($updateItem);
            $stmt->bind_param("i", $reservation['itemId']);
            $stmt->execute();

            // Add to borrowed items with the borrow code
            $borrowDate = date('Y-m-d H:i:s');
            $dueDate = date('Y-m-d H:i:s', strtotime('+14 days')); // Set due date to 14 days from now

            $addBorrowed = "INSERT INTO borrowed_items (userId, itemId, borrowDate, dueDate, returned, borrow_code) VALUES (?, ?, ?, ?, 0, ?)";
            $stmt = $conn->prepare($addBorrowed);
            $stmt->bind_param("iisss", $reservation['userId'], $reservation['itemId'], $borrowDate, $dueDate, $borrowCode);
            $stmt->execute();

            // Format name and date for email
            $userName = $reservation['firstName'] . ' ' . $reservation['lastName'];
            $formattedDueDate = date('F j, Y', strtotime($dueDate));

            // Send reservation approval email
            $emailSent = sendReservationApprovalNotification(
                $reservation['email'],
                $userName,
                $reservation['title'],
                $formattedDueDate,
                $borrowCode
            );

            // Commit transaction
            $conn->commit();

            // Redirect with email status parameter
            header("Location: approve_reservations.php?success=1&email=" . ($emailSent ? '1' : '0'));
            exit();
        }
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $error = "Error approving reservation: " . $e->getMessage();
    }
}

// Handle reservation rejection
if (isset($_GET['reject']) && is_numeric($_GET['reject'])) {
    $reservationId = $_GET['reject'];

    // Delete the reservation
    $deleteReservation = "DELETE FROM reservations WHERE id = ?";
    $stmt = $conn->prepare($deleteReservation);
    $stmt->bind_param("i", $reservationId);

    if ($stmt->execute()) {
        header("Location: approve_reservations.php?rejected=1");
        exit();
    } else {
        $error = "Error rejecting reservation";
    }
}

// Get pending reservations
$pendingQuery = "SELECT r.*, u.firstName, u.lastName, i.cover, u.studentNumber, i.title, i.author, i.category 
                FROM reservations r 
                JOIN users u ON r.userId = u.id 
                JOIN library_items i ON r.itemId = i.id 
                WHERE r.approved = 0 
                ORDER BY r.reservationDate ASC";
$stmt = $conn->prepare($pendingQuery);
$stmt->execute();
$pendingResult = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approve Reservations</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/approve.css">
    <link rel="stylesheet" type="text/css" href="css/reservations.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="admin-user">
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="index.php" style="text-decoration: none; color: inherit;">
                    <div class="logo" style="cursor: pointer;">
                        <img src="cmulogo.png" alt="CMU Logo" width="30" height="30">
                        <span>CMU Library</span>
                    </div>
                </a>
                <button class="mobile-toggle" aria-label="Toggle navigation">
                    <div class="hamburger">
                        <span class="bar"></span>
                        <span class="bar"></span>
                        <span class="bar"></span>
                    </div>
                </button>
                <div class="nav-links">
                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <a href="books.php" class="nav-books">Home</a>
                    <?php endif; ?>

                    <?php if (isset($currentUser['isAdmin']) && $currentUser['isAdmin']): ?>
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
            <div class="sidebar" id="sidebar"
                style="<?php echo (!$isLoggedIn || (isset($_GET['login']) || isset($_GET['register']))) ? 'display: none;' : ''; ?>">
                <ul class="sidebar-menu">
                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <li>
                            <a href="available_items.php" id="availableItemsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'available_items.php') !== false ? 'class="active"' : ''; ?>>
                                <i class="fa fa-list"></i> Available Items
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="borrowed_items.php" id="borrowedItemsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'borrowed_items.php') !== false ? 'class="active"' : ''; ?>>
                            <i class="fa fa-exchange-alt"></i> Borrowed Items
                        </a>
                    </li>

                    <?php if (isset($currentUser['isAdmin']) && $currentUser['isAdmin']): ?>
                        <li>
                            <a href="pending_returns.php" id="pendingReturnsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'pending_returns.php') !== false ? 'class="active"' : ''; ?>>
                                <i class="fa fa-undo-alt"></i> Pending Returns
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <li>
                            <a href="reservations.php" id="reservationsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'reservations.php') !== false ? 'class="active"' : ''; ?>>
                                <i class="fa fa-clock"></i> Reservations
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (isset($currentUser['isAdmin']) && $currentUser['isAdmin']): ?>
                        <li>
                            <a href="approve_reservations.php" id="approveReservationsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'approve_reservations.php') !== false ? 'class="active"' : ''; ?>>
                                <i class="fa fa-calendar-check"></i> Reservation List
                            </a>
                        </li>

                        <li>
                            <a href="manage_books.php" id="manageBooksLink" <?php echo strpos($_SERVER['PHP_SELF'], 'manage_books.php') !== false ? 'class="active"' : ''; ?>>
                                <i class="fa fa-book"></i> Manage Books
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="account_settings.php" id="accountSettingsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'account_settings.php') !== false ? 'class="active"' : ''; ?>>
                            <i class="fa fa-cog"></i> Account Settings
                        </a>
                    </li>

                </ul>

                <!-- sidebar footer for mobile view -->
                <div
                    class="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'admin-user' : 'student-user'; ?>">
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
                <div class="approve-reservations-page" id="approveReservationsPage">
                    <div class="section-header">
                        <h2>Pending Reservation Requests</h2>
                    </div>

                    <div id="pendingReservationsContent">
                        <?php
                        if ($pendingResult->num_rows > 0) {
                            // Desktop View
                            echo '<div class="desktop-view">';
                            echo '<div class="table-container">';
                            echo '<table class="reservation-table">';
                            echo '<thead>';
                            echo '<tr>';
                            echo '<th>Cover</th>';
                            echo '<th>Book Details</th>';
                            echo '<th>Reserver</th>';
                            echo '<th>Category</th>';
                            echo '<th>Reservation Date</th>';
                            echo '<th>Actions</th>';
                            echo '</tr>';
                            echo '</thead>';
                            echo '<tbody>';

                            while ($reservation = $pendingResult->fetch_assoc()) {
                                echo '<tr>';

                                echo '<td>';
                                if (isset($reservation['cover'])) {
                                    if (strpos($reservation['cover'], 'data:image/svg') !== false) {
                                        echo '<img src="' . $reservation['cover'] . '" alt="Book Cover" class="table-cover-image">';
                                    } else {
                                        echo '<img src="' . htmlspecialchars($reservation['cover']) . '" alt="Book Cover" class="table-cover-image">';
                                    }
                                } else {
                                    echo '<img src="image/placeholder-cover.jpg" alt="Book Cover" class="table-cover-image">';
                                }
                                echo '</td>';

                                echo '<td class="book-details-cell">';
                                $titleMaxLength = 50;
                                $title = htmlspecialchars($reservation['title']);
                                $displayTitle = (strlen($title) > $titleMaxLength) ? substr($title, 0, $titleMaxLength) . '...' : $title;

                                $authorMaxLength = 40;
                                $author = htmlspecialchars($reservation['author']);
                                $displayAuthor = (strlen($author) > $authorMaxLength) ? substr($author, 0, $authorMaxLength) . '...' : $author;

                                echo '<div class="book-title" title="' . $title . '">' . $displayTitle . '</div>';
                                echo '<div class="book-author" title="' . $author . '">' . $displayAuthor . '</div>';
                                echo '</td>';

                                echo '<td class="student-info">';
                                echo '<center><span class="student-name">' . htmlspecialchars($reservation['firstName'] . ' ' . $reservation['lastName']) . '</span></center>';
                                echo '<center><span class="student-number">' . htmlspecialchars($reservation['studentNumber']) . '</span></center>';
                                echo '</td>';

                                echo '<td>';
                                echo '<center>' . ucfirst(htmlspecialchars($reservation['category'])) . '</center>';
                                echo '</td>';
                                echo '<td>';
                                echo '<center>' . date('M d, Y', strtotime($reservation['reservationDate'])) . '<br>' . date('h:i A', strtotime($reservation['reservationDate'])) . '</center>';
                                echo '</td>';

                                echo '<td style="vertical-align: middle; text-align: center;">';
                                echo '<div class="action-buttons">';
                                echo '<a href="approve_reservations.php?approve=' . $reservation['id'] . '" class="btn btn-primary approve-btn" data-title="' . htmlspecialchars($reservation['title']) . '">Approve</a> ';
                                echo '<a href="approve_reservations.php?reject=' . $reservation['id'] . '" class="btn reject-btn" data-title="' . htmlspecialchars($reservation['title']) . '">Reject</a>';
                                echo '</div>';
                                echo '</td>';

                                echo '</tr>';
                            }

                            echo '</tbody>';
                            echo '</table>';
                            echo '</div>';
                            echo '</div>';

                            // Reset the result to iterate again for mobile view
                            $stmt->execute();
                            $pendingResult = $stmt->get_result();

                            // Mobile View
                            echo '<div class="mobile-view">';
                            while ($reservation = $pendingResult->fetch_assoc()) {
                                echo '<div class="mobile-admin-card">';

                                // Card Header with Cover and Title
                                echo '<div class="mobile-card-header">';

                                // Cover image
                                if (isset($reservation['cover'])) {
                                    if (strpos($reservation['cover'], 'data:image/svg') !== false) {
                                        echo '<img src="' . $reservation['cover'] . '" alt="Book Cover" class="mobile-card-cover">';
                                    } else {
                                        echo '<img src="' . htmlspecialchars($reservation['cover']) . '" alt="Book Cover" class="mobile-card-cover">';
                                    }
                                } else {
                                    echo '<img src="image/placeholder-cover.jpg" alt="Book Cover" class="mobile-card-cover">';
                                }

                                // Title and Author
                                echo '<div>';
                                $titleMaxLength = 40;
                                $title = htmlspecialchars($reservation['title']);
                                $displayTitle = (strlen($title) > $titleMaxLength) ? substr($title, 0, $titleMaxLength) . '...' : $title;

                                $authorMaxLength = 30;
                                $author = htmlspecialchars($reservation['author']);
                                $displayAuthor = (strlen($author) > $authorMaxLength) ? substr($author, 0, $authorMaxLength) . '...' : $author;

                                echo '<div class="mobile-card-title">' . $displayTitle . '</div>';
                                echo '<div class="mobile-card-author">' . $displayAuthor . '</div>';
                                echo '</div>';

                                echo '</div>'; // End card header

                                // Card Details
                                echo '<div class="mobile-card-details">';

                                // Reserver
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Reserver:</div>';
                                echo '<div class="mobile-detail-value">'
                                    . '<span style="color: blue;">' . htmlspecialchars($reservation['firstName'] . ' ' . $reservation['lastName']) . '</span><br>'
                                    . htmlspecialchars($reservation['studentNumber']) .
                                    '</div>';

                                echo '</div>';

                                // Category
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Category:</div>';
                                echo '<div class="mobile-detail-value">' . ucfirst(htmlspecialchars($reservation['category'])) . '</div>';
                                echo '</div>';

                                // Reserved On
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Reserved On:</div>';
                                echo '<div class="mobile-detail-value">' . date('M d, Y', strtotime($reservation['reservationDate'])) . '<br>' . date('h:i A', strtotime($reservation['reservationDate'])) . '</div>';
                                echo '</div>';

                                echo '</div>'; // End card details

                                // Card Actions
                                echo '<div class="mobile-admin-actions">';
                                echo '<a href="approve_reservations.php?approve=' . $reservation['id'] . '" class="approve-btn-mobile" data-title="' . htmlspecialchars($reservation['title']) . '">Approve</a>';
                                echo '<a href="approve_reservations.php?reject=' . $reservation['id'] . '" class="reject-btn-mobile" data-title="' . htmlspecialchars($reservation['title']) . '">Reject</a>';
                                echo '</div>';

                                echo '</div>'; // End mobile card
                            }
                            echo '</div>'; // Close mobile view
                        } else {
                            echo '<div class="empty-state-container">';
                            echo '<div class="empty-state-message">';
                            echo '<p>No pending reservation requests at this time.</p>';
                            echo '</div>';
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Show SweetAlert2 based on URL parameters
            <?php if (isset($_GET['success']) && isset($_GET['email'])): ?>
                Swal.fire({
                    title: 'Success!',
                    text: 'Reservation has been approved successfully. The item has been added to the student\'s borrowed items. <?php echo $_GET['email'] == '1' ? 'A confirmation email has been sent to the student.' : 'However, the confirmation email could not be sent.' ?>',
                    icon: 'success',
                    confirmButtonColor: '#4361ee'
                }).then(() => {
                    // Remove the parameter from URL after displaying the message
                    const url = new URL(window.location.href);
                    url.searchParams.delete('success');
                    url.searchParams.delete('email');
                    window.history.replaceState({}, document.title, url);
                });
            <?php endif; ?>

            <?php if (isset($_GET['rejected'])): ?>
                Swal.fire({
                    title: 'Success!',
                    text: 'Reservation has been rejected.',
                    icon: 'success',
                    confirmButtonColor: '#4361ee'
                }).then(() => {
                    // Remove the parameter from URL after displaying the message
                    const url = new URL(window.location.href);
                    url.searchParams.delete('rejected');
                    window.history.replaceState({}, document.title, url);
                });
            <?php endif; ?>

            <?php if (isset($error)): ?>
                Swal.fire({
                    title: 'Error!',
                    text: '<?php echo $error; ?>',
                    icon: 'error',
                    confirmButtonColor: '#4361ee'
                });
            <?php endif; ?>

            // Handle approve button clicks with SweetAlert2
            const approveBtns = document.querySelectorAll('a[href^="approve_reservations.php?approve="], .approve-btn-mobile');
            approveBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const bookTitle = this.getAttribute('data-title');
                    const approveUrl = this.getAttribute('href');

                    Swal.fire({
                        title: 'Approve Reservation',
                        text: `Are you sure you want to approve this reservation for "${bookTitle}"?`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#4361ee',
                        cancelButtonColor: '#6c757d',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Show loading state
                            Swal.fire({
                                title: 'Processing',
                                html: '<center>Please wait while we process your request...</center>',
                                allowOutsideClick: false,
                                didOpen: () => {
                                    Swal.showLoading();
                                }
                            });

                            // Navigate to the approve URL
                            window.location.href = approveUrl;
                        }
                    });
                });
            });

            // Handle reject button clicks with SweetAlert2
            const rejectBtns = document.querySelectorAll('.reject-btn, .reject-btn-mobile');
            rejectBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const bookTitle = this.getAttribute('data-title');
                    const rejectUrl = this.getAttribute('href');

                    Swal.fire({
                        title: 'Are you sure you want to reject this reservation?',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#f44336',
                        cancelButtonColor: '#6c757d',
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = rejectUrl;
                        }
                    });
                });
            });

            // Function to get URL parameters
            function getUrlParameter(name) {
                name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                var results = regex.exec(location.search);
                return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
            }
        });
    </script>
</body>

</html>