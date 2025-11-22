<?php
session_start();
require_once 'database.php';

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

// Check if book ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_books.php");
    exit();
}

$bookId = $_GET['id'];
$error = '';
$success = '';

// Create upload directory if it doesn't exist
$uploadDir = 'uploads/covers/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Get book information
$bookQuery = "SELECT * FROM library_items WHERE id = ?";
$stmt = $conn->prepare($bookQuery);
$stmt->bind_param("i", $bookId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: manage_books.php");
    exit();
}

$book = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_book'])) {
    $title = $_POST['title'];
    $author = $_POST['author'];
    $category = $_POST['category'];
    $year = $_POST['year'];
    $status = $_POST['status'];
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

    // Validate input
    if (empty($title) || empty($author) || empty($category) || empty($year)) {
        $error = "All fields are required";
    } else if (empty($error)) { // Only proceed if there are no errors
        // Update book information
        $updateQuery = "UPDATE library_items SET title = ?, author = ?, category = ?, year = ?, status = ?, cover = ? WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("sssissi", $title, $author, $category, $year, $status, $cover, $bookId);

        if ($stmt->execute()) {
            $success = "Book updated successfully";

            // Refresh book data
            $stmt = $conn->prepare($bookQuery);
            $stmt->bind_param("i", $bookId);
            $stmt->execute();
            $result = $stmt->get_result();
            $book = $result->fetch_assoc();
        } else {
            $error = "Error updating book: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Book</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <style>
        .book-cover-container {
            margin-bottom: 20px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }
        .current-cover-image {
            max-width: 150px;
            max-height: 210px;
            object-fit: contain;
            margin: 10px 0;
            border: 1px solid #ddd;
        }
        .cover-preview {
            max-width: 150px;
            max-height: 210px;
            object-fit: contain;
            margin-top: 10px;
            display: none;
            border: 1px solid #ddd;
        }
        .cover-options {
            margin-top: 10px;
        }
        .cover-checkbox-container {
            margin-top: 10px;
        }
    </style>
</head>

<body class="<?php echo (isset($currentUser['isAdmin']) && $currentUser['isAdmin']) ? 'admin-user' : 'student-user'; ?>">
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="index.php" style="text-decoration: none; color: inherit;">
                    <div class="logo" style="cursor: pointer;">
                        <img src="cmulogo.png" alt="CMU Logo" width="30" height="30">
                        <span>CMU Library</span>
                    </div>
                </a>
                <button class="mobile-toggle">☰</button>
                <div class="nav-links">
                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <a href="books.php" class="nav-books">Home</a>
                    <?php endif; ?>
                    <a href="about_us.php" class="nav-books">About Us</a>
                </div>
                <div class="user-auth">
                    <div class="user-welcome">
                        Welcome, <span id="userName"><?php echo htmlspecialchars($currentUser['firstName']); ?></span>!
                        <span class="admin-badge">(Admin)</span>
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
                                <span>📋</span> Available Items
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="borrowed_items.php" id="borrowedItemsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'borrowed_items.php') !== false ? 'class="active"' : ''; ?>>
                            <span>🛒</span> Borrowed Items
                        </a>
                    </li>

                    <?php if (!isset($currentUser['isAdmin']) || !$currentUser['isAdmin']): ?>
                        <li>
                            <a href="reservations.php" id="reservationsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'reservations.php') !== false ? 'class="active"' : ''; ?>>
                                <span>🕒</span> Reservations
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php if (isset($currentUser['isAdmin']) && $currentUser['isAdmin']): ?>
                        <li>
                            <a href="approve_reservations.php" id="approveReservationsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'approve_reservations.php') !== false ? 'class="active"' : ''; ?>>
                                <span>✓</span> Approve Reservations
                            </a>
                        </li>
                    <?php endif; ?>

                    <li>
                        <a href="account_settings.php" id="accountSettingsLink" <?php echo strpos($_SERVER['PHP_SELF'], 'account_settings.php') !== false ? 'class="active"' : ''; ?>>
                            <span>⚙️</span> Account Settings
                        </a>
                    </li>

                    <?php if (isset($currentUser['isAdmin']) && $currentUser['isAdmin']): ?>
                        <li>
                            <a href="manage_books.php" id="manageBooksLink" <?php echo strpos($_SERVER['PHP_SELF'], 'manage_books.php') !== false ? 'class="active"' : ''; ?>>
                                <span>📚</span> Manage Books
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Content Area -->
            <div class="content-area">
                <div class="edit-book-page">
                    <div class="section-header">
                        <h2>Edit Book</h2>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="error-message"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <?php if (!empty($success)): ?>
                        <div class="success-message"><?php echo $success; ?></div>
                    <?php endif; ?>

                    <form method="post" action="" enctype="multipart/form-data">
                        <div class="book-cover-container">
                            <label>Current Cover Image</label>
                            <?php if (strpos($book['cover'], 'data:image/svg') !== false): ?>
                                <img src="<?php echo $book['cover']; ?>" alt="Book Cover" class="current-cover-image">
                                <small class="text-muted">Using default generated cover</small>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars($book['cover']); ?>" alt="Book Cover" class="current-cover-image">
                                <small class="text-muted">Using custom uploaded cover</small>
                            <?php endif; ?>
                            
                            <div class="cover-options">
                                <label for="cover_image">Upload New Cover Image (Optional)</label>
                                <input type="file" id="cover_image" name="cover_image" accept="image/*" onchange="previewCover(this)">
                                <img id="cover-preview" class="cover-preview" alt="Cover Preview">
                            </div>
                            
                            <div class="cover-checkbox-container">
                                <input type="checkbox" id="use_default_cover" name="use_default_cover" value="1">
                                <label for="use_default_cover">Use default generated cover instead</label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" id="title" name="title" class="form-control"
                                value="<?php echo htmlspecialchars($book['title']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="author">Author</label>
                            <input type="text" id="author" name="author" class="form-control"
                                value="<?php echo htmlspecialchars($book['author']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="science" <?php echo ($book['category'] == 'science') ? 'selected' : ''; ?>>
                                    Science</option>
                                <option value="math" <?php echo ($book['category'] == 'math') ? 'selected' : ''; ?>>
                                    Mathematics</option>
                                <option value="history" <?php echo ($book['category'] == 'history') ? 'selected' : ''; ?>>
                                    History</option>
                                <option value="literature" <?php echo ($book['category'] == 'literature') ? 'selected' : ''; ?>>Literature</option>
                                <option value="technology" <?php echo ($book['category'] == 'technology') ? 'selected' : ''; ?>>Technology</option>
                                <option value="arts" <?php echo ($book['category'] == 'arts') ? 'selected' : ''; ?>>Arts
                                </option>
                                <option value="journals" <?php echo ($book['category'] == 'journals') ? 'selected' : ''; ?>>Journals</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="year">Year</label>
                            <input type="number" id="year" name="year" class="form-control"
                                value="<?php echo htmlspecialchars($book['year']); ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="available" <?php echo ($book['status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                                <option value="borrowed" <?php echo ($book['status'] == 'borrowed') ? 'selected' : ''; ?>>
                                    Borrowed</option>
                                <option value="reserved" <?php echo ($book['status'] == 'reserved') ? 'selected' : ''; ?>>
                                    Reserved</option>
                                <option value="maintenance" <?php echo ($book['status'] == 'maintenance') ? 'selected' : ''; ?>>Under Maintenance</option>
                            </select>
                        </div>

                        <div class="form-actions">
                            <button type="submit" name="update_book" class="btn btn-primary">Update Book</button>
                            <a href="manage_books.php" class="btn btn-outline">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <script>
    function previewCover(input) {
        var preview = document.getElementById('cover-preview');
        var checkbox = document.getElementById('use_default_cover');
        
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.style.display = 'block';
                
                // Uncheck the "use default cover" option if user uploads an image
                checkbox.checked = false;
            }
            
            reader.readAsDataURL(input.files[0]);
        } else {
            preview.style.display = 'none';
        }
    }
    
    // Handle checkbox for default cover
    document.getElementById('use_default_cover').addEventListener('change', function() {
        var fileInput = document.getElementById('cover_image');
        var preview = document.getElementById('cover-preview');
        
        if (this.checked) {
            // Clear the file input and preview
            fileInput.value = '';
            preview.style.display = 'none';
        }
    });
    
    // Clear the checkbox if user selects a file
    document.getElementById('cover_image').addEventListener('change', function() {
        if (this.files.length > 0) {
            document.getElementById('use_default_cover').checked = false;
        }
    });
    </script>

    <script src="javascript/scripts.js"></script>
    
</body>

</html>