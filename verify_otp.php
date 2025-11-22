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

// Check if the user is in the password reset process
if (!isset($_SESSION['reset_user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enteredOTP = $_POST['otp'];
    $userId = $_SESSION['reset_user_id'];

    // Get the stored OTP and its expiry
    $query = "SELECT reset_otp, reset_otp_expiry FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $storedOTP = $user['reset_otp'];
        $otpExpiry = strtotime($user['reset_otp_expiry']);
        $currentTime = time();

        // Check if OTP is valid and not expired
        if ($storedOTP == $enteredOTP && $currentTime <= $otpExpiry) {
            // OTP is valid, proceed to reset password
            $_SESSION['otp_verified'] = true;
            header("Location: reset_password.php");
            exit();
        } else if ($currentTime > $otpExpiry) {
            $error = "OTP has expired. Please request a new one.";
        } else {
            $error = "Invalid OTP. Please try again.";
        }
    } else {
        $error = "User not found. Please start the password reset process again.";
    }
}

// Resend OTP functionality
if (isset($_GET['resend']) && $_GET['resend'] == 1) {
    $userId = $_SESSION['reset_user_id'];

    // Get user details
    $userQuery = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($userQuery);
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // Generate new OTP
        $newOTP = rand(100000, 999999);
        $otpExpiry = date('Y-m-d H:i:s', strtotime('+30 minutes'));

        // Update OTP in database
        $updateOTP = "UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE id = ?";
        $stmtOTP = $conn->prepare($updateOTP);
        $stmtOTP->bind_param("ssi", $newOTP, $otpExpiry, $userId);

        if ($stmtOTP->execute()) {
            // Send email with new OTP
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
                $mail->addAddress($user['email'], $user['firstName'] . ' ' . $user['lastName']);

                // Embed the image
                $logoPath = __DIR__ . DIRECTORY_SEPARATOR . 'cmulogo.png';
                if (file_exists($logoPath)) {
                    $mail->addEmbeddedImage($logoPath, 'logo', 'cmulogo.png');
                }

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'New Password Reset OTP';
                $mail->Body = "
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px;'>
                        <div style='text-align: center; margin-bottom: 20px;'>
                            <img src='cid:logo' alt='CMU Logo' width='70' height='70' style='margin-bottom: 15px;'>
                            <h2 style='color: #4361ee;'>Password Reset</h2>
                        </div>
                        <p>Dear {$user['firstName']} {$user['lastName']},</p>
                        <p>Here is your new One-Time Pin (OTP) to complete your password reset:</p>
                        <div style='background-color: #f5f5f5; padding: 15px; text-align: center; font-size: 24px; font-weight: bold; letter-spacing: 5px; margin: 20px 0;'>
                            {$newOTP}
                        </div>
                        <p style='background-color: #fff3cd; color: #856404; border: 1px solid #ffeeba; padding: 10px 12px; border-radius: 4px; margin-top: 12px; font-size: 14px;'>This OTP will expire in 30 minutes.</p>
                    </div>
                ";

                $mail->send();
                $success = "New OTP has been sent to your email.";

            } catch (Exception $e) {
                $error = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
            }
        } else {
            $error = "Failed to generate new OTP. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.12/dist/sweetalert2.all.min.js"></script>
    <style>
        .otp-form input {
            letter-spacing: 15px;
            font-size: 24px;
            padding: 10px 15px;
            text-align: center;
        }

        .resend-link {
            display: inline-block;
            margin-top: 15px;
            color: #4361ee;
            text-decoration: none;
        }

        .resend-link:hover {
            text-decoration: underline;
        }

        .timer {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
        }
    </style>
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
                <div class="auth-forms" id="otpForm">
                    <h2>Verify OTP</h2>
                    <p style="text-align: center;">Enter the One-Time Pin (OTP) sent to your email</p><br>
                    <form method="post" action="" class="otp-form">
                        <div class="form-group">
                            <input type="text" class="form-control" id="otp" name="otp" required 
                                   maxlength="6" minlength="6" pattern="\d{6}" 
                                   placeholder="******" inputmode="numeric" 
                                   onkeypress="return /[0-9]/i.test(event.key)">
                        </div>

                        <button type="submit" class="btn btn-primary" style="width: 100%;">Verify OTP</button>
                    </form>

                    <div class="timer">You can request a new OTP in <span id="countdownTimer">00:00</span></div>
                    <a href="verify_otp.php?resend=1" class="resend-link" id="resendLink" style="display: none;">Didn't
                        receive the OTP? Resend</a>

                    <div class="auth-switch">
                        <a href="forgot_password.php">Back to Previous Step</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Timer for resend OTP
        document.addEventListener('DOMContentLoaded', function () {
            let duration = 2 * 60;
            const timerDisplay = document.getElementById('countdownTimer');
            const resendLink = document.getElementById('resendLink');

            function updateTimer() {
                const minutes = Math.floor(duration / 60);
                let seconds = duration % 60;
                seconds = seconds < 10 ? '0' + seconds : seconds;
                timerDisplay.textContent = minutes + ':' + seconds;

                if (duration <= 0) {
                    clearInterval(timerInterval);
                    document.querySelector('.timer').style.display = 'none';
                    resendLink.style.display = 'inline-block';
                } else {
                    duration--;
                }
            }

            updateTimer();

            const timerInterval = setInterval(updateTimer, 1000);
            
            const otpInput = document.getElementById('otp');
            otpInput.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '');
                if (this.value.length > 6) {
                    this.value = this.value.slice(0, 6);
                }
            });
        });
    </script>

    <?php if (!empty($error)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '<?php echo $error; ?>',
                    confirmButtonColor: '#4361ee'
                });
            });
        </script>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: '<?php echo $success; ?>',
                    confirmButtonColor: '#4361ee'
                });
            });
        </script>
    <?php endif; ?>
</body>

</html>