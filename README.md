# E-Library System

![E-Library Preview](https://drive.google.com/thumbnail?id=1Kw7gcf5BvVEKIH1uaZ-x_9lMGq50cPYB&sz=w1920-h1080)

A comprehensive library management system for City of Malabon University (CMU) that allows students to browse, borrow, reserve, and return books. The system includes admin functionality for managing books, approving reservations, and handling returns.

---

## Features

- Book browsing and search functionality
- User authentication (Student and Admin)
- Book borrowing and reservation system
- QR code-based borrowing
- User account management
- Return management system
- Admin dashboard for book management

---

## Setup Instructions

1. Download XAMPP

2. Run and start the APACHE and MySQL

3. Paste the "E-Library" file to htdocs or go to this directory `C:\xampp\htdocs`

4. **Configure SMTP credentials:**
   - Copy `config.example.php` to `config.php`
   - Open `config.php` and fill in your SMTP credentials (Gmail App Password, etc.)
   - The `config.php` file is excluded from git to protect sensitive information

5. Open browser and run this [http://localhost/phpmyadmin/index.php?route=/server/databases](http://localhost/phpmyadmin/index.php?route=/server/databases)

6. Input in database name "library_system" and click create

7. Open new tab and paste this link [http://localhost/E-Library/index.php](http://localhost/E-Library/index.php)

---

## Registration

### Email-Based Registration Process

The E-Library system uses email-based registration with the following requirements and validation:

#### Email Requirements:
- **Format:** Email must be in the format `[student_number]@cityofmalabonuniversity.edu.ph`
- **Validation:** The system validates that the email follows the CMU (City of Malabon University) email format

---

## Requirements

- XAMPP (Apache and MySQL)
- PHP 7.4 or higher
- MySQL Database

---

## Technologies Used

- PHP
- MySQL
- HTML/CSS
- JavaScript
- PHPMailer (for email functionality)