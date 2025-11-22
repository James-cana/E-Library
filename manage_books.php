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

// Check if user is admin
if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']) {
    header("Location: index.php");
    exit();
}

// Check for error or success messages in URL parameters
$error = isset($_GET['error']) ? $_GET['error'] : '';
$success = isset($_GET['success']) ? $_GET['success'] : '';

// Create upload directory if it doesn't exist
$uploadDir = 'uploads/covers/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Handle Add Item form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $category = $_POST['category'];
    $year = $_POST['year'];
    $status = 'available';

    // Default cover (SVG generation as before)
    $colors = [
        'science' => '#4895ef',
        'math' => '#4361ee',
        'history' => '#4895ef',
        'literature' => '#3f37c9',
        'technology' => '#4361ee',
        'arts' => '#3f37c9',
        'journals' => '#4361ee'
    ];

    $color = isset($colors[$category]) ? $colors[$category] : '#4361ee';
    $encodedTitle = urlencode($title);
    $cover = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='280' viewBox='0 0 200 280'%3E%3Crect width='200' height='280' fill='" . $color . "'/%3E%3Ctext x='100' y='140' font-family='Arial' font-size='14' fill='white' text-anchor='middle'%3E" . $encodedTitle . "%3C/text%3E%3C/svg%3E";

    // Check if image was uploaded
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
        $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
        $filename = $_FILES['cover_image']['name'];
        $filetype = $_FILES['cover_image']['type'];
        $filesize = $_FILES['cover_image']['size'];

        // Verify file extension
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if (!array_key_exists($ext, $allowed)) {
            $error = "Error: Please select a valid file format (JPG, PNG, GIF).";
        }

        // Verify file size - 5MB maximum
        $maxsize = 5 * 1024 * 1024;
        if ($filesize > $maxsize) {
            $error = "Error: File size is larger than allowed limit (5MB).";
        }

        // Verify MIME type of the file
        if (in_array($filetype, $allowed)) {
            // Generate unique filename
            $new_filename = uniqid() . '.' . $ext;
            $uploadPath = $uploadDir . $new_filename;

            // Check if upload was successful
            if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadPath)) {
                // Use path to the uploaded file
                $cover = $uploadPath;
            } else {
                $error = "Error: There was a problem uploading your file. Please try again.";
            }
        } else {
            $error = "Error: File type not allowed. Please use JPG, PNG or GIF.";
        }
    }

    // Only proceed if there are no errors
    if (empty($error)) {
        // Insert new item
        $insertQuery = "INSERT INTO library_items (title, author, category, year, status, cover) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $stmt->bind_param("sssiss", $title, $author, $category, $year, $status, $cover);

        if ($stmt->execute()) {
            $success = "Book added successfully!";
        } else {
            $error = "Error adding book: " . $conn->error;
        }
    }
}

