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

// Get search term and category filter
$searchTerm = isset($_GET['search']) ? $_GET['search'] : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';

// Prepare the book query based on filters
$booksQuery = "SELECT * FROM library_items WHERE status = 'available'";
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

// Bind parameters if any
if (!empty($queryParams)) {
    $types = str_repeat('s', count($queryParams));
    $stmt->bind_param($types, ...$queryParams);
}

$stmt->execute();
$booksResult = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Items</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<style>
    .empty-state p {
        padding: 10px;
        display: flex;
        justify-content: center;
        text-align: center;
    }

    .table-cover-image {
        max-width: 60px;
        max-height: 80px;
        object-fit: contain;
    }

    .action-btn {
        white-space: nowrap;
    }

    /* Sortable table headers */
    .items-table th {
        text-align: center;
        cursor: pointer;
        position: relative;
        user-select: none;
        background-color: #4361ee;
        color: #fff;
    }

    .items-table th:hover {
        background-color: #3f37c9;
    }

    .items-table th.sorted-asc::after {
        content: "▲";
        display: inline-block;
        margin-left: 5px;
        font-size: 12px;
    }

    .items-table th.sorted-desc::after {
        content: "▼";
        display: inline-block;
        margin-left: 5px;
        font-size: 12px;
    }
</style>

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
                <div class="sidebar-footer">
                    <div class="user-welcome">
                        <span id="userNameMobile"><?php echo htmlspecialchars($currentUser['firstName']); ?>
                            <?php echo htmlspecialchars($currentUser['lastName']); ?></span>
                        <a href="logout.php" class="btn btn-primary" id="logoutBtnMobile">Logout</a>
                    </div>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <div class="available-items-page" id="availableItemsPage">
                    <div class="section-header">
                        <h2>Available Items</h2>
                    </div>

                    <div class="search-container">
                        <form action="available_items.php" method="GET">
                            <input type="text" id="availableSearchInput" name="search" placeholder="Type to search"
                                value="<?php echo htmlspecialchars($searchTerm); ?>">
                            <button type="submit" class="btn btn-primary" id="availableSearchBtn">Search</button>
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

                    <style>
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
                            color:
                                <?php echo $hasReachedBorrowLimit ? '#c62828' : '#2e7d32'; ?>;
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
                    </style>

                    <div class="borrow-status">
                        <p>
                            You currently have <span class="status-count"><?php echo $borrowedCount; ?> of 2</span>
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


                    <div class="category-filter">
                        <div class="filter-title">Filter by Category</div>
                        <div class="filter-options" id="availableFilterOptions">
                            <a href="available_items.php<?php echo !empty($searchTerm) ? '?search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'all' ? 'active' : ''; ?>"
                                data-category="all">All</a>
                            <a href="available_items.php?category=science<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'science' ? 'active' : ''; ?>"
                                data-category="science">Science</a>
                            <a href="available_items.php?category=math<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'math' ? 'active' : ''; ?>"
                                data-category="math">Mathematics</a>
                            <a href="available_items.php?category=history<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'history' ? 'active' : ''; ?>"
                                data-category="history">History</a>
                            <a href="available_items.php?category=literature<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'literature' ? 'active' : ''; ?>"
                                data-category="literature">Literature</a>
                            <a href="available_items.php?category=technology<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'technology' ? 'active' : ''; ?>"
                                data-category="technology">Technology</a>
                            <a href="available_items.php?category=arts<?php echo !empty($searchTerm) ? '&search=' . urlencode($searchTerm) : ''; ?>"
                                class="filter-chip <?php echo $categoryFilter == 'arts' ? 'active' : ''; ?>"
                                data-category="arts">Arts</a>
                        </div>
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

                    <div class="table-container">
                        <table class="items-table" id="booksTable">
                            <thead>
                                <tr>
                                    <th>Cover</th>
                                    <th data-sort="title">Title</th>
                                    <th data-sort="author">Author</th>
                                    <th data-sort="category">Category</th>
                                    <th data-sort="year">Year</th>
                                    <th data-sort="status">Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="availableItemsTable">
                                <?php
                                if ($booksResult->num_rows > 0) {
                                    while ($book = $booksResult->fetch_assoc()) {
                                        echo '<tr>';
                                        echo '<td>';
                                        if (strpos($book['cover'], 'data:image/svg') !== false) {
                                            // It's an SVG, display directly
                                            echo '<img src="' . $book['cover'] . '" alt="Book Cover" class="table-cover-image">';
                                        } else {
                                            // It's a file path
                                            echo '<img src="' . htmlspecialchars($book['cover']) . '" alt="Book Cover" class="table-cover-image">';
                                        }
                                        echo '</td>';
                                        echo '<td>' . htmlspecialchars($book['title']) . '</td>';
                                        echo '<td>' . htmlspecialchars($book['author']) . '</td>';
                                        echo '<td>' . ucfirst(htmlspecialchars($book['category'])) . '</td>';
                                        echo '<td>' . htmlspecialchars($book['year']) . '</td>';
                                        echo '<td><span class="status-badge status-available">Available</span></td>';
                                        echo '<td class="table-actions">';

                                        if ($hasReachedBorrowLimit) {
                                            echo '<button class="btn btn-secondary action-btn" disabled title="You have reached your borrowing limit of 2 books">Limit Reached</button>';
                                        } else {
                                            echo '<a href="borrow.php?id=' . $book['id'] . '" class="btn btn-primary action-btn borrow-btn" data-title="' . htmlspecialchars($book['title']) . '">Borrow</a>';
                                            echo '<a href="reserve.php?id=' . $book['id'] . '" class="btn btn-primary action-btn reserve-btn" data-title="' . htmlspecialchars($book['title']) . '">Reserve</a>';
                                        }

                                        echo '</td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="6" class="empty-state"><p>No available items found matching your criteria.</p></td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/scripts.js"></script>
    <script>
        // Check for URL parameters that might indicate messages
        document.addEventListener('DOMContentLoaded', function() {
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

            // Handle borrow button clicks with SweetAlert2
            const borrowBtns = document.querySelectorAll('.borrow-btn');
            borrowBtns.forEach(btn => {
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
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = borrowUrl;
                        }
                    });
                });
            });

            // Handle reserve button clicks with SweetAlert2
            const reserveBtns = document.querySelectorAll('.reserve-btn');
            reserveBtns.forEach(btn => {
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
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = reserveUrl;
                        }
                    });
                });
            });
        });

        // Function to transform table to card layout on mobile
        function makeTableCards() {
            const table = document.getElementById('booksTable');
            if (!table) return;

            const headerCells = table.querySelectorAll('thead th');
            const headerLabels = Array.from(headerCells).map(cell => cell.textContent.trim());

            const bodyRows = table.querySelectorAll('tbody tr');

            bodyRows.forEach(row => {
                const cells = row.querySelectorAll('td');
                cells.forEach((cell, index) => {
                    if (index < headerLabels.length) {
                        cell.setAttribute('data-label', headerLabels[index]);

                        // Add the table-actions class to the actions cell
                        if (headerLabels[index] === 'Actions') {
                            cell.classList.add('table-actions');
                        }
                    }
                });
            });
        }

        // Call this function when the DOM is loaded
        document.addEventListener('DOMContentLoaded', function() {
            makeTableCards();

            // Re-apply if DOM changes (for dynamically loaded content)
            const observer = new MutationObserver(mutations => {
                mutations.forEach(mutation => {
                    if (mutation.type === 'childList' && mutation.target.id === 'availableItemsTable') {
                        makeTableCards();
                    }
                });
            });

            const targetNode = document.getElementById('availableItemsTable');
            if (targetNode) {
                observer.observe(targetNode, {
                    childList: true
                });
            }
        });

        // Initialize table sorting
        initTableSorting();

        // Table sorting functionality
        function initTableSorting() {
            const table = document.getElementById('booksTable');
            const headers = table.querySelectorAll('th[data-sort]');

            headers.forEach(header => {
                header.addEventListener('click', () => {
                    const column = header.dataset.sort;
                    const isAscending = !header.classList.contains('sorted-asc');

                    // Remove sorting classes from all headers
                    headers.forEach(h => {
                        h.classList.remove('sorted-asc', 'sorted-desc');
                    });

                    // Add sorting class to the clicked header
                    header.classList.add(isAscending ? 'sorted-asc' : 'sorted-desc');

                    // Sort the table
                    sortTable(table, column, isAscending);
                });
            });
        }

        function sortTable(table, column, isAscending) {
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));

            // Define column index based on the column name
            // The indices match the actual position of columns in the table
            const columnMap = {
                'title': 1, // Changed from 2 to 1
                'author': 2, // Changed from 3 to 2
                'category': 3, // Changed from 4 to 3
                'year': 4, // Changed from 5 to 4
                'status': 5 // Changed from 6 to 5
            };

            const columnIndex = columnMap[column];

            // Sort rows
            rows.sort((a, b) => {
                let aValue = a.cells[columnIndex].textContent.trim();
                let bValue = b.cells[columnIndex].textContent.trim();

                // Handle numeric columns
                if (column === 'year') {
                    return isAscending ?
                        parseInt(aValue) - parseInt(bValue) :
                        parseInt(bValue) - parseInt(aValue);
                }

                // Handle text columns
                return isAscending ?
                    aValue.localeCompare(bValue) :
                    bValue.localeCompare(aValue);
            });

            // Remove existing rows
            while (tbody.firstChild) {
                tbody.removeChild(tbody.firstChild);
            }

            // Add sorted rows
            rows.forEach(row => {
                tbody.appendChild(row);
            });
        }
    </script>

</body>

</html>