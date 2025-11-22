<?php
/**
 * Configuration file example
 * 
 * Copy this file to config.php and fill in your actual credentials
 * The config.php file is excluded from git to protect sensitive information
 */

// SMTP Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password-here');
define('SMTP_FROM_EMAIL', 'your-email@gmail.com');
define('SMTP_FROM_NAME', 'CMU Library');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls'); // Options: 'tls' or 'ssl'

// Database Configuration (optional - if you want to move these too)
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'library_system');

