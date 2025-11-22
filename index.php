<?php
session_start();
require_once 'database.php';

// Check if user is already logged in
$isLoggedIn = isset($_SESSION['user_id']);
$currentUser = null;

if ($isLoggedIn) {
    // Get current user data
    $userId = $_SESSION['user_id'];
    $userQuery = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($userQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $currentUser = $result->fetch_assoc();

        // Redirect admin to manage_books.php if they're on the index page
        if (
            isset($currentUser['isAdmin']) && $currentUser['isAdmin'] &&
            basename($_SERVER['PHP_SELF']) === 'index.php' &&
            !isset($_GET['search']) && !isset($_GET['category']) &&
            !isset($_GET['landing'])
        ) {
            header("Location: manage_books.php");
            exit();
        }
    } else {
        // User not found in database
        session_destroy();
        $isLoggedIn = false;
    }
}

// Check if we're displaying the landing page
$showLanding = !isset($_GET['dashboard']) && !isset($_GET['search']) && !isset($_GET['category']) && !$isLoggedIn;

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['loginEmail'];
    $password = $_POST['loginPassword'];
    $error = '';

    // Validate credentials
    $loginQuery = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($loginQuery);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Check if user is an admin trying to log in through student tab
        if ($user['isAdmin']) {
            $error = "Please use the Admin tab to login as an administrator";
        } else {
            // Verify password for regular student user
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['login_success'] = true; // Set success flag

                // Redirect to dashboard
                header("Location: login_success.php?redirect=index.php?dashboard");
                exit();
            } else {
                $error = "Invalid password";
            }
        }
    } else {
        $error = "User not found";
    }
}

// Handle admin login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adminLogin'])) {
    $email = $_POST['adminEmail'];
    $password = $_POST['adminPassword'];
    $adminError = '';

    // Validate admin credentials
    $adminQuery = "SELECT * FROM users WHERE email = ?";
    $stmt = $conn->prepare($adminQuery);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $admin = $result->fetch_assoc();

        // Check if this is actually an admin
        if (!$admin['isAdmin']) {
            $adminError = "This account does not have admin privileges. Please use the Student tab.";
        } else {
            // Verify password for admin account
            if (password_verify($password, $admin['password'])) {
                // Set session
                $_SESSION['user_id'] = $admin['id'];
                $_SESSION['admin_login_success'] = true; // Set admin success flag

                // Send to intermediate page
                header("Location: login_success.php?redirect=manage_books.php&admin=1");
                exit();
            } else {
                $adminError = "Invalid password";
            }
        }
    } else {
        $adminError = "Admin account not found";
    }
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $firstName = $_POST['firstName'];
    $middleName = $_POST['middleName'] ?? '';
    $lastName = $_POST['lastName'];
    $email = $_POST['email'];
    $studentNumber = $_POST['studentNumber'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $error = '';
    $success = '';

    // Validate CMU email format
    if (!preg_match('/^[0-9]+@cityofmalabonuniversity\.edu\.ph$/', $email)) {
        $error = "Please use your CMU email address";
    }
    // Validate input
    elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match";
    } else {
        // Check if email already exists
        $checkEmail = "SELECT id FROM users WHERE email = ?";
        $stmt = $conn->prepare($checkEmail);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already in use";
        } else {
            // Check if student number already exists
            $checkStudent = "SELECT id FROM users WHERE studentNumber = ?";
            $stmt = $conn->prepare($checkStudent);
            $stmt->bind_param("s", $studentNumber);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "Student number already registered";
            } else {
                // Hash password
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Insert new user
                $insertUser = "INSERT INTO users (firstName, middleName, lastName, email, studentNumber, password) 
                               VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($insertUser);
                $stmt->bind_param("ssssss", $firstName, $middleName, $lastName, $email, $studentNumber, $hashedPassword);

                if ($stmt->execute()) {
                    $success = "Registration successful! You can now login.";
                    $_SESSION['registration_success'] = true; // Set registration success flag
                } else {
                    $error = "Registration failed: " . $conn->error;
                }
            }
        }
    }
}

// Get search term and category filter
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';

$booksQuery = "SELECT * FROM library_items WHERE 1=1";
$queryParams = [];

if (!empty($searchTerm)) {
    $booksQuery .= " AND (title LIKE ? OR author LIKE ? OR category LIKE ?)";
    $search = "%$searchTerm%";
    $queryParams[] = $search;
    $queryParams[] = $search;
    $queryParams[] = $search;
}

