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

// Different queries for admin and regular users
if ($currentUser['isAdmin']) {
    // Admin sees all borrowed items with user information
    $borrowedQuery = "SELECT b.*, i.title, i.author, i.category, i.year, i.cover, u.firstName, u.lastName, u.studentNumber 
                     FROM borrowed_items b 
                     JOIN library_items i ON b.itemId = i.id 
                     JOIN users u ON b.userId = u.id
                     WHERE b.returned = 0 
                     ORDER BY b.dueDate ASC";
    $stmt = $conn->prepare($borrowedQuery);
    $stmt->execute();
} else {
    // Regular users only see their own borrowed items
    $borrowedQuery = "SELECT b.*, i.title, i.author, i.category, i.year, i.cover 
                     FROM borrowed_items b 
                     JOIN library_items i ON b.itemId = i.id 
                     WHERE b.userId = ? AND b.returned = 0 
                     ORDER BY b.dueDate ASC";
    $stmt = $conn->prepare($borrowedQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
}

$borrowedResult = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrowed Items</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/borrowed_items.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .table-cover-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Custom SweetAlert2 styles */
        .swal2-popup {
            width: 36em;
            padding: 1.25em;
        }

        .swal2-html-container {
            overflow-x: hidden;
        }

        #swal-qrcode {
            display: flex;
            justify-content: center;
            margin: 15px 0;
        }

        .swal-title-custom {
            font-size: 1.5em;
            font-weight: 600;
        }

        .swal-image-custom {
            margin: 0 auto 10px;
        }

        .borrow-code-display,
        .borrow-code-hidden {
            font-family: monospace;
            font-weight: bold;
            background: #f0f0f0;
            border-radius: 4px;
        }

        .borrow-code-display {
            font-size: 18px;
            padding: 8px 12px;
            display: inline-block;
            margin-top: 10px;
        }

        .borrow-code-hidden {
            font-size: 12px;
            padding: 4px 8px;
            color: #888;
        }

        /* Hidden container for QR generation */
        #tempQrContainer {
            position: absolute;
            left: -9999px;
            top: -9999px;
        }

        .borrow-status {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            padding: 12px 16px;
            border-radius: 6px;
            font-family: sans-serif;
            color: #333;
            margin: 20px auto;
        }

        .status-count {
            font-weight: bold;
            color: <?php echo $hasReachedBorrowLimit ? '#c62828' : '#2e7d32'; ?>;
        }

        .note {
            background-color: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
            padding: 10px 12px;
            border-radius: 4px;
            margin-top: 12px;
            font-size: 14px;
        }

        .qr-view-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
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
                <div class="borrowed-items-page" id="borrowedItemsPage">
                    <div class="section-header">
                        <h2>Borrowed Items</h2>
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
                                    <strong>Note:</strong> To borrow a book again, you must first return at least one currently
                                    borrowed item.
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php } ?>

                    <!-- Hidden div for temporary QR code generation -->
                    <div id="tempQrContainer"></div>
                    <div class="break" style="margin-top: 40px;"></div>
                    <div id="borrowedItemsContent"
                        class="<?php echo $currentUser['isAdmin'] ? 'admin-view' : 'student-view'; ?>"
                        style="margin-top: -20px;">
                        <?php
                        if ($borrowedResult->num_rows > 0) {
                            // For larger screens: Table display
                            echo '<div class="desktop-view">';
                            echo '<div class="table-container">'; // Added a container for better overflow control
                            echo '<table class="borrowed-table">';
                            echo '<thead>';
                            echo '<tr>';
                            echo '<th>Cover</th>';
                            echo '<th>Book Details</th>';
                            echo '<th>Borrow Period</th>';
                            echo '<th>QR Code</th>';
                            if ($currentUser['isAdmin']) {
                                echo '<th>Borrower</th>';
                                echo '<th>Return Status</th>';
                            }
                            if (!$currentUser['isAdmin']) {
                                echo '<th>Return Status</th>';
                                echo '<th>Actions</th>';
                            }
                            echo '</tr>';
                            echo '</thead>';
                            echo '<tbody>';

                            while ($borrowed = $borrowedResult->fetch_assoc()) {
                                $dueDate = new DateTime($borrowed['dueDate']);
                                $today = new DateTime();
                                $isOverdue = $dueDate < $today;

                                // Prepare QR data - ensure consistent format
                                $qrData = [
                                    'borrow_id' => $borrowed['id'],
                                    'borrow_code' => $borrowed['borrow_code'],
                                    'user_id' => $borrowed['userId'],
                                    'item_id' => $borrowed['itemId'],
                                    'title' => $borrowed['title'],
                                    'due_date' => date('Y-m-d', strtotime($borrowed['dueDate']))
                                ];
                                $qrJson = json_encode($qrData);

                                echo '<tr>';
                                echo '<td>';
                                if (strpos($borrowed['cover'], 'data:image/svg') !== false) {
                                    // It's an SVG, display directly
                                    echo '<img src="' . $borrowed['cover'] . '" alt="Book Cover" class="table-cover-image">';
                                } else {
                                    // It's a file path
                                    echo '<img src="' . htmlspecialchars($borrowed['cover']) . '" alt="Book Cover" class="table-cover-image">';
                                }
                                echo '</td>';

                                // Modified book details column with text wrapping and truncation
                                echo '<td class="book-details-cell">';
                                // Limit title to reasonable length and add ellipsis if needed
                                $titleMaxLength = 50;
                                $title = htmlspecialchars($borrowed['title']);
                                $displayTitle = (strlen($title) > $titleMaxLength) ? substr($title, 0, $titleMaxLength) . '...' : $title;

                                // Limit author to reasonable length and add ellipsis if needed
                                $authorMaxLength = 40;
                                $author = htmlspecialchars($borrowed['author']);
                                $displayAuthor = (strlen($author) > $authorMaxLength) ? substr($author, 0, $authorMaxLength) . '...' : $author;

                                echo '<div class="book-title" title="' . $title . '">' . $displayTitle . '</div>';
                                echo '<div class="book-author" title="' . $author . '">' . $displayAuthor . '</div>';
                                echo '</td>';

                                // Borrow period column
                                echo '<td>';
                                echo '<center><div>' . date('M d, Y', strtotime($borrowed['borrowDate'])) . '</div></center>';
                                echo '<center><div class="due-date ' . ($isOverdue ? 'overdue' : '') . '">until<br> ' .
                                    date('M d, Y', strtotime($borrowed['dueDate']));
                                if ($isOverdue) {
                                    echo ' <span class="overdue-tag">OVERDUE</span>';
                                }
                                echo '</div>';
                                echo '</td>';

                                // Display borrow code and QR code button
                                echo '<td>';
                                echo '<center><div class="borrow-code-container"></center>';
                                if ($currentUser['isAdmin']) {
                                    echo '<center><span class="borrow-code">' . $borrowed['borrow_code'] . '</span></center><br>';
                                }
                                echo '<center><button class="qr-view-btn" onclick="showQrCodeModal(\'' . htmlspecialchars($qrJson, ENT_QUOTES) . '\', \'' . $borrowed['borrow_code'] . '\', \'' . htmlspecialchars($borrowed['title'], ENT_QUOTES) . '\', \'' . date('F j, Y', strtotime($borrowed['dueDate'])) . '\')">View QR Code</button></center>';
                                echo '</div>';
                                echo '</td>';

                                // Only show student information for admin users
                                if ($currentUser['isAdmin']) {
                                    echo '<td>';
                                    echo '<div class="student-info">';
                                    echo '<center><span class="student-name">' . htmlspecialchars($borrowed['firstName'] . ' ' . $borrowed['lastName']) . '</span></center>';
                                    echo '<center><span class="student-number">' . htmlspecialchars($borrowed['studentNumber']) . '</span></center>';
                                    echo '</div>';
                                    echo '</td>';
                                }

                                // Display return status column
                                echo '<td>';
                                if ($borrowed['return_pending']) {
                                    echo '<div class="return-pending">';
                                    echo '<center><span class="pending-tag">PENDING RETURN</span></center>';
                                    if ($borrowed['return_requested_date']) {
                                        echo '<center><span class="pending-date">Requested: ' . date('M d, Y', strtotime($borrowed['return_requested_date'])) . '</span></center>';
                                    }
                                    echo '</div>';
                                } else {
                                    echo '<center>Not returned</center>';
                                }
                                echo '</td>';

                                // Show action buttons only for non-admin users
                                if (!$currentUser['isAdmin']) {
                                    echo '<td style="vertical-align: middle; text-align: center;">'; // Direct inline styling
                                    if (!$borrowed['return_pending']) {
                                        echo '<button class="btn btn-primary return-btn" onclick="confirmReturn(' . $borrowed['id'] . ', \'' . htmlspecialchars($borrowed['title'], ENT_QUOTES) . '\')">Request Return</button>';
                                    } else {
                                        echo '<center><button class="btn deny-btn" onclick="confirmCancelReturn(' . $borrowed['id'] . ', \'' . htmlspecialchars($borrowed['title'], ENT_QUOTES) . '\')" style="margin-top: 8px;">Cancel Request</button></center>';
                                    }
                                    echo '</td>';
                                }

                                echo '</tr>';
                            }

                            echo '</tbody>';
                            echo '</table>';
                            echo '</div>';
                            echo '</div>'; // Close table-container
                            echo '</div>'; // Close desktop-view

                            // Mobile optimized view
                            echo '<div class="mobile-view" style="display:none;">';

                            // Reset result pointer
                            $borrowedResult->data_seek(0);

                            while ($borrowed = $borrowedResult->fetch_assoc()) {
                                $dueDate = new DateTime($borrowed['dueDate']);
                                $today = new DateTime();
                                $isOverdue = $dueDate < $today;

                                // Prepare QR data - ensure consistent format
                                $qrData = [
                                    'borrow_id' => $borrowed['id'],
                                    'borrow_code' => $borrowed['borrow_code'],
                                    'user_id' => $borrowed['userId'],
                                    'item_id' => $borrowed['itemId'],
                                    'title' => $borrowed['title'],
                                    'due_date' => date('Y-m-d', strtotime($borrowed['dueDate']))
                                ];
                                $qrJson = json_encode($qrData);

                                echo '<div class="mobile-row">';
                                echo '<div class="mobile-header">';
                                echo '<div class="mobile-title">' . htmlspecialchars($borrowed['title']) . '</div>';
                                if ($isOverdue) {
                                    echo '<span class="overdue-tag">OVERDUE</span>';
                                }
                                echo '</div>';

                                echo '<div class="mobile-details">';
                                echo '<div class="mobile-label">Author:</div>';
                                echo '<div>' . htmlspecialchars($borrowed['author']) . '</div>';

                                echo '<div class="mobile-label">Borrowed:</div>';
                                echo '<div>' . date('M d, Y', strtotime($borrowed['borrowDate'])) . '</div>';

                                echo '<div class="mobile-label">Due Date:</div>';
                                echo '<div class="' . ($isOverdue ? 'overdue' : '') . '">' .
                                    date('M d, Y', strtotime($borrowed['dueDate'])) . '</div>';

                                echo '<div class="mobile-label">Borrow Code:</div>';
                                echo '<div>';
                                if ($currentUser['isAdmin']) {
                                    echo '<span class="borrow-code">' . $borrowed['borrow_code'] . '</span>';
                                } else {
                                    echo '<span class="borrow-code-hidden">Code protected</span>';
                                }
                                echo '</div>';
                                echo '<div class="mobile-label">Return Status:</div>';
                                echo '<div>';
                                if ($borrowed['return_pending']) {
                                    echo '<span class="pending-tag">PENDING RETURN</span>';
                                } else {
                                    echo 'Not returned';
                                }
                                echo '</div>';

                                if ($currentUser['isAdmin']) {
                                    echo '<div class="mobile-label">Borrower:</div>';
                                    echo '<div>';
                                    echo '<div class="student-name">' . htmlspecialchars($borrowed['firstName'] . ' ' . $borrowed['lastName']) . ' (' . htmlspecialchars($borrowed['studentNumber']) . ')' . '</div>';
                                    echo '</div>';
                                }
                                echo '</div>';

                                echo '<div class="mobile-action">';
                                echo '<button class="qr-view-btn" onclick="showQrCodeModal(\'' . htmlspecialchars($qrJson, ENT_QUOTES) . '\', \'' . $borrowed['borrow_code'] . '\', \'' . htmlspecialchars($borrowed['title'], ENT_QUOTES) . '\', \'' . date('F j, Y', strtotime($borrowed['dueDate'])) . '\')">View QR Code</button>';

                                // Only show return button for non-admin users and non-pending returns
                                if (!$currentUser['isAdmin']) {
                                    if (!$borrowed['return_pending']) {
                                        echo '<button class="btn btn-primary" onclick="confirmReturn(' . $borrowed['id'] . ', \'' . htmlspecialchars($borrowed['title'], ENT_QUOTES) . '\')">Request Return</button>';
                                    } else {
                                        echo '<button class="btn btn-danger cancel-return-btn" onclick="confirmCancelReturn(' . $borrowed['id'] . ', \'' . htmlspecialchars($borrowed['title'], ENT_QUOTES) . '\')">Cancel Request</button>';
                                    }
                                }
                                echo '</div>';

                                echo '</div>'; // End mobile-row
                            }

                            echo '</div>'; // End mobile-view

                        } else {
                            echo '<div class="empty-state">';
                            if ($currentUser['isAdmin']) {
                                echo '<p>There are no books currently borrowed from the library.</p>';
                            } else {
                                echo '<p>You haven\'t borrowed any books yet.</p><br>';
                                echo '<a href="available_items.php" class="btn btn-primary">Browse Available Books</a>';
                            }
                            echo '</div>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
    <script src="javascript/borrowed_items.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Print QR code function
        function printQrCode(borrowCode, bookTitle, dueDate, qrSrc) {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Print QR Code</title>
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            text-align: center;
                            padding: 20px;
                        }
                        .qr-container {
                            max-width: 250px;
                            margin: 0 auto;
                            padding: 20px;
                            border: 1px solid #ddd;
                            border-radius: 8px;
                            position: relative;
                        }
                        .qr-image-container {
                            position: relative;
                            width: 100%;
                            display: inline-block;
                        }
                        .qr-image {
                            max-width: 100%;
                            height: auto;
                        }
                        .qr-watermark {
                            position: absolute;
                            top: 50%;
                            left: 50%;
                            transform: translate(-50%, -50%);
                            width: 30%;
                            height: auto;
                            opacity: 0.15;
                        }
                        .borrow-code {
                            font-family: monospace;
                            font-size: 16px;
                            font-weight: bold;
                            margin-top: 15px;
                            display: block;
                            word-break: break-all;
                        }
                        h2 {
                            color: #4361ee;
                            margin-bottom: 5px;
                        }
                        .item-title {
                            font-size: 14px;
                            color: #444;
                            margin-top: 10px;
                        }
                        .due-date {
                            font-size: 12px;
                            color: #666;
                            margin-top: 5px;
                        }
                        .security-badge {
                            background-color: #2e7d32;
                            color: white;
                            padding: 3px 8px;
                            border-radius: 12px;
                            font-size: 11px;
                            display: inline-block;
                            margin-top: 10px;
                        }
                        .security-notice {
                            font-size: 10px;
                            color: #444;
                            margin-top: 5px;
                        }
                        @media print {
                            body {
                                padding: 0;
                            }
                            .qr-container {
                                border: none;
                                padding: 10px;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="qr-container">
                        <h2>CMU Library</h2>
                        <div class="qr-image-container">
                            <img src="${qrSrc}" alt="QR Code" class="qr-image">
                            <img src="cmulogo.png" class="qr-watermark">
                        </div>
                        <div class="item-title"><strong>${bookTitle}</strong></div><br>
                        <div class="due-date">Due: <strong>${dueDate}</strong></div>
                    </div>
                </body>
                </html>
            `);

            printWindow.document.close();

            // Wait for images to load before printing
            setTimeout(() => {
                printWindow.print();
                // Close after print dialog is closed
                printWindow.onafterprint = function() {
                    printWindow.close();
                };
            }, 500);
        }
    </script>

</body>

</html>