// Handle Edit Item form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_item'])) {
    $bookId = $_POST['book_id'];
    $title = $_POST['title'];
    $author = $_POST['author'];
    $category = $_POST['category'];
    $year = $_POST['year'];
    $status = $_POST['status'];

    // Get current book info for the cover
    $bookQuery = "SELECT * FROM library_items WHERE id = ?";
    $stmt = $conn->prepare($bookQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $error = "Book not found.";
    } else {
        $book = $result->fetch_assoc();
        $cover = $book['cover']; // Default to current cover

        // Check if image was uploaded
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] == 0) {
            $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif'];
            $filename = $_FILES['cover_image']['name'];
            $filetype = $_FILES['cover_image']['type'];
            $filesize = $_FILES['cover_image']['size'];

            // Verify file extension
            $ext = pathinfo($filename, PATHINFO_EXTENSION);
            if (!array_key_exists($ext, $allowed)) {
                $error = "Error: Please select a valid file format (JPG, PNG, GIF).";
            }

            // Verify file size - 5MB maximum
            $maxsize = 5 * 1024 * 1024;
            if ($filesize > $maxsize) {
                $error = "Error: File size is larger than allowed limit (5MB).";
            }

            // Verify MIME type of the file
            if (in_array($filetype, $allowed)) {
                // Generate unique filename
                $new_filename = uniqid() . '.' . $ext;
                $uploadPath = $uploadDir . $new_filename;

                // Check if upload was successful
                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $uploadPath)) {
                    // If there's an old cover that's not an SVG and it's a file, delete it
                    if (strpos($book['cover'], 'data:image/svg') === false && file_exists($book['cover'])) {
                        unlink($book['cover']);
                    }

                    // Use path to the uploaded file
                    $cover = $uploadPath;
                } else {
                    $error = "Error: There was a problem uploading your file. Please try again.";
                }
            } else {
                $error = "Error: File type not allowed. Please use JPG, PNG or GIF.";
            }
        } else if (isset($_POST['use_default_cover']) && $_POST['use_default_cover'] == '1') {
            // Generate default SVG cover
            $colors = [
                'science' => '#4895ef',
                'math' => '#4361ee',
                'history' => '#4895ef',
                'literature' => '#3f37c9',
                'technology' => '#4361ee',
                'arts' => '#3f37c9',
                'journals' => '#4361ee'
            ];

            $color = isset($colors[$category]) ? $colors[$category] : '#4361ee';
            $encodedTitle = urlencode($title);
            $cover = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='200' height='280' viewBox='0 0 200 280'%3E%3Crect width='200' height='280' fill='" . $color . "'/%3E%3Ctext x='100' y='140' font-family='Arial' font-size='14' fill='white' text-anchor='middle'%3E" . $encodedTitle . "%3C/text%3E%3C/svg%3E";

            // If there's an old cover that's not an SVG and it's a file, delete it
            if (strpos($book['cover'], 'data:image/svg') === false && file_exists($book['cover'])) {
                unlink($book['cover']);
            }
        }

        // Only proceed if there are no errors
        if (empty($error)) {
            // Update book information
            $updateQuery = "UPDATE library_items SET title = ?, author = ?, category = ?, year = ?, status = ?, cover = ? WHERE id = ?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param("sssissi", $title, $author, $category, $year, $status, $cover, $bookId);

            if ($stmt->execute()) {
                $success = "Book updated successfully!";
            } else {
                $error = "Error updating book: " . $conn->error;
            }
        }
    }
}

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $bookId = $_GET['delete'];

    // Get book info first to handle cover file
    $bookQuery = "SELECT * FROM library_items WHERE id = ?";
    $stmt = $conn->prepare($bookQuery);
    $stmt->bind_param("i", $bookId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $book = $result->fetch_assoc();

        // Delete the book
        $deleteQuery = "DELETE FROM library_items WHERE id = ?";
        $stmt = $conn->prepare($deleteQuery);
        $stmt->bind_param("i", $bookId);

        if ($stmt->execute()) {
            // If cover is not an SVG and exists as a file, delete it
            if (strpos($book['cover'], 'data:image/svg') === false && file_exists($book['cover'])) {
                unlink($book['cover']);
            }
            $success = "Book deleted successfully!";
        } else {
            $error = "Error deleting book: " . $conn->error;
        }
    } else {
        $error = "Book not found.";
    }
}

