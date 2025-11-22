<?php
session_start();

// Check if redirect parameter is set
if (!isset($_GET['redirect'])) {
    // Default redirect to index if not set
    header("Location: index.php");
    exit();
}

$redirectUrl = $_GET['redirect'];
$isAdmin = isset($_GET['admin']) && $_GET['admin'] == 1;
$messageTitle = $isAdmin ? "Login Successful" : "Login Successful";
$messageText = $isAdmin ? "Welcome to Library Admin Panel!" : "Welcome!";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Successful</title>
    <link rel="icon" type="image/png" href="cmulogo.png">
    <link rel="stylesheet" type="text/css" href="css/styles.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background-color: #f8f9fa;
        }
        .redirect-text {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
    </style>
</head>
<body>
    <div id="loading">
        <p class="redirect-text"></p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                position: "center",
                icon: "success",
                title: "<?php echo $messageTitle; ?>",
                text: "<?php echo $messageText; ?>",
                showConfirmButton: false,
                timer: 2000
            }).then(function() {
                // Redirect after the alert is closed or timer expires
                window.location.href = "<?php echo htmlspecialchars($redirectUrl); ?>";
            });
        });
    </script>
</body>
</html>