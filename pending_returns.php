<?php
session_start();
require_once 'database.php';
require_once 'mail_utils.php';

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

// Handle return approval
if (isset($_GET['approve_return']) && is_numeric($_GET['approve_return'])) {
    $borrowId = $_GET['approve_return'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get borrow info with user email and book details
        $getBorrowInfo = "SELECT b.userId, b.itemId, b.borrowDate, b.dueDate, b.borrow_code, 
                          i.title, i.status, u.email, u.firstName, u.lastName 
                          FROM borrowed_items b 
                          JOIN library_items i ON b.itemId = i.id 
                          JOIN users u ON b.userId = u.id 
                          WHERE b.id = ? AND b.return_pending = 1";

        $stmt = $conn->prepare($getBorrowInfo);
        $stmt->bind_param("i", $borrowId);
        $stmt->execute();
        $result = $stmt->get_result();
        $borrowInfo = $result->fetch_assoc();

        if ($borrowInfo) {
            // Update borrowed_items status
            $updateBorrow = "UPDATE borrowed_items SET returned = 1, return_pending = 0 WHERE id = ?";
            $stmt = $conn->prepare($updateBorrow);
            $stmt->bind_param("i", $borrowId);
            $stmt->execute();

            // Update item status to available
            $updateItem = "UPDATE library_items SET status = 'available' WHERE id = ?";
            $stmt = $conn->prepare($updateItem);
            $stmt->bind_param("i", $borrowInfo['itemId']);
            $stmt->execute();

            // Current date/time for return date
            $returnDate = date('Y-m-d H:i:s');

            // Format name and date for email
            $userName = $borrowInfo['firstName'] . ' ' . $borrowInfo['lastName'];
            $formattedReturnDate = date('F j, Y', strtotime($returnDate));

            // Send return approval email
            $emailSent = sendReturnApprovalNotification(
                $borrowInfo['email'],
                $userName,
                $borrowInfo['title'],
                $formattedReturnDate
            );

            // Commit transaction
            $conn->commit();

            // Redirect with email status parameter
            header("Location: pending_returns.php?success=1&email=" . ($emailSent ? '1' : '0'));
            exit();
        } else {
            // Item not found or not pending return
            $error = "Item not found or not pending return";
        }
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $error = "Error approving return: " . $e->getMessage();
    }
}

// Handle deny return request
if (isset($_GET['action']) && $_GET['action'] === 'deny' && isset($_GET['id']) && is_numeric($_GET['id'])) {
    $borrowId = $_GET['id'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Get the book title for confirmation message
        $titleQuery = "SELECT i.title FROM borrowed_items b JOIN library_items i ON b.itemId = i.id WHERE b.id = ?";
        $stmt = $conn->prepare($titleQuery);
        $stmt->bind_param("i", $borrowId);
        $stmt->execute();
        $result = $stmt->get_result();
        $bookInfo = $result->fetch_assoc();

        // Just remove the pending status
        $updateBorrowed = "UPDATE borrowed_items SET return_pending = 0, return_requested_date = NULL WHERE id = ?";
        $stmt = $conn->prepare($updateBorrowed);
        $stmt->bind_param("i", $borrowId);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        $message = "The return request for \"{$bookInfo['title']}\" has been denied.";
        header("Location: pending_returns.php?message=" . urlencode($message));
        exit();
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $message = "Error: " . $e->getMessage();
        header("Location: pending_returns.php?error=" . urlencode($message));
        exit();
    }
}

// Get all pending returns
$pendingQuery = "SELECT b.*, i.title, i.author, i.category, i.year, i.cover, u.firstName, u.lastName, u.email, u.studentNumber 
                FROM borrowed_items b 
                JOIN library_items i ON b.itemId = i.id 
                JOIN users u ON b.userId = u.id
                WHERE b.return_pending = 1 AND b.returned = 0 
                ORDER BY b.return_requested_date ASC";
