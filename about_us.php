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

// Set isLoggedIn variable
$isLoggedIn = isset($_SESSION['user_id']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/about.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body>
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'manage_books.php' : 'http://localhost/E-Library/index.php'; ?>"
                    class="logo-link">
                    <div class="logo">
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
                <div class="nav-links" id="navLinks" <?php echo (!$isLoggedIn) ? 'style="display: none;"' : ''; ?>>
                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <a href="index.php?dashboard" class="nav-books">Home</a>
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

    <main class="about-us-container">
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

                    <?php if (isset($currentUser['isAdmin']) && $currentUser['isAdmin']): ?>
                        <li>
                            <a href="scan_qr.php">
                                📷 Scan QR Code
                            </a>
                        </li>
                    <?php endif; ?>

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

        <div class="about-us-content">
            <section class="project-overview">
                <h1>About Us</h1>
                <h2>Project Overview</h2>
                <p>Our Library Management System is a comprehensive digital solution designed to streamline library
                    operations, making book borrowing, reservation, and management more efficient for students and staff
                    at CMU.</p><br>

                <h2>Our Mission</h2>
                <p>To provide a user-friendly, efficient, and technologically advanced library management system that
                    supports the academic community by making resource access and management easier.</p>
            </section>

            <section class="development-team">
                <h2>Our Development Team</h2>
                <div class="team-members">
                    <div class="team-member">
                        <div class="member-image">
                            <img src="image/devs/aldana.jpeg" alt="Mark Aldana">
                        </div>
                        <div class="member-info">
                            <h3>Mark Aldana</h3>
                            <p class="role">Back-End Developer</p>
                        </div>
                    </div>

                    <div class="team-member">
                        <div class="member-image">
                            <img src="image/devs/cana.jpg" alt="James Cana">
                        </div>
                        <div class="member-info">
                            <h3>James Caña</h3>
                            <p class="role">Full-Stack Developer</p>
                        </div>
                    </div>

                    <div class="team-member">
                        <div class="member-image">
                            <img src="image/devs/mesina.jpeg" alt="Cyrus Mesina">
                        </div>
                        <div class="member-info">
                            <h3>Cyrus Mesina</h3>
                            <p class="role">Front-End Developer</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
</body>

</html>