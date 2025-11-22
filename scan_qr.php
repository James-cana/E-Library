<?php
session_start();
require_once 'database.php';
require_once 'encryption_utils.php';

// Check if user is logged in and is an admin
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

// Redirect if not admin
if (!$currentUser['isAdmin']) {
    header("Location: index.php");
    exit();
}

$message = '';
$scanResult = null;

// Handle verification form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify'])) {
    $borrowCode = trim($_POST['borrow_code']);

    // Find the borrow record
    $findQuery = "SELECT b.*, i.title, i.id as item_id, u.firstName, u.lastName, u.studentNumber 
                 FROM borrowed_items b 
                 JOIN library_items i ON b.itemId = i.id 
                 JOIN users u ON b.userId = u.id
                 WHERE b.borrow_code = ? AND b.returned = 0";
    $stmt = $conn->prepare($findQuery);
    $stmt->bind_param("s", $borrowCode);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $scanResult = $result->fetch_assoc();
        $message = "<span style='color: green'>✓ Verified successfully!</span>";
    } else {
        $message = "<span style='color: red'>✗ Invalid borrow code or item already returned</span>";
    }
}

// Handle return approval directly from scan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_return'])) {
    $borrowId = $_POST['borrow_id'];
    $itemId = $_POST['item_id'];

    // Start transaction
    $conn->begin_transaction();

    try {
        // Mark as returned and update item status
        $updateBorrowed = "UPDATE borrowed_items SET returned = 1, return_pending = 0 WHERE id = ?";
        $stmt = $conn->prepare($updateBorrowed);
        $stmt->bind_param("i", $borrowId);
        $stmt->execute();

        // Update item status to available
        $updateItem = "UPDATE library_items SET status = 'available' WHERE id = ?";
        $stmt = $conn->prepare($updateItem);
        $stmt->bind_param("i", $itemId);
        $stmt->execute();

        // Commit transaction
        $conn->commit();

        $message = "<span style='color: green'>✓ Return approved successfully!</span>";
    } catch (Exception $e) {
        // Rollback transaction in case of error
        $conn->rollback();
        $message = "<span style='color: red'>✗ Error: " . $e->getMessage() . "</span>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Scanner</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/scan_qr.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Import HTML5 QR Code Scanner -->
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        .info-icon {
            margin-right: 10px;
            font-size: 18px;
        }

        .verification-result-swal .tampered-warning {
            display: flex;
            align-items: center;
            margin-top: 10px;
            padding: 8px;
            background-color: #ffebee;
            border-radius: 4px;
            border-left: 4px solid #c62828;
        }
    </style>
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
                    <a href="http://localhost/phpmyadmin/index.php?route=/database/structure&db=library_system"
                        class="nav-books">Database</a>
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
                <div class="scanner-page">
                    <div class="section-header">
                        <h2>QR Code Scanner</h2>
                    </div>

                    <div class="tab-buttons">
                        <button class="tab-button active" data-tab="camera-scan">Camera Scan</button>
                        <button class="tab-button" data-tab="manual-entry">Manual Entry</button>
                    </div>

                    <center>
                        <!-- Camera Scanner Tab -->
                        <div id="camera-scan" class="scan-tab active">
                            <div class="verification-form">
                                <p>Scan a borrower's QR code using your camera</p><br>
                                <div class="scanner-button">
                                    <button id="startButton" class="btn btn-primary">Start Scanner</button>
                                    <button id="stopButton" class="btn btn-primary-delete" style="display:none;">Stop
                                        Scanner</button>
                                </div>
                            </div>
                            <div class="scanner-container">
                                <div id="reader"></div>
                            </div>
                        </div>

                        <!-- Manual Entry Tab -->
                        <div id="manual-entry" class="scan-tab">
                            <div class="verification-form">
                                <h3>Manual Verification</h3>
                                <form method="post" action="" id="verificationForm">
                                    <div class="form-group">
                                        <label for="borrow_code">Enter Borrow Code:</label>
                                        <input type="text" id="borrow_code" name="borrow_code" class="form-control"
                                            required>
                                    </div>
                                    <button type="submit" name="verify" class="btn btn-primary">Verify</button>
                                </form>

                                <?php if (!empty($message)): ?>
                                    <div class="scan-message"><?php echo $message; ?></div>
                                <?php endif; ?>

                                <?php if ($scanResult): ?>
                                    <div class="verification-result">
                                        <div class="result-item">
                                            <span class="result-label">Title:</span>
                                            <?php echo htmlspecialchars($scanResult['title']); ?>
                                            <?php if ($scanResult['return_pending']): ?>
                                                <span class="return-pending-badge">RETURN PENDING</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="result-item">
                                            <span class="result-label">Borrower:</span>
                                            <?php echo htmlspecialchars($scanResult['firstName'] . ' ' . $scanResult['lastName']); ?>
                                        </div>
                                        <div class="result-item">
                                            <span class="result-label">Student Number:</span>
                                            <?php echo htmlspecialchars($scanResult['studentNumber']); ?>
                                        </div>
                                        <div class="result-item">
                                            <span class="result-label">Borrow Date:</span>
                                            <?php echo date('M d, Y', strtotime($scanResult['borrowDate'])); ?>
                                        </div>
                                        <div class="result-item">
                                            <span class="result-label">Due Date:</span>
                                            <?php echo date('M d, Y', strtotime($scanResult['dueDate'])); ?>
                                        </div>
                                        <div class="result-item">
                                            <span class="result-label">Borrow Code:</span>
                                            <?php echo htmlspecialchars($scanResult['borrow_code']); ?>
                                        </div>

                                        <?php if ($scanResult['return_pending']): ?>
                                            <div class="result-item">
                                                <span class="result-label">Return Requested:</span>
                                                <?php echo date('M d, Y', strtotime($scanResult['return_requested_date'])); ?>
                                            </div>
                                            <div class="action-buttons">
                                                <form method="post" action="">
                                                    <input type="hidden" name="borrow_id"
                                                        value="<?php echo $scanResult['id']; ?>">
                                                    <input type="hidden" name="item_id"
                                                        value="<?php echo $scanResult['item_id']; ?>">
                                                    <button type="submit" name="approve_return" class="approve-btn">Approve
                                                        Return</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </center>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Tab switching functionality
            const tabButtons = document.querySelectorAll('.tab-button');
            const scanTabs = document.querySelectorAll('.scan-tab');

            tabButtons.forEach(button => {
                button.addEventListener('click', () => {
                    // Deactivate all tabs and buttons
                    tabButtons.forEach(btn => btn.classList.remove('active'));
                    scanTabs.forEach(tab => tab.classList.remove('active'));

                    // Activate the clicked tab
                    button.classList.add('active');
                    const tabId = button.getAttribute('data-tab');
                    document.getElementById(tabId).classList.add('active');

                    // Stop scanner if switching away from camera tab
                    if (tabId !== 'camera-scan' && scanning) {
                        html5QrCode.stop().then(() => {
                            startButton.style.display = 'block';
                            stopButton.style.display = 'none';
                            scanning = false;
                        }).catch((err) => {
                            console.error("Error stopping scanner:", err);
                        });
                    }
                });
            });

            const html5QrCode = new Html5Qrcode("reader");
            const startButton = document.getElementById('startButton');
            const stopButton = document.getElementById('stopButton');
            const borrowCodeInput = document.getElementById('borrow_code');

            let scanning = false;

            // Function to verify encrypted QR code data or borrow code
            function verifyBorrowData(data) {
                // Show loading state
                Swal.fire({
                    title: 'Verifying...',
                    text: 'Please wait while we verify the borrow data',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Determine if this is encrypted data or plain borrow code
                let endpoint = 'verify_code.php';
                let formData = new FormData();

                // If the data starts with CMU and has length 9, it's a plain borrow code
                if (data.startsWith('CMU') && data.length === 9) {
                    formData.append('borrow_code', data);
                } else {
                    // Try to verify as encrypted data
                    formData.append('encrypted_data', data);
                }

                fetch(endpoint, {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Format dates for display
                            const borrowDate = new Date(data.item.borrowDate).toLocaleDateString('en-US', {
                                month: 'short',
                                day: 'numeric',
                                year: 'numeric'
                            });

                            const dueDate = new Date(data.item.dueDate).toLocaleDateString('en-US', {
                                month: 'short',
                                day: 'numeric',
                                year: 'numeric'
                            });

                            // Create return requested date if it exists
                            let returnRequestedDate = '';
                            if (data.item.return_pending && data.item.return_requested_date) {
                                returnRequestedDate = new Date(data.item.return_requested_date).toLocaleDateString('en-US', {
                                    month: 'short',
                                    day: 'numeric',
                                    year: 'numeric'
                                });
                            }

                            // Create the verification result HTML for SweetAlert2
                            let resultHTML = `
                        <div class="verification-result-swal">
                            <div class="result-row">
                                <div class="result-label-swal">Title:</div>
                                <div class="result-value">
                                    ${data.item.title}
                                    ${data.item.return_pending ? '<span class="return-pending-badge-swal">RETURN PENDING</span>' : ''}
                                </div>
                            </div>
                            <div class="result-row">
                                <div class="result-label-swal">Borrower:</div>
                                <div class="result-value">${data.item.firstName} ${data.item.lastName}</div>
                            </div>
                            <div class="result-row">
                                <div class="result-label-swal">Student Number:</div>
                                <div class="result-value">${data.item.studentNumber}</div>
                            </div>
                            <div class="result-row">
                                <div class="result-label-swal">Borrow Date:</div>
                                <div class="result-value">${borrowDate}</div>
                            </div>
                            <div class="result-row">
                                <div class="result-label-swal">Due Date:</div>
                                <div class="result-value">${dueDate}</div>
                            </div>
                            <div class="result-row">
                                <div class="result-label-swal">Borrow Code:</div>
                                <div class="result-value">${data.item.borrow_code}</div>
                            </div>`;

                            // Add return requested date if applicable
                            if (data.item.return_pending) {
                                resultHTML += `
                            <div class="result-row">
                                <div class="result-label-swal">Return Requested:</div>
                                <div class="result-value">${returnRequestedDate}</div>
                            </div>`;
                            }


                            resultHTML += `</div>`;

                            // Determine the appropriate title and buttons based on return status
                            let swalTitle = 'Verification Result';
                            let confirmButtonText = 'OK';
                            let showCancelButton = false;
                            let cancelButtonText = '';

                            // If return is pending, show return approval option
                            if (data.item.return_pending) {
                                swalTitle = 'Return Request Pending';
                                confirmButtonText = 'Approve Return';
                                showCancelButton = true;
                                cancelButtonText = 'Close';
                            }

                            // Show the result modal
                            Swal.fire({
                                title: swalTitle,
                                html: resultHTML,
                                icon: data.item.return_pending ? 'warning' : 'success',
                                showCancelButton: showCancelButton,
                                confirmButtonText: confirmButtonText,
                                cancelButtonText: cancelButtonText,
                                confirmButtonColor: data.item.return_pending ? '#4caf50' : '#4361ee',
                                cancelButtonColor: '#6c757d',
                                customClass: {
                                    confirmButton: data.item.return_pending ? 'return-confirm' : '',
                                    htmlContainer: 'swal2-html-container-custom'
                                },
                                width: '500px'
                            }).then((result) => {
                                if (result.isConfirmed && data.item.return_pending) {
                                    // Handle return approval
                                    approveReturn(data.item.id, data.item.item_id);
                                }
                            });
                        } else {
                            // Show error message
                            Swal.fire({
                                title: 'Verification Failed',
                                html: `<center>${data.message}</center>`,
                                icon: 'error',
                                confirmButtonColor: '#4361ee',
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'An error occurred while verifying the code',
                            icon: 'error',
                            confirmButtonColor: '#4361ee'
                        });
                    });
            }

            // Function to approve return with SweetAlert2
            function approveReturn(borrowId, itemId) {
                // Show loading state
                Swal.fire({
                    title: 'Processing...',
                    text: 'Approving return request',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Create form data
                const formData = new FormData();
                formData.append('borrow_id', borrowId);
                formData.append('item_id', itemId);
                formData.append('approve_return', '1');

                // Send the request
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.text())
                    .then(() => {
                        // Show success message with improved styling
                        Swal.fire({
                            html: `
                            <div class="success-message">
                                <h2>Return has been approved successfully</h2>
                            </div>
                        `,
                            icon: 'success',
                            confirmButtonColor: '#4361ee',
                            width: '400px'
                        }).then(() => {
                            // Reload the page to reflect changes
                            window.location.reload();
                        });
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            title: 'Error',
                            text: 'An error occurred while approving the return',
                            icon: 'error',
                            confirmButtonColor: '#4361ee'
                        });
                    });
            }

            startButton.addEventListener('click', () => {
                const qrCodeSuccessCallback = (decodedText, decodedResult) => {
                    try {
                        // First stop scanning
                        html5QrCode.stop();
                        scanning = false;
                        startButton.style.display = 'block';
                        stopButton.style.display = 'none';

                        // Check if the decoded text is directly a CMU code format (CMUXXXXXX)
                        if (decodedText.startsWith('CMU') && decodedText.length === 9) {
                            borrowCodeInput.value = decodedText;
                            verifyBorrowData(decodedText);
                            return;
                        }

                        // Try to parse as JSON if it might be a JSON structure
                        if (decodedText.trim().startsWith('{')) {
                            try {
                                const qrData = JSON.parse(decodedText);

                                // If we have a borrow_code in the QR data
                                if (qrData.borrow_code) {
                                    borrowCodeInput.value = qrData.borrow_code;
                                    verifyBorrowData(qrData.borrow_code);
                                    return;
                                }
                            } catch (e) {
                                // Not valid JSON, continue with other checks
                            }
                        }

                        // If it's not a CMU code or JSON, assume it's encrypted data
                        verifyBorrowData(decodedText);

                    } catch (error) {
                        console.error("Error processing QR code:", error);

                        // Show error
                        Swal.fire({
                            title: 'Error',
                            text: 'Error processing QR code',
                            icon: 'error',
                            confirmButtonColor: '#4361ee'
                        });
                    }
                };

                const config = { fps: 10, qrbox: { width: 250, height: 250 } };

                // Start scanning
                html5QrCode.start(
                    { facingMode: "environment" },
                    config,
                    qrCodeSuccessCallback
                ).catch((err) => {
                    console.error("Error starting scanner:", err);
                    Swal.fire({
                        title: 'Camera Error',
                        text: 'Could not start camera: ' + err,
                        icon: 'error',
                        confirmButtonColor: '#4361ee'
                    });
                });

                startButton.style.display = 'none';
                stopButton.style.display = 'block';
                scanning = true;
            });

            stopButton.addEventListener('click', () => {
                if (scanning) {
                    html5QrCode.stop().then(() => {
                        startButton.style.display = 'block';
                        stopButton.style.display = 'none';
                        scanning = false;
                    }).catch((err) => {
                        console.error("Error stopping scanner:", err);
                    });
                }
            });

            // Handle manual form submission
            const verificationForm = document.getElementById('verificationForm');
            verificationForm.addEventListener('submit', function (e) {
                e.preventDefault();

                const borrowCode = borrowCodeInput.value;
                verifyBorrowData(borrowCode);
            });

            // Check for URL parameters that might indicate messages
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
                    html: `
                        <div class="success-message">
                            <div>${successMessage}</div>
                        </div>
                    `,
                    icon: 'success',
                    confirmButtonColor: '#4361ee',
                    width: '400px'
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
        });
    </script>
</body>

</html>