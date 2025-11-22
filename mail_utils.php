<?php
// Load configuration file
require_once __DIR__ . '/config.php';

$phpmailer_path = __DIR__ . '/libraries/PHPMailer/src/';

if (file_exists($phpmailer_path . 'PHPMailer.php')) {
    require $phpmailer_path . 'PHPMailer.php';
    require $phpmailer_path . 'SMTP.php';
    require $phpmailer_path . 'Exception.php';
} else {
    die("PHPMailer files not found. Please follow installation instructions.");
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

/**
 * Send email notification
 * 
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $message Email body (HTML)
 * @param array $attachments Optional file attachments
 * @return bool True if email sent successfully, false otherwise
 */
function sendEmail($to, $subject, $message, $attachments = [])
{
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        // Add attachments if any
        if (!empty($attachments)) {
            foreach ($attachments as $attachment) {
                if (isset($attachment['path']) && isset($attachment['name'])) {
                    $mail->addAttachment($attachment['path'], $attachment['name']);
                }
            }
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

$emailStyles = "
    body { font-family: Arial, sans-serif; color: #333; }
    .container { max-width: 600px; margin: 0 auto; padding: 15px; border: 1px solid #ddd; }
    .header { color: #4361ee; padding: 10px; text-align: center; }
    .content { padding: 15px; }
    .footer { font-size: 12px; text-align: center; margin-top: 15px; color: #777; }
    .details { background-color: #f9f9f9; padding: 10px; margin: 10px 0; }
    .details p { text-align: center; font-size: 20px; font-weight: 700; text-transform: uppercase; }
";

/**
 * Send book borrow notification
 */
function sendBorrowNotification($userEmail, $userName, $bookTitle, $dueDate)
{
    global $emailStyles;
    $subject = "Book Borrowed Successfully";

    $message = "
    <html>
    <head><style>$emailStyles</style></head>
    <body>
        <div class='container'>
            <div class='header'>
                <img src='cid:logo' alt='CMU Logo' width='70' height='70' style='margin-bottom: 15px;'>
                <h2>CMU Library</h2>
            </div>
            <div class='content'>
                <p>Hello $userName,</p>
                <p>You've borrowed: <strong>$bookTitle</strong></p>
                <div class='details'>
                    <p>Due Date: $dueDate</p>
                </div>
            </div>
            <div class='footer'>
                <p>Automated message - Do not reply</p>
            </div>
        </div>
    </body>
    </html>
    ";

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($userEmail);

        // Add embedded image
        $logoPath = __DIR__ . DIRECTORY_SEPARATOR . 'cmulogo.png';
        if (file_exists($logoPath)) {
            $mail->addEmbeddedImage($logoPath, 'logo', 'cmulogo.png');
        }

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Send reservation approval notification
 */
function sendReservationApprovalNotification($userEmail, $userName, $bookTitle, $dueDate)
{
    global $emailStyles;
    $subject = "Book Reservation Approved";

    $message = "
    <html>
    <head><style>$emailStyles</style></head>
    <body>
        <div class='container'>
            <div class='header'>
                <img src='cid:logo' alt='CMU Logo' width='70' height='70' style='margin-bottom: 15px;'>
                <h2>CMU Library</h2>
            </div>
            <div class='content'>
                <p>Hello $userName,</p>
                <p>Your reservation is approved for: <strong>$bookTitle</strong></p>
                <div class='details'>
                    <p>Due Date: $dueDate</p>
                </div>
            </div>
            <div class='footer'>
                <p>Automated message - Do not reply</p>
            </div>
        </div>
    </body>
    </html>
    ";

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($userEmail);

        // Add embedded image
        $logoPath = __DIR__ . DIRECTORY_SEPARATOR . 'cmulogo.png';
        if (file_exists($logoPath)) {
            $mail->addEmbeddedImage($logoPath, 'logo', 'cmulogo.png');
        }

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Send return approval notification
 */
function sendReturnApprovalNotification($userEmail, $userName, $bookTitle, $returnDate)
{
    global $emailStyles;
    $subject = "Book Return Appproved";

    $message = "
    <html>
    <head><style>$emailStyles</style></head>
    <body>
        <div class='container'>
            <div class='header'>
                <img src='cid:logo' alt='CMU Logo' width='70' height='70' style='margin-bottom: 15px;'>
                <h2>CMU Library</h2>
            </div>
            <div class='content'>
                <p>Hello $userName,</p>
                <p>Book successfully returned: <strong>$bookTitle</strong></p>
                <div class='details'>
                    <p>Return Date: $returnDate</p>
                </div>
                <p>Thank you for using CMU Library.</p>
            </div>
            <div class='footer'>
                <p>Automated message - Do not reply</p>
            </div>
        </div>
    </body>
    </html>
    ";

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($userEmail);

        // Add embedded image
        $logoPath = __DIR__ . DIRECTORY_SEPARATOR . 'cmulogo.png';
        if (file_exists($logoPath)) {
            $mail->addEmbeddedImage($logoPath, 'logo', 'cmulogo.png');
        }

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log the error
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}