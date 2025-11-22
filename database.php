<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "library_system";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function setupDatabase($conn)
{
    // Users table (with added reset_otp and reset_otp_expiry fields)
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        firstName VARCHAR(50) NOT NULL,
        middleName VARCHAR(50),
        lastName VARCHAR(50) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        studentNumber VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        isAdmin BOOLEAN DEFAULT FALSE,
        reset_otp VARCHAR(10) NULL,
        reset_otp_expiry DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql);

    // Check if reset_otp and reset_otp_expiry columns exist, add them if not
    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_otp'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN reset_otp VARCHAR(10) NULL");
    }

    $result = $conn->query("SHOW COLUMNS FROM users LIKE 'reset_otp_expiry'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE users ADD COLUMN reset_otp_expiry DATETIME NULL");
    }

    // Books/Library items table
    $sql = "CREATE TABLE IF NOT EXISTS library_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL,
        category VARCHAR(50) NOT NULL,
        year INT NOT NULL,
        status VARCHAR(20) DEFAULT 'available',
        cover TEXT NOT NULL
    )";
    $conn->query($sql);

    // Update borrowed_items table with return_pending field
    $sql = "CREATE TABLE IF NOT EXISTS borrowed_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        userId INT NOT NULL,
        itemId INT NOT NULL,
        borrowDate DATETIME NOT NULL,
        dueDate DATETIME NOT NULL,
        returned BOOLEAN DEFAULT FALSE,
        return_pending BOOLEAN DEFAULT FALSE,
        return_requested_date DATETIME NULL,
        borrow_code VARCHAR(50) NOT NULL,
        FOREIGN KEY (userId) REFERENCES users(id),
        FOREIGN KEY (itemId) REFERENCES library_items(id)
    )";
    $conn->query($sql);

    // Check if return_pending column exists, add it if not
    $result = $conn->query("SHOW COLUMNS FROM borrowed_items LIKE 'return_pending'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE borrowed_items ADD COLUMN return_pending BOOLEAN DEFAULT FALSE");
    }

    // Check if return_requested_date column exists, add it if not
    $result = $conn->query("SHOW COLUMNS FROM borrowed_items LIKE 'return_requested_date'");
    if ($result->num_rows == 0) {
        $conn->query("ALTER TABLE borrowed_items ADD COLUMN return_requested_date DATETIME NULL");
    }

    // Reservations table
    $sql = "CREATE TABLE IF NOT EXISTS reservations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        userId INT NOT NULL,
        itemId INT NOT NULL,
        reservationDate DATETIME NOT NULL,
        approved BOOLEAN DEFAULT FALSE,
        FOREIGN KEY (userId) REFERENCES users(id),
        FOREIGN KEY (itemId) REFERENCES library_items(id)
    )";
    $conn->query($sql);

    // Add sample library items if table is empty
    $result = $conn->query("SELECT COUNT(*) as count FROM library_items");
    $row = $result->fetch_assoc();

    if ($row['count'] == 0) {
        // Insert sample data
        $sampleItems = [
            ["ETHICS: Principles of Ethical Behavior In Modern Society", "Jens Micah De Guzman", "Literature", 2017, "available", "image/book/ethics.png"],
            ["Cloud Computing: Concepts, Technology & Architecture", "Thomas Erl, Ricardo Puttini, Zaigham Mahmood", "technology", 2013, "available", "image/book/cloud-computing.jpg"],
            ["Orientalism", "Edward W. Said", "history", 1978, "available", "image/book/orientalism.jpg"],
            ["The Renaissance: A History", "Margaret King", "history", 2003, "available", "image/book/The-renaissance.jpg"],
            ["Introduction to Pandemic Influenza", "Jonathan Van-Tama and Chloe Sellwood", "science", 2013, "available", "image/book/Introduction-to-pandemic-influenza.jpg"],
            ["Clean Code: A Handbook of Agile Software Craftsmanship", "Robert C. Martin", "technology", 2008, "available", "image/book/clean-code-a-handbook-of-agile-software-craftsmanship-1.jpg"],
            ["A Brief History of Time", "Stephen Hawking", "science", 1988, "available", "image/book/a-brief-history-of-time.jpg"],
            ["The Life and Works of Jose Rizal", "Remedios A. Sanchez", "history", 2018, "available", "image/book/The-life-and-works-of-jose-rizal.png"],
            ["The Pragmatic Programmer", "Andrew Hunt and David Thomas", "technology", 2019, "available", "image/book/the-pragmatic.jpg"],
            ["Blockchain Basics: A Non-Technical Introduction", "Daniel Drescher", "technology", 2017, "available", "image/book/a-non-technical-introduction.jpg"],
            ["Ang Paglilitis Kay Rizal (El Proseso De Rizal)", "Cezar C. Peralejo", "history", 1999, "available", "image/book/paglilitis_kay_rizal.jpg"],
            ["Philippine Pop Culture", "Mary Jean P. Alday", "culture", 2019, "available", "image/book/Philippine-pop-culture.jpg"],
            ["Artificial Intelligence: A Modern Approach", "Stuart Russell and Peter Norvig", "technology", 2020, "available", "image/book/Artificial-intelligence.jpg"],
            ["Introduction to Algorithms", "Thomas H. Cormen", "technology", 2009, "available", "image/book/Introduction-to-algorithms.jpg"],
            ["Design Patterns: Elements of Reusable Object-Oriented Software", "Erich Gamma, Richard Helm, Ralph Johnson, John Vlissides", "technology", 1994, "available", "image/book/Design-patterns.jpg"],
            ["Calculus: Early Transcendentals", "James Stewart", "math", 2015, "available", "image/book/calculus-early-transcendentals.jpg"]
        ];

        $insertSql = "INSERT INTO library_items (title, author, category, year, status, cover) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertSql);

        foreach ($sampleItems as $item) {
            $stmt->bind_param("sssiss", $item[0], $item[1], $item[2], $item[3], $item[4], $item[5]);
            $stmt->execute();
        }
    }

    // Check if admin user exists, if not create one
    $result = $conn->query("SELECT * FROM users WHERE isAdmin = 1 LIMIT 1");
    if ($result->num_rows == 0) {
        // Create admin user
        $adminFirstName = "Admin";
        $adminLastName = "";
        $adminEmail = "admin@cmu.edu";
        $adminStudentNumber = "";
        $adminPassword = password_hash("admin", PASSWORD_DEFAULT);
        $isAdmin = 1;

        $insertAdmin = "INSERT INTO users (firstName, lastName, email, studentNumber, password, isAdmin) 
                        VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertAdmin);
        $stmt->bind_param("sssssi", $adminFirstName, $adminLastName, $adminEmail, $adminStudentNumber, $adminPassword, $isAdmin);
        $stmt->execute();
    }
}

// Run the setup
setupDatabase($conn);
