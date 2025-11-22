<?php
session_start();
require_once 'database.php';
require_once 'encryption_utils.php';
require_once 'mail_utils.php'; // Include the mail utilities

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

// Check if item ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: available_items.php");
    exit();
}

$itemId = $_GET['id'];

// Get item data
$itemQuery = "SELECT * FROM library_items WHERE id = ?";
$stmt = $conn->prepare($itemQuery);
$stmt->bind_param("i", $itemId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: available_items.php");
    exit();
}

$item = $result->fetch_assoc();

// Check if the item is available
if ($item['status'] !== 'available') {
    $_SESSION['error_message'] = "This item is not currently available for borrowing.";
    header("Location: available_items.php?error=This item is not currently available for borrowing.");
    exit();
}

// Check the number of currently borrowed books
$borrowedCountQuery = "SELECT COUNT(*) as borrowed_count FROM borrowed_items WHERE userId = ? AND returned = 0";
$stmt = $conn->prepare($borrowedCountQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$borrowedResult = $stmt->get_result();
$borrowedCount = $borrowedResult->fetch_assoc()['borrowed_count'];

// If user already has 2 or more books borrowed, don't allow more
if ($borrowedCount >= 2) {
    header("Location: available_items.php?error=You already have the maximum number of books (2) borrowed. Please return a book before borrowing another.");
    exit();
}

$message = '';
$success = false;
$borrowId = 0;
$borrowCode = '';
$dueDate = '';

// Generate a borrow code with CMU prefix format
function generateBorrowCode()
{
    $prefix = "CMU";
    $randomPart = substr(str_shuffle("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 6);
    return $prefix . "" . $randomPart;
}

// Handle borrow form submission via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm_borrow') {
    // Check borrowed count again (in case something changed between page load and form submission)
    $stmt = $conn->prepare($borrowedCountQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $borrowedResult = $stmt->get_result();
    $borrowedCount = $borrowedResult->fetch_assoc()['borrowed_count'];

    if ($borrowedCount >= 2) {
        // Return error response for AJAX
        $response = [
            'success' => false,
            'message' => "You already have the maximum number of books (2) borrowed. Please return a book before borrowing another."
        ];
        echo json_encode($response);
        exit;
    }

    // Set borrow and due dates
    $borrowDate = date('Y-m-d H:i:s');
    $dueDate = date('Y-m-d H:i:s', strtotime('+14 days')); // Default 2 weeks borrow period

    // Generate a unique borrow code
    $borrowCode = generateBorrowCode();

    // Begin transaction
    $conn->begin_transaction();

    try {
        // Insert into borrowed_items table
        $borrowQuery = "INSERT INTO borrowed_items (userId, itemId, borrowDate, dueDate, borrow_code) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($borrowQuery);
        $stmt->bind_param("iisss", $userId, $itemId, $borrowDate, $dueDate, $borrowCode);
        $stmt->execute();

        // Get the new borrow ID
        $borrowId = $conn->insert_id;

        // Update item status
        $updateQuery = "UPDATE library_items SET status = 'borrowed' WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("i", $itemId);
        $stmt->execute();

        // Generate encrypted data for QR code using the encryption_utils function
        $encryptedData = encryptBorrowData($borrowCode, $itemId, $userId);
        
        // Get user email and name for notification
        $userQuery = "SELECT email, firstName, lastName FROM users WHERE id = ?";
        $stmt = $conn->prepare($userQuery);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $userResult = $stmt->get_result();
        $userData = $userResult->fetch_assoc();
        
        // Format the name and date for email
        $userName = $userData['firstName'] . ' ' . $userData['lastName'];
        $formattedDueDate = date('F j, Y', strtotime($dueDate));
        
        // Send borrow notification email
        $emailSent = sendBorrowNotification(
            $userData['email'],
            $userName,
            $item['title'],
            $formattedDueDate,
            $borrowCode
        );

        // Commit transaction
        $conn->commit();

        // Return success response for AJAX
        $response = [
            'success' => true,
            'message' => "Item borrowed successfully!",
            'borrowCode' => $borrowCode,
            'encryptedData' => $encryptedData, // This will be fully encrypted and random-looking
            'dueDate' => date('F j, Y', strtotime($dueDate)),
            'title' => $item['title'],
            'emailSent' => $emailSent
        ];
        echo json_encode($response);
        exit;
    } catch (Exception $e) {
        // Rollback on error
        $conn->rollback();

        // Return error response for AJAX
        $response = [
            'success' => false,
            'message' => "Error borrowing item: " . $e->getMessage()
        ];
        echo json_encode($response);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Borrow Item</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/borrow.css">
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
    <style>
        /* Additional mobile-responsive styles */
        @media (max-width: 768px) {
            .swal2-popup {
                padding: 1em !important;
                width: 95% !important;
                max-width: 100% !important;
            }

            .item-details {
                flex-direction: column !important;
                align-items: center !important;
            }

            .item-cover {
                margin-bottom: 15px !important;
                max-width: 200px !important;
            }

            .item-info {
                padding-left: 0 !important;
                text-align: center !important;
            }

            .item-meta {
                grid-template-columns: 1fr 1fr !important;
                text-align: left !important;
            }

            .terms-list ul {
                padding-left: 20px !important;
            }

            .success-message p {
                font-size: 14px !important;
            }

            #swal-qrcode img {
                max-width: 180px !important;
                height: auto !important;
            }

            .content-container {
                padding: 10px !important;
            }

            .borrow-code {
                word-break: break-all !important;
                font-size: 14px !important;
            }

            .swal2-actions {
                flex-direction: column !important;
                gap: 10px !important;
            }

            .swal2-actions button {
                margin: 0 !important;
                width: 100% !important;
            }

            .swal2-footer {
                padding-top: 10px !important;
            }

            #printQrBtn {
                width: 100% !important;
            }

            .item-title {
                font-size: 18px !important;
            }
        }

        .info-icon {
            margin-right: 10px;
            font-size: 16px;
            color: #2e7d32;
        }

        /* QR code container styles */
        .qr-container {
            position: relative;
            margin: 0 auto;
            max-width: 220px;
        }

        .qr-container img {
            max-width: 100%;
            height: auto;
        }

        /* Modified toggle button for QR code modes - Admin only */
        .qr-toggle {
            display: none;
            /* Hide by default */
            justify-content: center;
            margin: 15px 0;
        }

        .qr-toggle button {
            background-color: #f1f1f1;
            border: none;
            padding: 5px 10px;
            margin: 0 5px;
            cursor: pointer;
            border-radius: 4px;
            font-size: 12px;
        }

        .qr-toggle button.active {
            background-color: #4361ee;
            color: white;
        }

        /* Admin-specific styles */
        body.admin-user .qr-toggle {
            display: flex;
            /* Only show to admins */
        }
    </style>
</head>

<body
    class="<?php echo isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin' ? 'admin-user' : 'student-user'; ?>">
    <div id="qrCodeContainer" style="display:none;"></div>
    <div id="secureQrCodeContainer" style="display:none;"></div>

    <script src="javascript/scripts.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const isAdmin = document.body.classList.contains('admin-user');

            showBorrowModal();

            function showBorrowModal() {
                const modalHtml = `
                    <div class="content-container" style="padding: 15px;">
                        <div class="section-header">
                            <h2>Borrow Item</h2>
                        </div>

                        <div class="item-details" style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px;">
                            <div class="item-cover" style="flex: 0 0 auto; max-width: 150px;">
                                <img src="<?php echo htmlspecialchars($item['cover']); ?>"
                                    alt="<?php echo htmlspecialchars($item['title']); ?> cover" style="width: 100%; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                            </div>
                            <div class="item-info" style="flex: 1; padding-left: 15px;">
                                <h1 class="item-title" style="font-size: 22px; margin-top: 0; margin-bottom: 5px;"><?php echo htmlspecialchars($item['title']); ?></h1>
                                <div class="item-author" style="color: #666; margin-bottom: 15px;">by <?php echo htmlspecialchars($item['author']); ?></div>

                                <div class="item-meta" style="display: grid; grid-template-columns: auto 1fr; grid-gap: 5px 10px; font-size: 14px;">
                                    <div class="item-label" style="font-weight: bold;">Category:</div>
                                    <div><?php echo ucfirst(htmlspecialchars($item['category'])); ?></div>

                                    <div class="item-label" style="font-weight: bold;">Year:</div>
                                    <div><?php echo htmlspecialchars($item['year']); ?></div>

                                    <div class="item-label" style="font-weight: bold;">Status:</div>
                                    <div><?php echo ucfirst(htmlspecialchars($item['status'])); ?></div>

                                    <div class="item-label" style="font-weight: bold;">Borrow Period:</div>
                                    <div>14 days</div>
                                </div>
                            </div>
                        </div>

                        <div class="terms-list" style="background-color: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                            <ul style="margin-top: 10px; padding-left: 30px;">
                            <h3 style="margin-top: 0;">Borrowing Terms & Conditions</h3><br>
                                <li>Items can be borrowed for a period of 14 days.</li>
                                <li>Late returns may result in fines or suspension of borrowing privileges.</li>
                                <li>Damaged or lost items must be replaced or paid for.</li>
                                <li>Each student can borrow up to 2 books at a time.</li>
                            </ul>
                        </div>
                        
                        <div class="terms-agreement" style="margin-bottom: 10px;">
                            <label style="display: flex; align-items: flex-start; cursor: pointer;">
                                <input type="checkbox" id="terms_agreement" required style="margin-top: 3px; margin-right: 8px;">
                                <span>I have read and agree to the borrowing terms and conditions</span>
                            </label>
                        </div>
                    </div>
                `;

                // Show the combined modal
                Swal.fire({
                    html: modalHtml,
                    showCancelButton: true,
                    confirmButtonText: 'Confirm',
                    cancelButtonText: 'Cancel',
                    confirmButtonColor: '#4361ee',
                    cancelButtonColor: '#e63946',
                    width: '800px',
                    padding: '1.5em',
                    customClass: {
                        container: 'swal2-container-custom',
                        popup: 'swal2-popup-custom',
                        htmlContainer: 'swal2-html-container-custom',
                        actions: 'swal2-actions-custom'
                    },
                    showCloseButton: true,
                    allowOutsideClick: false,
                    preConfirm: () => {
                        const termsAgreement = document.getElementById('terms_agreement').checked;
                        if (!termsAgreement) {
                            Swal.showValidationMessage('You must agree to the terms and conditions');
                            return false;
                        }
                        return true;
                    }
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

                        // Send AJAX request to process the borrow action
                        const formData = new FormData();
                        formData.append('action', 'confirm_borrow');

                        fetch('<?php echo $_SERVER['PHP_SELF'] . '?id=' . $itemId; ?>', {
                                method: 'POST',
                                body: formData
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    generateQrCode(data.encryptedData);

                                    setTimeout(() => {
                                        showSuccessModal(data);
                                    }, 300);
                                } else {
                                    // Show error message
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'Error',
                                        text: data.message,
                                        confirmButtonColor: '#4361ee'
                                    }).then(() => {
                                        window.location.href = 'available_items.php';
                                    });
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'An unexpected error occurred. Please try again.',
                                    confirmButtonColor: '#4361ee'
                                }).then(() => {
                                    window.location.href = 'available_items.php';
                                });
                            });
                    } else {
                        // User canceled, redirect back to available items
                        window.location.href = 'available_items.php';
                    }
                });
            }

            // Function to generate secure QR code
            function generateQrCode(encryptedData) {
                // Clear previous QR code
                document.getElementById('secureQrCodeContainer').innerHTML = '';

                // Generate secure QR code (encrypted data)
                new QRCode(document.getElementById("secureQrCodeContainer"), {
                    text: encryptedData,
                    width: 200,
                    height: 200,
                    colorDark: "#000000",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
            }

            // Function to display success modal with QR code
            function showSuccessModal(data) {
                // Get the QR code image
                const secureQrCodeImg = document.getElementById('secureQrCodeContainer').querySelector('img');

                // Create QR code container with CMU logo watermark
                const qrContainerHtml = `
                    <div class="qr-container">
                        <img src="${secureQrCodeImg.src}" alt="Secure QR Code" id="displayedQrCode">
                    </div>
                `;

                // Show success modal with QR code
                Swal.fire({
                    title: 'Borrow Successfully!',
                    icon: 'success',
                    html: `
                    <div class="success-message" style="text-align: center;">
                        <h2 style="margin-bottom: 10px;"><strong>${data.title}</strong></h2>
                        <p style="margin-bottom: 10px;">The book is due to be returned by <strong>${data.dueDate}</strong>.</p>
                        ${qrContainerHtml}<br>
                        <p style="margin-bottom: 15px;">Present this QR code when returning the item.</p>
                    </div>
                `,
                    showCancelButton: true,
                    confirmButtonText: 'View Borrowed Books',
                    cancelButtonText: 'Browse More Books',
                    confirmButtonColor: '#4361ee',
                    cancelButtonColor: '#4361ee',
                    footer: '<button id="printQrBtn" class="btn btn-primary" style="width: 50%; padding: 10px; background-color: #4361ee; color: white; border: none; border-radius: 4px; cursor: pointer;">Print QR Code</button>',
                    width: 'auto',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'borrowed_items.php';
                    } else {
                        window.location.href = 'available_items.php';
                    }
                });

                // Add event listener for the print button in the footer
                document.getElementById('printQrBtn').addEventListener('click', function() {
                    const qrSrc = document.getElementById('displayedQrCode').src;
                    printQrCode(data.borrowCode, data.title, data.dueDate, qrSrc);
                });
            }

            // Print QR code function
            function printQrCode(borrowCode, itemTitle, dueDate, qrSrc) {
                const printWindow = window.open('', '_blank');

                printWindow.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Borrow QR Code</title>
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
                            </div>
                            <div class="item-title"><strong>${itemTitle}</strong></div><br>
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
        });
    </script>
</body>

</html>