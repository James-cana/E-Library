<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>

<body>
    <div class="landing-page">
        <header class="landing-header">
            <div class="container">
                <nav class="navbar">
                    <div class="logo">
                        <img src="cmulogo.png" alt="CMU Logo" width="30" height="30">
                        <span>CMU Library</span>
                    </div>
                    <div class="user-auth">
                        <a href="?dashboard" class="btn btn-outline">Login</a>
                        <a href="?dashboard&register=1" class="btn btn-primary">Register</a>
                    </div>
                </nav>
            </div>
        </header>

        <main class="landing-main">
            <h1 class="landing-title">Welcome to CMU Library System</h1>
            <p class="landing-subtitle">Your gateway to knowledge and resources. Explore our collection, borrow books,
                and discover new ideas.</p>

            <div class="landing-features" id="features">
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <div class="stats-counter"><?php echo $totalBooks; ?></div>
                    <h3 class="feature-title">Books Available</h3>
                    <p class="feature-description">Browse our collection of academic and literature resources</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🔍</div>
                    <h3 class="feature-title">Easy Search</h3>
                    <p class="feature-description">Find resources quickly with our powerful search system</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h3 class="feature-title">QR Borrowing</h3>
                    <p class="feature-description">Borrow books seamlessly with QR code technology</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <div class="stats-counter"><?php echo $totalUsers; ?></div>
                    <h3 class="feature-title">Active Users</h3>
                    <p class="feature-description">Join our growing community of readers and researchers</p>
                </div>
            </div>

            <div class="landing-cta">
                <a href="?dashboard" class="btn btn-primary">Get Started</a>
                <a href="about_us.php" class="btn btn-outline">Learn More</a>
            </div>

        </main>

        <footer class="landing-footer">
            <div class="container">
                <p>&copy; <?php echo date('Y'); ?> CMU Library System. All rights reserved.</p>
            </div>
        </footer>
    </div>

    <script>
        // Additional script for landing page if needed
        document.addEventListener('DOMContentLoaded', function () {
            // Handle the switch to register from landing page
            const switchRegisterLinks = document.querySelectorAll('#switchToRegister');
            switchRegisterLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    window.location.href = 'index.php?dashboard&register=1';
                });
            });

            // Handle the switch to login from register page
            const switchLoginLinks = document.querySelectorAll('#switchToLogin');
            switchLoginLinks.forEach(link => {
                link.addEventListener('click', function (e) {
                    e.preventDefault();
                    window.location.href = 'index.php?dashboard';
                });
            });
        });
    </script>

</body>

</html>