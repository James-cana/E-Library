<?php
session_start();
require_once 'config.php';
require_once 'database.php';
require_once 'libraries/PHPMailer/src/PHPMailer.php';
require_once 'libraries/PHPMailer/src/SMTP.php';
require_once 'libraries/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$error = '';
$success = '';

function generateCaptchaCode()
{
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $captcha = '';
    for ($i = 0; $i < 6; $i++) {
        $captcha .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $captcha;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['captcha'])) {
    $_SESSION['captcha'] = generateCaptchaCode();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    // Normalize captcha input to avoid case/whitespace mismatches
    $captchaInput = isset($_POST['captcha']) ? strtoupper(trim($_POST['captcha'])) : '';
    // Verify captcha
    $currentCaptcha = isset($_SESSION['captcha']) ? strtoupper(trim($_SESSION['captcha'])) : '';
    if ($captchaInput === '' || $currentCaptcha === '' || $captchaInput !== $currentCaptcha) {
        $error = "Invalid captcha. Please try again.";

        $_SESSION['captcha'] = generateCaptchaCode();
    } else {
        // Validate user email
        $query = "SELECT * FROM users WHERE email = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // User found, create OTP
            $user = $result->fetch_assoc();
            $otp = rand(100000, 999999);
            $otpExpiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));
            // Store OTP in the database
            $storeOTP = "UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE id = ?";
            $stmtOTP = $conn->prepare($storeOTP);
            $stmtOTP->bind_param("ssi", $otp, $otpExpiry, $user['id']);

            if ($stmtOTP->execute()) {
                // Send email with OTP
                $mail = new PHPMailer(true);

                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host = SMTP_HOST;
                    $mail->SMTPAuth = true;
                    $mail->Username = SMTP_USERNAME;
                    $mail->Password = SMTP_PASSWORD;
                    $mail->SMTPSecure = SMTP_SECURE === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port = SMTP_PORT;

                    // Recipients
                    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
                    $mail->addAddress($email, $user['firstName'] . ' ' . $user['lastName']);

                    // Embed the image if available
                    $logoPath = __DIR__ . DIRECTORY_SEPARATOR . 'cmulogo.png';
                    if (file_exists($logoPath)) {
                        $mail->addEmbeddedImage($logoPath, 'logo', 'cmulogo.png');
                    }

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Password Reset OTP';
                    $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>
                            <div style='text-align: center; margin-bottom: 25px;'>
                                <img src='cid:logo' alt='CMU Logo' width='70' height='70' style='margin-bottom: 15px;'>
                                <h2 style='color: #4361ee; font-size: 24px; margin-top: 10px;'>Password Reset</h2>
                            </div>
                            <p>Dear {$user['firstName']} {$user['lastName']},</p>
                            <p>We received a request to reset your password. Please use the following One-Time Pin (OTP) to complete your password reset:</p>
                            <div style='background-color: #f8f8f8; padding: 15px; text-align: center; font-size: 28px; font-weight: bold; letter-spacing: 8px; margin: 20px 0; border-radius: 5px;'>
                                {$otp}
                            </div>
                            <p style='background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 10px 12px; border-radius: 4px; margin-top: 12px; font-size: 14px;'>This OTP will expire in 30 minutes.</p>
                        </div>
                    ";

                    $mail->send();

                    // Store user ID in session for the next step
                    $_SESSION['reset_user_id'] = $user['id'];
                    
                    // Generate a new captcha before redirecting
                    $_SESSION['captcha'] = generateCaptchaCode();

                    // Redirect to OTP verification page
                    header("Location: verify_otp.php");
                    exit();

                } catch (Exception $e) {
                    $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
                    // Generate a new captcha after error
                    $_SESSION['captcha'] = generateCaptchaCode();
                }
            } else {
                $error = "Failed to generate OTP. Please try again.";
                // Generate a new captcha after error
                $_SESSION['captcha'] = generateCaptchaCode();
            }
        } else {
            $error = "Email not found in our records.";
            // Generate a new captcha after error
            $_SESSION['captcha'] = generateCaptchaCode();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script>
</head>

<body>
    <header>
        <div class="container">
            <nav class="navbar">
                <a href="index.php" style="text-decoration: none; color: inherit;">
                    <div class="logo" style="cursor: pointer;">
                        <img src="cmulogo.png" alt="CMU Logo" width="30" height="30">
                        <span>CMU Library</span>
                    </div>
                </a>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <div class="content-area">
                <div class="auth-forms" id="forgotPasswordForm">
                    <h2>Forgot Password</h2>
                    <p style="text-align: center;">Enter your email and verify captcha to reset your password</p><br>
                    <form method="post" action="">
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="captcha">Captcha</label>
                            <div class="captcha-container">
                                <div class="captcha-text"><?php echo $_SESSION['captcha']; ?></div>
                                <button type="button" class="refresh-btn" onclick="refreshCaptcha()">↻</button>
                            </div>
                            <input type="text" class="form-control" id="captcha" name="captcha" required
                                placeholder="Answer">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Send OTP</button>
                    </form>
                    <div class="auth-switch">
                        <a href="index.php?dashboard">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        function refreshCaptcha() {
            fetch('refresh_captcha.php')
                .then(response => response.text())
                .then(data => {
                    document.querySelector('.captcha-text').textContent = data;
                    document.getElementById('captcha').value = '';
                })
                .catch(error => console.error('Error refreshing captcha:', error));
        }
    </script>

    <?php if (!empty($error)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: <?php echo json_encode($error); ?>,
                    confirmButtonColor: '#4361ee'
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>