if ($categoryFilter != 'all') {
    $booksQuery .= " AND category = ?";
    $queryParams[] = $categoryFilter;
}

$stmt = $conn->prepare($booksQuery);

if (!empty($queryParams)) {
    $types = str_repeat('s', count($queryParams));
    $stmt->bind_param($types, ...$queryParams);
}

$stmt->execute();
$booksResult = $stmt->get_result();

// Get total book count for landing page stats
$statsQuery = "SELECT COUNT(*) as total_books FROM library_items";
$statsResult = $conn->query($statsQuery);
$totalBooks = $statsResult->fetch_assoc()['total_books'];

// Get user count
$userStatsQuery = "SELECT COUNT(*) as total_users FROM users WHERE isAdmin = 0";
$userStatsResult = $conn->query($userStatsQuery);
$totalUsers = $userStatsResult->fetch_assoc()['total_users'];

// Get borrowed books count
$borrowedStatsQuery = "SELECT COUNT(*) as total_borrowed FROM borrowed_items WHERE returned = 0";
$borrowedStatsResult = $conn->query($borrowedStatsQuery);
$totalBorrowed = $borrowedStatsResult->fetch_assoc()['total_borrowed'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $showLanding ? 'CMU Library' : 'Home'; ?></title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body
    class="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'admin-user' : 'student-user'; ?>">
    <?php if ($showLanding): ?>
        <!-- Landing Page -->
        <div class="landing-page">
            <header class="landing-header">
                <div class="container">
                    <nav class="navbar">
                        <div class="logo">
                            <img src="cmulogo.png" alt="CMU Logo" width="30" height="30">
                            <span>CMU Library</span>
                        </div>
                        <div class="user-auth">
                            <a href="?dashboard" class="btn btn-outline">Login</a>
                            <a href="?dashboard&register=1" class="btn btn-primary">Register</a>
                        </div>
                    </nav>
                </div>
            </header>

            <main class="landing-main">
                <h1 class="landing-title">Welcome to CMU Library</h1>
                <p class="landing-subtitle">Your gateway to knowledge and resources. Explore our collection, borrow books,
                    and discover new ideas.</p>

                <div class="landing-cta">
                    <a href="?dashboard" class="btn btn-primary">Get Started</a>
                    <a href="https://cityofmalabonuniversity.edu.ph" class="btn btn-outline">Visit CMU</a>
                </div>

                <div class="landing-features" id="features">
                    <div class="feature-card">
                        <div class="feature-icon">📚</div>
                        <div class="stats-counter"><?php echo $totalBooks; ?></div>
                        <h3 class="feature-title">Books Available</h3>
                        <p class="feature-description">Browse our collection of academic and literature resources</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">🔍</div>
                        <h3 class="feature-title">Easy Search</h3>
                        <p class="feature-description">Find resources quickly with our powerful search system</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">📱</div>
                        <h3 class="feature-title">QR Borrowing</h3>
                        <p class="feature-description">Borrow books seamlessly with QR code</p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">👥</div>
                        <div class="stats-counter"><?php echo $totalUsers; ?></div>
                        <h3 class="feature-title">Active Users</h3>
                        <p class="feature-description">Join our growing community of readers and researchers</p>
                    </div>
                </div>


            </main>

            <footer class="landing-footer">
                <div class="container">
                    <p>&copy; <?php echo date('Y'); ?> CMU Library. All rights reserved.</p>
                </div>
            </footer>
        </div>

    <?php else: ?>
        <!-- Regular Header -->
        <header>
            <div class="container">
                <nav class="navbar">
                    <a href="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'manage_books.php' : 'http://localhost/E-Library/index.php'; ?>"
                        style="text-decoration: none; color: inherit;">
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
                    <div class="nav-links" <?php echo (!$isLoggedIn) ? 'style="display: none;"' : ''; ?>>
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
                        <?php if ($isLoggedIn): ?>
                            <div class="user-welcome">
                                <span id="userName"><?php echo htmlspecialchars($currentUser['firstName']); ?>
                                    <?php echo htmlspecialchars($currentUser['lastName']); ?></span>
                                <?php if ($currentUser['isAdmin']): ?>
                                <?php endif; ?>
                                <a href="logout.php" class="btn btn-outline" id="logoutBtn">Logout</a>
                            </div>
                        <?php endif; ?>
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
                    <!-- Login Form - Show by default if not logged in and dashboard is requested -->
                    <div class="auth-forms" id="loginForm"
                        style="<?php echo (!$isLoggedIn && !isset($_GET['register'])) ? 'display: block;' : 'display: none;'; ?>">
                        <h2>Login to CMU Library</h2>

                        <div class="tabs">
                            <div class="tab active" id="studentTab">Student</div>
                            <div class="tab" id="adminTab">Admin</div>
                        </div>

                        <div class="tab-content active" id="studentLoginContent">
                            <form id="loginFormElement" method="post" action="index.php?dashboard">
                                <div class="form-group">
                                    <label for="loginEmail">Email</label>
                                    <input type="email" class="form-control" id="loginEmail" name="loginEmail" required>
                                </div>
                                <div class="form-group">
                                    <label for="loginPassword">Password</label>
                                    <input type="password" class="form-control" id="loginPassword" name="loginPassword"
                                        required>
                                </div>
                                <a href="forgot_password.php" style="float: right;">Forgot Password?</a><br><br>
                                <?php if (isset($error) && isset($_POST['login'])): ?>
                                <?php endif; ?>
                                <button type="submit" name="login" class="btn btn-primary"
                                    style="width: 100%;">Login</button>
                            </form>
                            <div class="auth-switch">
                                Don't have an account? <a href="index.php?dashboard&register=1"
                                    id="switchToRegister">Register now</a>
                                <br>
                            </div>
                        </div>

                        <div class="tab-content" id="adminLoginContent">
                            <form id="adminLoginFormElement" method="post" action="index.php?dashboard">
                                <div class="form-group">
                                    <label for="adminEmail">Email</label>
                                    <input type="email" class="form-control" id="adminEmail" name="adminEmail" required>
                                </div>
                                <div class="form-group">
                                    <label for="adminPassword">Password</label>
                                    <input type="password" class="form-control" id="adminPassword" name="adminPassword"
                                        required>
                                </div>
                                <?php if (isset($adminError) && isset($_POST['adminLogin'])): ?>
                                <?php endif; ?>
                                <button type="submit" name="adminLogin" class="btn btn-primary"
                                    style="width: 100%;">Login</button>
                            </form>
                        </div>
                    </div>

                    <!-- Registration Form -->
                    <div class="auth-forms" id="registerForm"
                        style="<?php echo (isset($_GET['register'])) ? 'display: block;' : 'display: none;'; ?>">
                        <h2>Create an Account</h2>
                        <form id="registerFormElement" method="post" action="index.php?dashboard&register=1">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="firstName">First Name</label>
                                    <input type="text" class="form-control" id="firstName" name="firstName" required>
                                </div>
                                <div class="form-group">
                                    <label for="middleName">Middle Name</label>
                                    <input type="text" class="form-control" id="middleName" name="middleName">
                                </div>
                                <div class="form-group">
                                    <label for="lastName">Last Name</label>
                                    <input type="text" class="form-control" id="lastName" name="lastName" required>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" class="form-control" id="email" name="email"
                                    placeholder="Use your CMU email" required>
                            </div>
                            <div class="form-group">
                                <label for="studentNumber">Student Number</label>
                                <input type="text" class="form-control" id="studentNumber" name="studentNumber" required>
                            </div>
                            <div class="form-group">
                                <label for="password">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="form-group">
                                <label for="confirmPassword">Confirm Password</label>
                                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword"
                                    required>
                            </div>
                            <button type="submit" name="register" class="btn btn-primary"
                                style="width: 100%;">Register</button>
                        </form>
                        <div class="auth-switch">
                            Already have an account? <a href="index.php?dashboard" id="switchToLogin">Login</a>
                        </div>
                    </div>

                    <!-- Main Library Content -->
                    <?php if ($isLoggedIn): ?>
                        <h2
                            class="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'admin-user' : 'student-user'; ?>">
                            Home</h2><br>
                    <?php endif; ?>
                    <div id="libraryContent"
                        style="<?php echo (!$isLoggedIn && !isset($_GET['search']) && !isset($_GET['category'])) || (isset($currentUser['isAdmin']) && $currentUser['isAdmin'] && !isset($_GET['search']) && !isset($_GET['category'])) ? 'display: none;' : 'display: block;'; ?>">
                    <div id="libraryContent"
                            style="<?php echo (!$isLoggedIn && !isset($_GET['search']) && !isset($_GET['category'])) || (isset($currentUser['isAdmin']) && $currentUser['isAdmin'] && !isset($_GET['search']) && !isset($_GET['category'])) ? 'display: none;' : 'display: block;'; ?>">
                            <div class="search-container">
                                <form action="index.php" method="GET">
                                    <input type="hidden" name="dashboard" value="1">
                                    <input type="text" id="searchInput" name="search" placeholder="Type to search"
                                        value="<?php echo htmlspecialchars($searchTerm); ?>">
                                    <button type="submit" class="btn btn-primary" id="searchBtn">Search</button>
                                    <?php if ($categoryFilter != 'all'): ?>
                                        <input type="hidden" name="category"
                                            value="<?php echo htmlspecialchars($categoryFilter); ?>">
                                    <?php endif; ?>
                                </form>
                            </div>

                            <?php
                            // Check the number of books borrowed by the user
                            $borrowedQuery = "SELECT COUNT(*) as borrowed_count FROM borrowed_items WHERE userId = ? AND returned = 0";
                            $stmt = $conn->prepare($borrowedQuery);
                            $stmt->bind_param("i", $userId);
                            $stmt->execute();
                            $borrowedResult = $stmt->get_result();
                            $borrowedCount = $borrowedResult->fetch_assoc()['borrowed_count'];

                            // Determine if the user has reached their borrowing limit (for non-admin users)
                            $hasReachedBorrowLimit = (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']) && $borrowedCount >= 2;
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
                                            href="borrowed_items.php">return</a> at least one currently borrowed item.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="category-filter">
                                <div class="filter-title">Browse by Category</div>
                                <div class="filter-options">
                                    <a href="index.php?dashboard<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'all' ? 'active' : ''; ?>"
                                        data-category="all">All</a>
                                    <a href="index.php?dashboard&category=science<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'science' ? 'active' : ''; ?>"
                                        data-category="science">Science</a>
                                    <a href="index.php?dashboard&category=math<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'math' ? 'active' : ''; ?>"
                                        data-category="math">Mathematics</a>
                                    <a href="index.php?dashboard&category=history<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'history' ? 'active' : ''; ?>"
                                        data-category="history">History</a>
                                    <a href="index.php?dashboard&category=literature<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'literature' ? 'active' : ''; ?>"
                                        data-category="literature">Literature</a>
                                    <a href="index.php?dashboard&category=technology<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'technology' ? 'active' : ''; ?>"
                                        data-category="technology">Technology</a>
                                    <a href="index.php?dashboard&category=arts<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                        class="filter-chip <?php echo $categoryFilter == 'arts' ? 'active' : ''; ?>"
                                        data-category="arts">Arts</a>
                                </div>
                            </div>

                            <div class="gallery" id="booksGallery">
                                <!-- Books will be loaded from PHP -->
                                <?php
                                if ($booksResult->num_rows > 0) {
                                    while ($book = $booksResult->fetch_assoc()) {
                                        echo '<div class="book-card">';
                                        echo '<div class="book-cover">';
                                        echo '<img src="' . htmlspecialchars($book['cover']) . '" alt="' . htmlspecialchars($book['title']) . ' cover">';
                                        echo '</div>';
                                        echo '<div class="book-info">';
                                        echo '<h3>' . htmlspecialchars($book['title']) . '</h3>';
                                        echo '<p>By ' . htmlspecialchars($book['author']) . '</p>';
                                        echo '<p>Category: ' . ucfirst(htmlspecialchars($book['category'])) . '</p>';
                                        echo '<p>Year: ' . htmlspecialchars($book['year']) . '</p>';
                                        echo '<div class="book-actions">';

                                        if ($isLoggedIn) {
                                            if ($book['status'] === 'available') {
                                                if ($hasReachedBorrowLimit) {
                                                    echo '<button class="btn btn-secondary action-btn" disabled title="You have reached your borrowing limit of 2 books">Limit Reached</button>';
                                                } else {
                                                    echo '<a href="borrow.php?id=' . $book['id'] . '" class="btn btn-primary action-btn borrow-btn" data-title="' . htmlspecialchars($book['title']) . '">Borrow</a>';
                                                    echo '<div style="margin: 0 10px; display: inline-block;"></div>';
                                                    echo '<a href="reserve.php?id=' . $book['id'] . '" class="btn btn-primary action-btn reserve-btn" data-title="' . htmlspecialchars($book['title']) . '">Reserve</a>';
                                                }
                                            } else {
                                                echo '<button class="btn btn-primary action-btn" disabled>' . ucfirst($book['status']) . '</button>';
                                            }
                                        }

                                        echo '</div></div></div>';
                                    }
                                } else {
                                    echo '<div class="empty-state"><p>No books available matching your criteria.</p></div>';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
        </main>
    <?php endif; ?>

    <script src="javascript/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Handle tab switching between student and admin login
            const studentTab = document.getElementById('studentTab');
            const adminTab = document.getElementById('adminTab');
            const studentContent = document.getElementById('studentLoginContent');
            const adminContent = document.getElementById('adminLoginContent');

            if (studentTab && adminTab) {
                studentTab.addEventListener('click', function() {
                    studentTab.classList.add('active');
                    adminTab.classList.remove('active');
                    studentContent.classList.add('active');
                    adminContent.classList.remove('active');
                });

                adminTab.addEventListener('click', function() {
                    adminTab.classList.add('active');
                    studentTab.classList.remove('active');
                    adminContent.classList.add('active');
                    studentContent.classList.remove('active');
                });
            }

            // Handle account navigation links
            document.querySelectorAll('#switchToRegister').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = 'index.php?dashboard&register=1';
                });
            });

            document.querySelectorAll('#switchToLogin').forEach(link => {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = 'index.php?dashboard';
                });
            });

            // Email validation for registration
            const emailInput = document.getElementById('email');
            if (emailInput) {
                emailInput.addEventListener('blur', function() {
                    const email = this.value;
                    const validCmuEmail = /^[0-9]+@cityofmalabonuniversity\.edu\.ph$/.test(email);

                    if (email && !validCmuEmail) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Invalid Email',
                            text: 'Please use your valid CMU email address',
                            confirmButtonColor: "#4361ee"
                        });
                    }
                });
            }

            // Handle PHP session messages
            <?php if (isset($_SESSION['registration_success']) && $_SESSION['registration_success']): ?>
                Swal.fire({
                    position: "center",
                    icon: "success",
                    title: "Registration Successful",
                    text: "Your account has been created successfully!",
                    showConfirmButton: true,
                    confirmButtonText: "Proceed to Login",
                    confirmButtonColor: "#4361ee"
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = "index.php?dashboard";
                    }
                });
                <?php unset($_SESSION['registration_success']); ?>
            <?php endif; ?>

            // Handle error messages
            <?php if (isset($error) && !empty($error)): ?>
                <?php if (isset($_POST['login'])): ?>
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        title: "Login Failed",
                        text: "<?php echo $error; ?>",
                        confirmButtonColor: "#4361ee"
                    });
                <?php elseif (isset($_POST['register'])): ?>
                    Swal.fire({
                        position: "center",
                        icon: "error",
                        title: "Registration Failed",
                        text: "<?php echo $error; ?>",
                        confirmButtonColor: "#4361ee"
                    });
                <?php endif; ?>
            <?php endif; ?>

            <?php if (isset($adminError) && !empty($adminError) && isset($_POST['adminLogin'])): ?>
                Swal.fire({
                    position: "center",
                    icon: "error",
                    title: "Admin Login Failed",
                    text: "<?php echo $adminError; ?>",
                    confirmButtonColor: "#4361ee"
                });
            <?php endif; ?>

            // Handle borrow button interactions
            document.querySelectorAll('.borrow-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const bookTitle = this.getAttribute('data-title');
                    const borrowUrl = this.getAttribute('href');

                    Swal.fire({
                        title: 'Borrow Item',
                        text: `Do you want to borrow this item?`,
                        imageUrl: 'image/icons/borrow.png',
                        imageWidth: 100,
                        imageHeight: 100,
                        showCancelButton: true,
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#4361ee',
                        cancelButtonColor: '#6c757d',
                        customClass: {
                            title: 'swal-title-custom',
                            image: 'swal-image-custom',
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = borrowUrl;
                        }
                    });
                });
            });

            // Handle reserve button interactions
            document.querySelectorAll('.reserve-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const bookTitle = this.getAttribute('data-title');
                    const reserveUrl = this.getAttribute('href');

                    Swal.fire({
                        title: 'Reserve Item',
                        text: `Do you want to reserve this item?`,
                        imageUrl: 'image/icons/reserve.png',
                        imageWidth: 100,
                        imageHeight: 100,
                        showCancelButton: true,
                        confirmButtonText: 'Yes',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#4361ee',
                        cancelButtonColor: '#6c757d',
                        customClass: {
                            title: 'swal-title-custom',
                            image: 'swal-image-custom',
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = reserveUrl;
                        }
                    });
                });
            });
        });
    </script>
</body>

</html>