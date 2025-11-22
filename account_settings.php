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

$error = '';
$success = '';

// Handle form submission for profile updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updateProfile'])) {
    $firstName = $_POST['settingsFirstName'];
    $middleName = $_POST['settingsMiddleName'] ?? '';
    $lastName = $_POST['settingsLastName'] ?? $currentUser['lastName'];
    $email = $_POST['settingsEmail'];

    // Validate input
    // Check if email already exists (except current user)
    if ($email !== $currentUser['email']) {
        $checkEmail = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $conn->prepare($checkEmail);
        $stmt->bind_param("si", $email, $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already in use by another account.";
        }
    }

    if (empty($error)) {
        // Update user data
        $updateQuery = "UPDATE users SET firstName = ?, middleName = ?, lastName = ?, email = ? WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("ssssi", $firstName, $middleName, $lastName, $email, $userId);

        if ($stmt->execute()) {
            $success = "Profile settings updated successfully!";

            // Refresh user data
            $stmt = $conn->prepare($userQuery);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $currentUser = $result->fetch_assoc();
        } else {
            $error = "Error updating profile settings: " . $conn->error;
        }
    }
}

// Handle password change via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changePassword'])) {
    $currentPassword = $_POST['currentPassword'];
    $newPassword = $_POST['newPassword'];
    $confirmPassword = $_POST['confirmPassword'];

    // Verify current password
    if (!password_verify($currentPassword, $currentUser['password'])) {
        echo json_encode(['status' => 'error', 'message' => 'Current password is incorrect.']);
        exit;
    }

    // Check if new passwords match
    if ($newPassword !== $confirmPassword) {
        echo json_encode(['status' => 'error', 'message' => 'New passwords do not match.']);
        exit;
    }

    // Update password
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    $updateQuery = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("si", $hashedPassword, $userId);

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Password updated successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Error updating password: ' . $conn->error]);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
                style="<?php echo (!isset($_SESSION['user_id']) || (isset($_GET['login']) || isset($_GET['register']))) ? 'display: none;' : ''; ?>">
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
                <div class="account-settings-page" id="accountSettingsPage">
                    <div class="section-header">
                        <h2>Account Settings</h2>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="error-message" id="settingsError"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form id="accountSettingsForm" method="post" action="">
                        <input type="hidden" name="updateProfile" value="1">
                        <div class="settings-row">
                            <div class="form-group">
                                <label for="settingsFirstName">First Name</label>
                                <input type="text" class="form-control" id="settingsFirstName" name="settingsFirstName"
                                    value="<?php echo htmlspecialchars($currentUser['firstName']); ?>" required>
                            </div>

                            <?php if (!isset($currentUser['isAdmin']) || $currentUser['isAdmin'] != true): ?>
                                <div class="form-group">
                                    <label for="settingsMiddleName">Middle Name</label>
                                    <input type="text" class="form-control" id="settingsMiddleName"
                                        name="settingsMiddleName"
                                        value="<?php echo htmlspecialchars($currentUser['middleName'] ?? ''); ?>">
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="settings-row">
                            <?php if (!isset($currentUser['isAdmin']) || $currentUser['isAdmin'] != true): ?>
                                <div class="form-group">
                                    <label for="settingsLastName">Last Name</label>
                                    <input type="text" class="form-control" id="settingsLastName" name="settingsLastName"
                                        value="<?php echo htmlspecialchars($currentUser['lastName']); ?>" required>
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="settingsEmail">Email</label>
                                <input type="email" class="form-control" id="settingsEmail" name="settingsEmail"
                                    value="<?php echo htmlspecialchars($currentUser['email']); ?>" disabled>
                            </div>
                        </div>

                        <?php if (!isset($currentUser['isAdmin']) || $currentUser['isAdmin'] != true): ?>
                            <div class="form-group">
                                <label for="settingsStudentNumber">Student Number</label>
                                <input type="text" class="form-control" id="settingsStudentNumber"
                                    value="<?php echo htmlspecialchars($currentUser['studentNumber']); ?>" disabled>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </form>

                    <br>
                    <div class="password-section">
                        <h2>Password and security</h2><br>
                        <p>Change your account password by clicking the button below.</p><br>
                        <button type="button" id="changePasswordBtn" class="btn btn-primary">Change Password</button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (!empty($success)): ?>
                Swal.fire({
                    title: 'Success!',
                    text: '<?php echo $success; ?>',
                    icon: 'success',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#4CAF50'
                });
            <?php endif; ?>

            // Change Password button click handler
            document.getElementById('changePasswordBtn').addEventListener('click', function() {
                Swal.fire({
                    title: 'Change Password',
                    html: '<div class="form-group">' +
                        '<label for="currentPassword">Current Password</label>' +
                        '<input type="password" id="currentPassword" class="swal2-input" placeholder="Enter current password" required>' +
                        '</div>' +
                        '<div class="form-group">' +
                        '<label for="newPassword">New Password</label>' +
                        '<input type="password" id="newPassword" class="swal2-input" placeholder="Enter new password" required>' +
                        '</div>' +
                        '<div class="form-group">' +
                        '<label for="confirmPassword">Confirm New Password</label>' +
                        '<input type="password" id="confirmPassword" class="swal2-input" placeholder="Confirm new password" required>' +
                        '</div>',
                    focusConfirm: false,
                    showCancelButton: true,
                    confirmButtonText: 'Change Password',
                    confirmButtonColor: '#4895ef',
                    cancelButtonText: 'Cancel',
                    preConfirm: () => {
                        const currentPassword = document.getElementById('currentPassword').value;
                        const newPassword = document.getElementById('newPassword').value;
                        const confirmPassword = document.getElementById('confirmPassword').value;

                        if (!currentPassword || !newPassword || !confirmPassword) {
                            Swal.showValidationMessage('All fields are required');
                            return false;
                        }

                        if (newPassword !== confirmPassword) {
                            Swal.showValidationMessage('New passwords do not match');
                            return false;
                        }

                        return {
                            currentPassword,
                            newPassword,
                            confirmPassword
                        };
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Submit password change via AJAX
                        $.ajax({
                            url: 'account_settings.php',
                            type: 'POST',
                            data: {
                                changePassword: 1,
                                currentPassword: result.value.currentPassword,
                                newPassword: result.value.newPassword,
                                confirmPassword: result.value.confirmPassword
                            },
                            dataType: 'json',
                            success: function(response) {
                                if (response.status === 'success') {
                                    Swal.fire({
                                        title: 'Success!',
                                        text: response.message,
                                        icon: 'success',
                                        confirmButtonText: 'OK',
                                        confirmButtonColor: '#4CAF50'
                                    });
                                } else {
                                    Swal.fire({
                                        title: 'Error!',
                                        text: response.message,
                                        icon: 'error',
                                        confirmButtonText: 'OK',
                                        confirmButtonColor: '#F44336'
                                    });
                                }
                            },
                            error: function() {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'There was a problem processing your request',
                                    icon: 'error',
                                    confirmButtonText: 'OK',
                                    confirmButtonColor: '#F44336'
                                });
                            }
                        });
                    }
                });
            });
        });
    </script>

    <style>
        /* Additional styling for password section */
        .password-section {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
        }

        /* SweetAlert2 form styling */
        .swal2-popup .form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        .swal2-popup .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .swal2-popup .swal2-input {
            width: 100%;
            margin: 5px 0;
        }
    </style>
</body>

</html>