$stmt = $conn->prepare($pendingQuery);
$stmt->execute();
$pendingReturns = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Returns</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/pending_returns.css">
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
                <div class="admin-user">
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
                <div class="pending-table" id="pendingReturnsPage">
                    <div class="section-header">
                        <h2>Pending Book Returns</h2>
                    </div>

                    <div id="pendingReturnsContent">
                        <?php
                        if ($pendingReturns->num_rows > 0) {
                            // Desktop View
                            echo '<div class="desktop-view">';
                            echo '<div class="table-container">';
                            echo '<table class="returns-table">';
                            echo '<thead>';
                            echo '<tr>';
                            echo '<th>Cover</th>';
                            echo '<th>Book Details</th>';
                            echo '<th>Borrower</th>';
                            echo '<th>Borrow Date</th>';
                            echo '<th>Due Date</th>';
                            echo '<th>Return Requested</th>';
                            echo '<th>Actions</th>';
                            echo '</tr>';
                            echo '</thead>';
                            echo '<tbody>';

                            while ($return = $pendingReturns->fetch_assoc()) {
                                $requestDate = new DateTime($return['return_requested_date']);
                                $today = new DateTime();
                                $daysAgo = $today->diff($requestDate)->days;

                                echo '<tr>';

                                echo '<td>';
                                if (isset($return['cover'])) {
                                    if (strpos($return['cover'], 'data:image/svg') !== false) {
                                        echo '<img src="' . $return['cover'] . '" alt="Book Cover" class="table-cover-image">';
                                    } else {
                                        echo '<img src="' . htmlspecialchars($return['cover']) . '" alt="Book Cover" class="table-cover-image">';
                                    }
                                } else {
                                    echo '<img src="image/placeholder-cover.jpg" alt="Book Cover" class="table-cover-image">';
                                }
                                echo '</td>';

                                echo '<td class="book-details-cell">';
                                $titleMaxLength = 50;
                                $title = htmlspecialchars($return['title']);
                                $displayTitle = (strlen($title) > $titleMaxLength) ? substr($title, 0, $titleMaxLength) . '...' : $title;

                                $authorMaxLength = 40;
                                $author = htmlspecialchars($return['author']);
                                $displayAuthor = (strlen($author) > $authorMaxLength) ? substr($author, 0, $authorMaxLength) . '...' : $author;

                                echo '<div class="book-title" title="' . $title . '">' . $displayTitle . '</div>';
                                echo '<div class="book-author" title="' . $author . '">' . $displayAuthor . '</div>';
                                echo '</td>';

                                echo '<td class="student-info">';
                                echo '<center><span class="student-name">' . htmlspecialchars($return['firstName'] . ' ' . $return['lastName']) . '</span></center>';
                                echo '<center><span class="student-number">' . htmlspecialchars($return['studentNumber']) . '</span></center>';
                                echo '</td>';

                                echo '<td>';
                                echo '<center>' . date('M d, Y', strtotime($return['borrowDate'])) . '</center>';
                                echo '</td>';

                                echo '<td>';
                                $dueDate = strtotime($return['dueDate']);
                                $now = time();
                                $isOverdue = $dueDate < $now;
                                $dueDateClass = $isOverdue ? 'overdue' : '';

                                echo '<center class="' . $dueDateClass . '">' . date('M d, Y', $dueDate) . '</center>';
                                echo '</td>';

                                echo '<td>';
                                echo '<div style="text-align: center;">' . $requestDate->format('M d, Y H:i') . '</div>';
                                if ($daysAgo == 0) {
                                    echo '<center><div class="days-ago">Today</div></center>';
                                } else {
                                    echo '<center><div class="days-ago">' . $daysAgo . ' day' . ($daysAgo > 1 ? 's' : '') . ' ago</div></center>';
                                }
                                echo '</td>';

                                echo '<td style="vertical-align: middle; text-align: center;">';
                                echo '<div class="action-buttons">';
                                echo '<a href="pending_returns.php?approve_return=' . $return['id'] . '" class="btn btn-primary approve-btn" data-title="' . htmlspecialchars($return['title']) . '">Approve</a>';
                                echo '<button class="deny-btn" data-action="deny" data-id="' . $return['id'] . '" data-title="' . htmlspecialchars($return['title'], ENT_QUOTES) . '">Deny</button>';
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
                            $pendingReturns = $stmt->get_result();

                            // Mobile View
                            echo '<div class="mobile-view">';
                            while ($return = $pendingReturns->fetch_assoc()) {
                                $requestDate = new DateTime($return['return_requested_date']);
                                $today = new DateTime();
                                $daysAgo = $today->diff($requestDate)->days;

                                echo '<div class="mobile-admin-card">';

                                // Card Header with Cover and Title
                                echo '<div class="mobile-card-header">';

                                // Cover image
                                if (isset($return['cover'])) {
                                    if (strpos($return['cover'], 'data:image/svg') !== false) {
                                        echo '<img src="' . $return['cover'] . '" alt="Book Cover" class="mobile-card-cover">';
                                    } else {
                                        echo '<img src="' . htmlspecialchars($return['cover']) . '" alt="Book Cover" class="mobile-card-cover">';
                                    }
                                } else {
                                    echo '<img src="image/placeholder-cover.jpg" alt="Book Cover" class="mobile-card-cover">';
                                }

                                // Title and Author
                                echo '<div>';
                                $titleMaxLength = 40;
                                $title = htmlspecialchars($return['title']);
                                $displayTitle = (strlen($title) > $titleMaxLength) ? substr($title, 0, $titleMaxLength) . '...' : $title;

                                $authorMaxLength = 30;
                                $author = htmlspecialchars($return['author']);
                                $displayAuthor = (strlen($author) > $authorMaxLength) ? substr($author, 0, $authorMaxLength) . '...' : $author;

                                echo '<div class="mobile-card-title">' . $displayTitle . '</div>';
                                echo '<div class="mobile-card-author">' . $displayAuthor . '</div>';
                                echo '</div>';

                                echo '</div>'; // End card header

                                // Card Details
                                echo '<div class="mobile-card-details">';

                                // Borrower
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Borrower:</div>';
                                echo '<div class="mobile-detail-value">'
                                    . '<span style="color: blue;">' . htmlspecialchars($return['firstName'] . ' ' . $return['lastName']) . '</span><br>'
                                    . htmlspecialchars($return['studentNumber']) .
                                    '</div>';
                                echo '</div>';

                                // Return Requested
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Return Requested:</div>';
                                echo '<div class="mobile-detail-value">' . $requestDate->format('M d, Y H:i');
                                if ($daysAgo == 0) {
                                    echo '<div class="mobile-days-ago">Today</div>';
                                } else {
                                    echo '<div class="mobile-days-ago">' . $daysAgo . ' day' . ($daysAgo > 1 ? 's' : '') . ' ago</div>';
                                }
                                echo '</div>';
                                echo '</div>';

                                // Borrow Date
                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Borrowed On:</div>';
                                echo '<div class="mobile-detail-value">' . date('M d, Y', strtotime($return['borrowDate'])) . '</div>';
                                echo '</div>';

                                // Due Date
                                $dueDate = strtotime($return['dueDate']);
                                $now = time();
                                $isOverdue = $dueDate < $now;
                                $dueDateClass = $isOverdue ? 'overdue' : '';

                                echo '<div class="mobile-detail-row">';
                                echo '<div class="mobile-detail-label">Due Date:</div>';
                                echo '<div class="mobile-detail-value ' . $dueDateClass . '">' . date('M d, Y', $dueDate) . '</div>';
                                echo '</div>';

                                echo '</div>'; // End card details

                                // Card Actions
                                echo '<div class="mobile-admin-actions">';
                                echo '<a href="pending_returns.php?approve_return=' . $return['id'] . '" class="approve-btn-mobile" data-title="' . htmlspecialchars($return['title']) . '">Approve</a>';
                                echo '<button class="deny-btn-mobile" data-action="deny" data-id="' . $return['id'] . '" data-title="' . htmlspecialchars($return['title'], ENT_QUOTES) . '">Deny</button>';
                                echo '</div>';

                                echo '</div>'; // End mobile card
                            }
                            echo '</div>'; // Close mobile view
                        } else {
                            echo '<div class="empty-state-container">';
                            echo '<div class="empty-state-message">';
                            echo '<p>No pending return requests at this time.</p>';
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
            // Show SweetAlert2 based on URL parameters for approve flow
            <?php if (isset($_GET['success']) && isset($_GET['email'])): ?>
                Swal.fire({
                    title: 'Success!',
                    text: 'Return has been approved successfully.',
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

            <?php if (isset($error)): ?>
                Swal.fire({
                    title: 'Error!',
                    text: '<?php echo $error; ?>',
                    icon: 'error',
                    confirmButtonColor: '#4361ee'
                });
            <?php endif; ?>

            // Handle approve/deny buttons with SweetAlert2
            const actionButtons = document.querySelectorAll('.approve-btn, .approve-btn-mobile, .deny-btn, .deny-btn-mobile');
            actionButtons.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    // Prevent default action for links
                    if (this.tagName === 'A') {
                        e.preventDefault();
                    }

                    const action = this.classList.contains('approve-btn') || this.classList.contains('approve-btn-mobile') ? 'approve' : 'deny';
                    const id = action === 'approve' ? this.getAttribute('href').split('=')[1] : this.getAttribute('data-id');
                    const title = this.getAttribute('data-title');

                    let swalOptions = {
                        showCancelButton: true,
                        confirmButtonText: action === 'approve' ? 'Yes' : 'Deny',
                        cancelButtonText: 'Cancel',
                    };

                    if (action === 'approve') {
                        swalOptions = {
                            ...swalOptions,
                            title: `Are you sure you want to approve the return for "${title}"?`,
                            imageUrl: 'image/icons/returnaccept.png',
                            confirmButtonColor: '#4361ee',
                            cancelButtonColor: '#e63946',
                            customClass: {
                                title: 'swal-title-custom',
                                image: 'swal-image-custom'
                            }
                        };
                    } else {
                        swalOptions = {
                            ...swalOptions,
                            title: `Are you sure you want to deny the return request for "${title}"?`,
                            imageUrl: 'image/icons/returnreject.png',
                            confirmButtonColor: '#f44336',
                            cancelButtonColor: '#6c757d',
                            customClass: {
                                title: 'swal-title-custom',
                                image: 'swal-image-custom',
                            }
                        };
                    }

                    Swal.fire(swalOptions).then((result) => {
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

                            // Redirect after a short delay to ensure loading is shown
                            setTimeout(() => {
                                if (action === 'approve') {
                                    window.location.href = `pending_returns.php?approve_return=${id}`;
                                } else {
                                    window.location.href = `pending_returns.php?action=deny&id=${id}`;
                                }
                            }, 800);
                        }
                    });
                });
            });

            // Toggle mobile view based on screen size
            function checkScreenSize() {
                if (window.innerWidth <= 768) {
                    document.querySelector('.desktop-view').style.display = 'none';
                    document.querySelector('.mobile-view').style.display = 'block';
                } else {
                    document.querySelector('.desktop-view').style.display = 'block';
                    document.querySelector('.mobile-view').style.display = 'none';
                }
            }

            // Initial check
            checkScreenSize();

            // Listen for window resize
            window.addEventListener('resize', checkScreenSize);
        });
    </script>
</body>

</html>