// Get books for management table
$booksQuery = "SELECT * FROM library_items ORDER BY id DESC";
$booksResult = $conn->query($booksQuery);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Books</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" type="text/css" href="css/manage.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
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
                <div class="manage-books-page" id="manageBooksPage">
                    <div class="section-header">
                        <h2>Books Management</h2>
                    </div>

                    <div class="action-bar">
                        <button id="addNewItemBtn" class="btn btn-primary">Add New Book</button>
                    </div>

                    <h3>List of books</h3>
                    <div class="table-container">
                        <table class="items-table" id="booksTable">
                            <thead>
                                <tr>
                                    <th data-sort="id">ID</th>
                                    <th>Cover</th>
                                    <th data-sort="title">Title</th>
                                    <th data-sort="author">Author</th>
                                    <th data-sort="category">Category</th>
                                    <th data-sort="year">Year</th>
                                    <th data-sort="status">Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($booksResult->num_rows > 0) {
                                    while ($book = $booksResult->fetch_assoc()) {
                                        echo '<tr data-id="' . $book['id'] . '">';
                                        echo '<td data-label="ID">' . $book['id'] . '</td>';

                                        // Display cover image
                                        echo '<td data-label="Cover" class="cover-cell">';
                                        if (strpos($book['cover'], 'data:image/svg') !== false) {
                                            // It's an SVG, display directly
                                            echo '<img src="' . $book['cover'] . '" alt="Book Cover" class="table-cover-image">';
                                        } else {
                                            // It's a file path
                                            echo '<img src="' . htmlspecialchars($book['cover']) . '" alt="Book Cover" class="table-cover-image">';
                                        }
                                        echo '</td>';

                                        echo '<td data-label="Title"><span>' . htmlspecialchars($book['title']) . '</span></td>';
                                        echo '<td data-label="Author"><span>' . htmlspecialchars($book['author']) . '</span></td>';
                                        echo '<td data-label="Category">' . ucfirst(htmlspecialchars($book['category'])) . '</td>';
                                        echo '<td data-label="Year">' . htmlspecialchars($book['year']) . '</td>';

                                        $statusClass = '';
                                        if ($book['status'] === 'available')
                                            $statusClass = 'status-available';
                                        else if ($book['status'] === 'borrowed')
                                            $statusClass = 'status-borrowed';
                                        else if ($book['status'] === 'reserved')
                                            $statusClass = 'status-reserved';

                                        echo '<td data-label="Status"><span class="status-badge ' . $statusClass . '">' . ucfirst($book['status']) . '</span></td>';
                                        echo '<td data-label="" class="table-actions">';
                                        echo '<button class="btn btn-primary action-btn edit-book-btn" data-id="' . $book['id'] . '">Edit</button>';
                                        echo '<button class="btn btn-primary-delete action-btn delete-book-btn" data-id="' . $book['id'] . '">Delete</button>';
                                        echo '</td>';
                                        echo '</tr>';

                                        // Store book data for JS
                                        echo '<script>
                                            if (typeof window.bookData === "undefined") window.bookData = {};
                                            window.bookData[' . $book['id'] . '] = {
                                                id: ' . $book['id'] . ',
                                                title: "' . addslashes($book['title']) . '",
                                                author: "' . addslashes($book['author']) . '",
                                                category: "' . addslashes($book['category']) . '",
                                                year: ' . $book['year'] . ',
                                                status: "' . addslashes($book['status']) . '",
                                                cover: "' . addslashes($book['cover']) . '"
                                            };
                                        </script>';
                                    }
                                } else {
                                    echo '<tr><td colspan="8" class="empty-state"><p>No items found in the library.</p></td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Error Modal -->
    <div id="errorModal" class="modal modal-error">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Error</h3>
                <span class="close-modal">&times;</span>
            </div>
            <div class="modal-body">
                <p id="errorModalMessage"></p>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="closeModal('errorModal')">OK</button>
            </div>
        </div>
    </div>

    <script src="javascript/scripts.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        // Function to preview uploaded image
        function previewImage(input, previewId) {
            var preview = document.getElementById(previewId);
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';

                    // If in edit form, uncheck the default cover checkbox
                    if (document.getElementById('use_default_cover')) {
                        document.getElementById('use_default_cover').checked = false;
                    }
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                preview.style.display = 'none';
            }
        }

        // Modal functions
        function openModal(modalId, message) {
            if (message && document.getElementById(modalId + 'Message')) {
                document.getElementById(modalId + 'Message').textContent = message;
            }
            document.getElementById(modalId).style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            // Clear URL parameters if they exist
            if (window.location.search) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        }

        // Open Add Item modal with SweetAlert2
        document.getElementById('addNewItemBtn').addEventListener('click', function () {
            Swal.fire({
                title: 'Add New Book',
                html: `
                    <form id="addItemFormSwal" class="swal-form" enctype="multipart/form-data">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="swal_title" class="swal2-label required">Title</label>
                                <input type="text" class="swal2-input" id="swal_title" name="title" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="swal_author" class="swal2-label required">Author</label>
                                <input type="text" class="swal2-input" id="swal_author" name="author" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="swal_category" class="swal2-label required">Category</label>
                                <select class="swal2-select" id="swal_category" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="science">Science</option>
                                    <option value="math">Mathematics</option>
                                    <option value="history">History</option>
                                    <option value="literature">Literature</option>
                                    <option value="technology">Technology</option>
                                    <option value="arts">Arts</option>
                                    <option value="journals">Journals</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="swal_year" class="swal2-label required">Publication Year</label>
                                <input type="number" class="swal2-input" id="swal_year" name="year" min="1800" max="${new Date().getFullYear()}" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="swal_cover_image" class="swal2-label">Cover Image (Optional)</label>
                                <input type="file" class="swal2-file" id="swal_cover_image" name="cover_image" accept="image/*" onchange="previewImage(this, 'swal-cover-preview')">
                                <div class="cover-preview-container">
                                    <img id="swal-cover-preview" class="book-cover-preview" style="display: none;">
                                    <small class="text-muted">Preview will appear here</small>
                                </div>
                            </div>
                        </div>
                        <input type="hidden" name="add_item" value="1">
                    </form>
                `,
                customClass: {
                    container: 'swal-add-book-form',
                    popup: 'swal-wide'
                },
                showCancelButton: true,
                confirmButtonText: 'Add Book',
                confirmButtonColor: '#4895ef',
                cancelButtonText: 'Cancel',
                focusConfirm: false,
                preConfirm: () => {
                    // Validate the form
                    const title = document.getElementById('swal_title').value;
                    const author = document.getElementById('swal_author').value;
                    const category = document.getElementById('swal_category').value;
                    const year = document.getElementById('swal_year').value;
                    
                    if (!title || !author || !category || !year) {
                        Swal.showValidationMessage('Please fill all required fields');
                        return false;
                    }
                    
                    return true;
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Create a form to submit
                    const formData = new FormData();
                    formData.append('title', document.getElementById('swal_title').value);
                    formData.append('author', document.getElementById('swal_author').value);
                    formData.append('category', document.getElementById('swal_category').value);
                    formData.append('year', document.getElementById('swal_year').value);
                    formData.append('add_item', '1');
                    
                    // Append file if selected
                    const fileInput = document.getElementById('swal_cover_image');
                    if (fileInput.files.length > 0) {
                        formData.append('cover_image', fileInput.files[0]);
                    }
                    
                    // Submit the form data using fetch API
                    fetch('manage_books.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.text())
                    .then(html => {
                        // Show success message and reload page
                        Swal.fire({
                            icon: 'success',
                            title: 'Success!',
                            text: 'Book added successfully!',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            location.reload();
                        });
                    })
                    .catch(error => {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error!',
                            text: 'There was a problem adding the book. Please try again.'
                        });
                    });
                }
            });
        });

        // Handle edit buttons with SweetAlert2
        document.querySelectorAll('.edit-book-btn').forEach(function (button) {
            button.addEventListener('click', function () {
                const bookId = this.getAttribute('data-id');
                const book = window.bookData[bookId];
                
                // Determine if cover is default SVG or uploaded image
                const isSvgCover = book.cover.includes('data:image/svg');
                const coverTypeText = isSvgCover ? 'Using default generated cover' : 'Using custom uploaded cover';
                
                Swal.fire({
                    title: 'Edit Book',
                    html: `
                        <form id="editItemFormSwal" class="swal-form" enctype="multipart/form-data">
                            <input type="hidden" id="edit_book_id" name="book_id" value="${book.id}">
                            
                            <div class="current-cover-container">
                                <label>Current Cover Image</label>
                                <img id="current-cover-image" src="${book.cover}" alt="Book Cover" class="current-cover-image">
                                <small class="text-muted">${coverTypeText}</small>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_title" class="swal2-label required">Title</label>
                                    <input type="text" class="swal2-input" id="edit_title" name="title" value="${book.title}" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_author" class="swal2-label required">Author</label>
                                    <input type="text" class="swal2-input" id="edit_author" name="author" value="${book.author}" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_category" class="swal2-label required">Category</label>
                                    <select class="swal2-select" id="edit_category" name="category" required>
                                        <option value="science" ${book.category === 'science' ? 'selected' : ''}>Science</option>
                                        <option value="math" ${book.category === 'math' ? 'selected' : ''}>Mathematics</option>
                                        <option value="history" ${book.category === 'history' ? 'selected' : ''}>History</option>
                                        <option value="literature" ${book.category === 'literature' ? 'selected' : ''}>Literature</option>
                                        <option value="technology" ${book.category === 'technology' ? 'selected' : ''}>Technology</option>
                                        <option value="arts" ${book.category === 'arts' ? 'selected' : ''}>Arts</option>
                                        <option value="journals" ${book.category === 'journals' ? 'selected' : ''}>Journals</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_year" class="swal2-label required">Publication Year</label>
                                    <input type="number" class="swal2-input" id="edit_year" name="year" value="${book.year}" min="1800" max="${new Date().getFullYear()}" required>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_status" class="swal2-label required">Status</label>
                                    <select class="swal2-select" id="edit_status" name="status" required>
                                        <option value="available" ${book.status === 'available' ? 'selected' : ''}>Available</option>
                                        <option value="borrowed" ${book.status === 'borrowed' ? 'selected' : ''}>Borrowed</option>
                                        <option value="reserved" ${book.status === 'reserved' ? 'selected' : ''}>Reserved</option>
                                        <option value="maintenance" ${book.status === 'maintenance' ? 'selected' : ''}>Under Maintenance</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="edit_cover_image" class="swal2-label">Upload New Cover Image (Optional)</label>
                                    <input type="file" class="swal2-file" id="edit_cover_image" name="cover_image" accept="image/*" onchange="previewImage(this, 'edit-cover-preview')">
                                    <div class="cover-preview-container">
                                        <img id="edit-cover-preview" class="book-cover-preview" style="display: none;">
                                        <small class="text-muted">Preview will appear here</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <input type="checkbox" id="use_default_cover" name="use_default_cover" value="1">
                                    <label for="use_default_cover">Use default generated cover instead</label>
                                </div>
                            </div>
                            
                            <input type="hidden" name="edit_item" value="1">
                        </form>
                    `,
                    customClass: {
                        container: 'swal-add-book-form',
                        popup: 'swal-wide'
                    },
                    showCancelButton: true,
                    confirmButtonText: 'Update Book',
                    confirmButtonColor: '#4895ef',
                    cancelButtonText: 'Cancel',
                    focusConfirm: false,
                    preConfirm: () => {
                        // Validate the form
                        const title = document.getElementById('edit_title').value;
                        const author = document.getElementById('edit_author').value;
                        const category = document.getElementById('edit_category').value;
                        const year = document.getElementById('edit_year').value;
                        const status = document.getElementById('edit_status').value;
                        
                        if (!title || !author || !category || !year || !status) {
                            Swal.showValidationMessage('Please fill all required fields');
                            return false;
                        }
                        
                        return true;
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        // Create a form to submit
                        const formData = new FormData();
                        formData.append('book_id', book.id);
                        formData.append('title', document.getElementById('edit_title').value);
                        formData.append('author', document.getElementById('edit_author').value);
                        formData.append('category', document.getElementById('edit_category').value);
                        formData.append('year', document.getElementById('edit_year').value);
                        formData.append('status', document.getElementById('edit_status').value);
                        formData.append('edit_item', '1');
                        
                        // Check if default cover checkbox is checked
                        if (document.getElementById('use_default_cover').checked) {
                            formData.append('use_default_cover', '1');
                        }
                        
                        // Append file if selected
                        const fileInput = document.getElementById('edit_cover_image');
                        if (fileInput.files.length > 0) {
                            formData.append('cover_image', fileInput.files[0]);
                        }
                        
                        // Submit the form data using fetch API
                        fetch('manage_books.php', {
                            method: 'POST',
                            body: formData
                        })
                        .then(response => response.text())
                        .then(html => {
                            // Show success message and reload page
                            Swal.fire({
                                icon: 'success',
                                title: 'Success!',
                                text: 'Book updated successfully!',
                                showConfirmButton: false,
                                timer: 1500
                            }).then(() => {
                                location.reload();
                            });
                        })
                        .catch(error => {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error!',
                                text: 'There was a problem updating the book. Please try again.'
                            });
                        });
                    }
                });
                
                // Add event listener for default cover checkbox in the SweetAlert modal
                setTimeout(() => {
                    const defaultCoverCheckbox = document.getElementById('use_default_cover');
                    const coverImageInput = document.getElementById('edit_cover_image');
                    
                    if (defaultCoverCheckbox && coverImageInput) {
                        defaultCoverCheckbox.addEventListener('change', function() {
                            if (this.checked) {
                                // Clear file input and preview if user selects default cover
                                coverImageInput.value = '';
                                document.getElementById('edit-cover-preview').style.display = 'none';
                            }
                        });
                    }
                    
                    if (coverImageInput) {
                        coverImageInput.addEventListener('change', function() {
                            if (this.files.length > 0 && defaultCoverCheckbox) {
                                defaultCoverCheckbox.checked = false;
                            }
                        });
                    }
                }, 500);
            });
        });

        // Handle delete buttons using SweetAlert2
        document.querySelectorAll('.delete-book-btn').forEach(function(button) {
            button.addEventListener('click', function() {
                const bookId = this.getAttribute('data-id');
                const book = window.bookData[bookId];
                
                Swal.fire({
                    title: 'Delete Book',
                    text: `Are you sure you want to delete "${book.title}"?`,
                    imageUrl: 'image/icons/delete.png',
                    imageWidth: 100,
                    imageHeight: 100,
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Yes',
                    cancelButtonText: 'Cancel'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = `?delete=${bookId}`;
                    }
                });
            });
        });

        // Close modal when clicking on X
        document.querySelectorAll('.close-modal').forEach(function (element) {
            element.addEventListener('click', function () {
                this.closest('.modal').style.display = 'none';
                // Clear URL parameters if they exist
                if (window.location.search) {
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            });
        });

        // Close modal when clicking outside of it
        window.onclick = function (event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
                // Clear URL parameters if they exist
                if (window.location.search) {
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            }
        }

        // Display error or success message in modal if present
        document.addEventListener('DOMContentLoaded', function () {
            <?php if (!empty($error)): ?>
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '<?php echo addslashes($error); ?>',
                });
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: '<?php echo addslashes($success); ?>',
                    showConfirmButton: false,
                    timer: 2000
                });


            <?php endif; ?>
            
            // Initialize table sorting
            initTableSorting();
        });

        
        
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
            const columnMap = {
                'id': 0,
                'title': 2,
                'author': 3,
                'category': 4,
                'year': 5,
                'status': 6
            };
            
            const columnIndex = columnMap[column];
            
            // Sort rows
            rows.sort((a, b) => {
                let aValue = a.cells[columnIndex].textContent.trim();
                let bValue = b.cells[columnIndex].textContent.trim();
                
                // Handle numeric columns
                if (column === 'id' || column === 'year') {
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