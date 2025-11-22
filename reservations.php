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

// Get reservations
$reservationsQuery = "SELECT r.*, i.title, i.author, i.category, i.year, i.cover 
                     FROM reservations r 
                     JOIN library_items i ON r.itemId = i.id 
                     WHERE r.userId = ? 
                     ORDER BY r.reservationDate DESC";
$stmt = $conn->prepare($reservationsQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$reservationsResult = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservations</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/reservations.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* Additional styles to match approve_reservations.php */
        @media (max-width: 768px) {
            .book-details-cell {
                min-width: 150px;
            }
        }
    </style>
</head>

<body
    class="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'admin-user' : 'student-user'; ?>">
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
                        <a href="index.php" class="nav-books">Home</a>
                    <?php endif; ?>
                    <a href="about_us.php" class="nav-books">About Us</a>
                </div>
                <div class="user-auth">
                    <div class="user-welcome">
                        <span id="userName"><?php echo htmlspecialchars($currentUser['firstName']); ?>
                            <?php echo htmlspecialchars($currentUser['lastName']); ?></span>
                        <?php if ($currentUser['isAdmin']): ?>
                        <?php endif; ?>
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
                <div class="reservations-page" id="reservationsPage">
                    <div class="section-header">
                        <h2>Your Reservations</h2>
                    </div>

                    <?php
                    // Check the number of books borrowed by the user
                    if (!$currentUser['isAdmin']) { // Only show for non-admin users
                        $borrowStatusQuery = "SELECT COUNT(*) as borrowed_count FROM borrowed_items WHERE userId = ? AND returned = 0";
                        $stmt = $conn->prepare($borrowStatusQuery);
                        $stmt->bind_param("i", $userId);
                        $stmt->execute();
                        $borrowStatusResult = $stmt->get_result();
                        $borrowedCount = $borrowStatusResult->fetch_assoc()['borrowed_count'];

                        // Determine if the user has reached their borrowing limit
                        $hasReachedBorrowLimit = $borrowedCount >= 2;
                        ?>

                        <div class="borrow-status">
                            <p>
                                You currently have <span class="status-count"
                                    style="font-weight: bold; color: <?php echo $hasReachedBorrowLimit ? '#c62828' : '#2e7d32'; ?>;"><?php echo $borrowedCount; ?>
                                    of 2</span>
                                books borrowed.
                            </p>
                            <?php if ($hasReachedBorrowLimit): ?>
                                <div class="note">
                                    <strong>Note:</strong> To borrow a book again, you must first <a
                                        href="borrowed_items.php">return</a> at least one currently
                                    borrowed item.
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php } ?>

                    <div id="reservationsContent">
                        <?php
                        // Store pending reservations to check if we have any
                        $pendingCount = 0;
                        $reservationRows = [];

                        // Process all reservations and count pending ones
                        if ($reservationsResult->num_rows > 0) {
                            while ($reservation = $reservationsResult->fetch_assoc()) {
                                // Skip approved reservations - they should now be in borrowed items
                                if ($reservation['approved']) {
                                    continue;
                                }

                                $pendingCount++;
                                $reservationRows[] = $reservation;
                            }
                        }

                        // Display pending reservations if any exist
                        if ($pendingCount > 0) {
                            // Desktop View
                            echo '<div class="desktop-view">';
                            echo '<div class="table-container">';
                            echo '<table class="reservations-table">';
                            echo '<thead>';
                            echo '<tr>';
                            echo '<th>Cover</th>';
                            echo '<th>Book Details</th>';
                            echo '<th>Category</th>';
                            echo '<th>Reserved On</th>';
                            echo '<th>Status</th>';
                            echo '<th>Action</th>';
                            echo '</tr>';
                            echo '</thead>';
                            echo '<tbody>';

                            // Output all the stored rows
                            foreach ($reservationRows as $reservation) {
                                echo '<tr>';

                                // Cover image column
                                echo '<td>';
                                if (isset($reservation['cover'])) {
                                    if (strpos($reservation['cover'], 'data:image/svg') !== false) {
                                        // It's an SVG, display directly
                                        echo '<img src="' . $reservation['cover'] . '" alt="Book Cover" class="table-cover-image">';
                                    } else {
                                        // It's a file path
                                        echo '<img src="' . htmlspecialchars($reservation['cover']) . '" alt="Book Cover" class="table-cover-image">';
                                    }
                                } else {
                                    // If cover isn't available in the reservation data, show a placeholder
                                    echo '<img src="image/placeholder-cover.jpg" alt="Book Cover" class="table-cover-image">';
                                }
                                echo '</td>';

                                // Book details column
                                echo '<td class="book-details-cell">';
                                // Limit title to reasonable length and add ellipsis if needed
                                $titleMaxLength = 50;
                                $title = htmlspecialchars($reservation['title']);
                                $displayTitle = (strlen($title) > $titleMaxLength) ? substr($title, 0, $titleMaxLength) . '...' : $title;

                                // Limit author to reasonable length and add ellipsis if needed
                                $authorMaxLength = 40;
                                $author = htmlspecialchars($reservation['author']);
                                $displayAuthor = (strlen($author) > $authorMaxLength) ? substr($author, 0, $authorMaxLength) . '...' : $author;

                                echo '<div class="book-title" title="' . $title . '">' . $displayTitle . '</div>';
                                echo '<div class="book-author" title="' . $author . '">' . $displayAuthor . '</div>';
                                echo '</td>';

                                // Category column
                                echo '<td><center>' . ucfirst(htmlspecialchars($reservation['category'])) . '</center></td>';

                                // Reservation date column
                                echo '<td><center>' . date('M d, Y', strtotime($reservation['reservationDate'])) . '<br>' . date('h:i A', strtotime($reservation['reservationDate'])) . '</center></td>';

                                // Status column
                                echo '<td><center><span class="status-badge status-pending">PENDING RETURN</span></center></td>';

                                // Action column
                                echo '<td><center><a href="cancel_reservation.php?id=' . $reservation['id'] . '" class="cancel-btn">Cancel reservation</a></center></td>';

                                echo '</tr>';
                            }

                            echo '</tbody>';
                            echo '</table>';
                            echo '</div>'; // Close the table container
                            echo '</div>'; // Close the desktop view
                            
                            // Mobile View
                            echo '<div class="mobile-view">';
                            foreach ($reservationRows as $reservation) {
                                echo '<div class="mobile-card">';
                                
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
                                
                                // Status
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Status:</div>';
                                echo '<div class="mobile-detail-value"><span class="status-badge status-pending">PENDING RETURN</span></div>';
                                echo '</div>';
                                
                                echo '</div>'; // End card details
                                
                                // Card Actions
                                echo '<div class="mobile-card-actions">';
                                echo '<a href="cancel_reservation.php?id=' . $reservation['id'] . '" class="cancel-btn">Cancel reservation</a>';
                                echo '</div>';
                                
                                echo '</div>'; // End mobile card
                            }
                            echo '</div>'; // Close mobile view
                        } else {
                            echo '<div class="empty-state">';
                            echo '<p style="margin-top: 10px;">You don\'t have any pending reservations.</p><br>';
                            echo '<a href="available_items.php" class="btn btn-primary">Browse Available Books</a>';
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
        // Check for URL parameters that might indicate messages
        document.addEventListener('DOMContentLoaded', function () {
            // Function to get URL parameters
            function getUrlParameter(name) {
                name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
                var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
                var results = regex.exec(location.search);
                return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
            }

            // Check for success message
            const successMessage = getUrlParameter('message');
            if (successMessage) {
                Swal.fire({
                    title: 'Success!',
                    text: successMessage,
                    icon: 'success',
                    confirmButtonColor: '#4361ee'
                }).then(() => {
                    // Remove the parameter from URL after displaying the message
                    const url = new URL(window.location.href);
                    url.searchParams.delete('message');
                    window.history.replaceState({}, document.title, url);
                });
            }

            // Check for error message
            const errorMessage = getUrlParameter('error');
            if (errorMessage) {
                Swal.fire({
                    title: 'Error!',
                    text: errorMessage,
                    icon: 'error',
                    confirmButtonColor: '#4361ee'
                }).then(() => {
                    // Remove the parameter from URL after displaying the message
                    const url = new URL(window.location.href);
                    url.searchParams.delete('error');
                    window.history.replaceState({}, document.title, url);
                });
            }

            // Add event listeners to cancel buttons
            const cancelButtons = document.querySelectorAll('.cancel-btn');
            cancelButtons.forEach(btn => {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    const href = this.getAttribute('href');

                    Swal.fire({
                        title: 'Cancel Reservation',
                        text: 'Are you sure you?',
                        imageUrl: 'image/icons/cancel.png',
                        imageWidth: 100,
                        imageHeight: 100,
                        showCancelButton: true,
                        confirmButtonColor: '#f94144',
                        cancelButtonColor: '#4361ee',
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'No'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = href;
                        }
                    });
                });
            });
        });
    </script>

</body>

</html>