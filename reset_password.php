<?php
session_start();
require_once 'database.php';

// Check if user is authorized to reset password
if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['otp_verified'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$success = '';
$showModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newPassword = $_POST['newPassword'];
    $confirmPassword = $_POST['confirmPassword'];

    $password_length = strlen($newPassword);

    if ($password_length < 8) {
        $error = "Password must be at least 8 characters long";
    } elseif ($newPassword !== $confirmPassword) {
        $error = "Passwords do not match";
    } elseif (!preg_match('/[A-Z]/', $newPassword)) {
        $error = "Password must contain at least one uppercase letter";
    } elseif (!preg_match('/[a-z]/', $newPassword)) {
        $error = "Password must contain at least one lowercase letter";
    } elseif (!preg_match('/[0-9]/', $newPassword)) {
        $error = "Password must contain at least one number";
    } else {
        // Hash the new password
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update user's password in the database
        $userId = $_SESSION['reset_user_id'];
        $updateQuery = "UPDATE users SET password = ?, reset_otp = NULL, reset_otp_expiry = NULL WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param("si", $hashedPassword, $userId);

        if ($stmt->execute()) {
            // Clear the session reset variables
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['otp_verified']);

            $success = "Password reset successfully. You can now login with your new password.";
            $showModal = true;
        } else {
            $error = "Password reset failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }

        .password-strength {
            margin-top: 5px;
            height: 5px;
            transition: all 0.3s ease;
            border-radius: 3px;
        }

        .password-requirements {
            margin-top: 10px;
            padding: 10px;
            border-radius: 5px;
            background-color: #f8f9fa;
            font-size: 0.85rem;
        }

        .requirement {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            color: #6c757d;
        }

        .requirement.met {
            color: #28a745;
        }

        .requirement-icon {
            margin-right: 8px;
            font-size: 0.75rem;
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
                <div class="auth-forms" id="resetPasswordForm">
                    <h2>Create New Password</h2>
                    <form method="post" action="" id="passwordForm">
                        <div class="form-group">
                            <label for="newPassword">New Password</label>
                            <div class="password-container">
                                <input type="password" class="form-control" id="newPassword" name="newPassword"
                                    required>
                                <span class="toggle-password"
                                    onclick="togglePasswordVisibility('newPassword')">👁️</span>
                            </div>
                            <div class="password-strength" id="passwordStrength"></div>
                            <div class="password-requirements">
                                <div class="requirement" id="length">
                                    <span class="requirement-icon">○</span> At least 8 characters
                                </div>
                                <div class="requirement" id="uppercase">
                                    <span class="requirement-icon">○</span> At least one uppercase letter
                                </div>
                                <div class="requirement" id="lowercase">
                                    <span class="requirement-icon">○</span> At least one lowercase letter
                                </div>
                                <div class="requirement" id="number">
                                    <span class="requirement-icon">○</span> At least one number
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="confirmPassword">Confirm New Password</label>
                            <div class="password-container">
                                <input type="password" class="form-control" id="confirmPassword" name="confirmPassword"
                                    required>
                                <span class="toggle-password"
                                    onclick="togglePasswordVisibility('confirmPassword')">👁️</span>
                            </div>
                            <div id="passwordMatch" style="margin-top: 5px; font-size: 0.85rem;"></div>
                        </div>

                        <?php if (!empty($error)): ?>
                            <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary" style="width: 100%;" id="submitBtn">Reset
                            Password</button>
                    </form>
                    <div class="auth-switch">
                        <a href="forgot_password.php">Back to forgot password</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        function togglePasswordVisibility(fieldId) {
            const passwordField = document.getElementById(fieldId);
            if (passwordField.type === "password") {
                passwordField.type = "text";
            } else {
                passwordField.type = "password";
            }
        }

        // Password strength checker
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('newPassword');
            const confirmInput = document.getElementById('confirmPassword');
            const passwordStrength = document.getElementById('passwordStrength');
            const passwordMatch = document.getElementById('passwordMatch');
            const submitBtn = document.getElementById('submitBtn');

            // Requirement elements
            const lengthReq = document.getElementById('length');
            const uppercaseReq = document.getElementById('uppercase');
            const lowercaseReq = document.getElementById('lowercase');
            const numberReq = document.getElementById('number');

            function checkPasswordStrength() {
                const password = passwordInput.value;
                let strength = 0;
                let requirements = {
                    length: password.length >= 8,
                    uppercase: /[A-Z]/.test(password),
                    lowercase: /[a-z]/.test(password),
                    number: /[0-9]/.test(password)
                };

                // Update requirement visuals
                updateRequirement(lengthReq, requirements.length);
                updateRequirement(uppercaseReq, requirements.uppercase);
                updateRequirement(lowercaseReq, requirements.lowercase);
                updateRequirement(numberReq, requirements.number);

                // Calculate strength
                Object.values(requirements).forEach(req => {
                    if (req) strength++;
                });

                // Update strength bar
                passwordStrength.style.width = (strength / 4) * 100 + '%';

                if (strength === 0) {
                    passwordStrength.style.backgroundColor = '#dc3545'; // red
                } else if (strength <= 2) {
                    passwordStrength.style.backgroundColor = '#ffc107'; // yellow
                    passwordStrength.style.width = '50%';
                } else if (strength === 3) {
                    passwordStrength.style.backgroundColor = '#fd7e14'; // orange
                    passwordStrength.style.width = '75%';
                } else {
                    passwordStrength.style.backgroundColor = '#28a745'; // green
                    passwordStrength.style.width = '100%';
                }

                // Enable/disable submit button based on all requirements met
                const allMet = Object.values(requirements).every(req => req);
                submitBtn.disabled = !allMet;
            }

            function updateRequirement(element, isMet) {
                if (isMet) {
                    element.classList.add('met');
                    element.querySelector('.requirement-icon').innerHTML = '✓';
                } else {
                    element.classList.remove('met');
                    element.querySelector('.requirement-icon').innerHTML = '○';
                }
            }

            function checkPasswordMatch() {
                const password = passwordInput.value;
                const confirmPassword = confirmInput.value;

                if (confirmPassword === '') {
                    passwordMatch.innerHTML = '';
                    passwordMatch.style.color = '';
                } else if (password === confirmPassword) {
                    passwordMatch.innerHTML = 'Passwords match ✓';
                    passwordMatch.style.color = '#28a745';
                } else {
                    passwordMatch.innerHTML = 'Passwords do not match ✗';
                    passwordMatch.style.color = '#dc3545';
                }
            }

            passwordInput.addEventListener('input', function () {
                checkPasswordStrength();
                if (confirmInput.value !== '') {
                    checkPasswordMatch();
                }
            });

            confirmInput.addEventListener('input', checkPasswordMatch);

            // Form submission validation
            document.getElementById('passwordForm').addEventListener('submit', function (event) {
                const password = passwordInput.value;
                const confirmPassword = confirmInput.value;

                let isValid = true;
                let errorMessage = '';

                // Check password length
                if (password.length < 8) {
                    errorMessage = 'Password must be at least 8 characters long';
                    isValid = false;
                }
                // Check for uppercase letters
                else if (!/[A-Z]/.test(password)) {
                    errorMessage = 'Password must contain at least one uppercase letter';
                    isValid = false;
                }
                // Check for lowercase letters
                else if (!/[a-z]/.test(password)) {
                    errorMessage = 'Password must contain at least one lowercase letter';
                    isValid = false;
                }
                // Check for numbers
                else if (!/[0-9]/.test(password)) {
                    errorMessage = 'Password must contain at least one number';
                    isValid = false;
                }
                // Check if passwords match
                else if (password !== confirmPassword) {
                    errorMessage = 'Passwords do not match';
                    isValid = false;
                }

                if (!isValid) {
                    event.preventDefault();
                    Swal.fire({
                        icon: 'error',
                        title: 'Invalid Password',
                        text: errorMessage,
                        confirmButtonColor: '#4361ee'
                    });
                }
            });
        });

        <?php if ($showModal): ?>
            // Show success modal when password is reset successfully
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    position: "center",
                    icon: "success",
                    title: "Password Reset Successfully",
                    text: "<?php echo $success; ?>",
                    showConfirmButton: true,
                    confirmButtonText: "Proceed to Login",
                    confirmButtonColor: "#4361ee"
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = "index.php?dashboard";
                    }
                });
            });
        <?php endif; ?>
    </script>
</body>

</html>