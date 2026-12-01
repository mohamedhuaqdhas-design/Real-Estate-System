<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="section">
        <div class="container about-grid">
            <div>
                <span class="kicker">About us</span>
                <h2>Smart property decisions backed by real local expertise.</h2>
                <p>ChoiseHome makes buying, selling, and renting property simple. We bring together verified listings, trusted seller support, and responsive local service.</p>
                <ul class="feature-list">
                    <li><span class="feature-icon">✓</span> Transparent listings and verified owners</li>
                    <li><span class="feature-icon">✓</span> Dedicated support for buyers and tenants</li>
                    <li><span class="feature-icon">✓</span> Quick, secure transaction workflows</li>
                </ul>
            </div>
            <div class="about-card">
                <h3>What you can do</h3>
                <ul class="feature-list">
                    <li><span class="feature-icon">01</span> Search for homes and commercial spaces</li>
                    <li><span class="feature-icon">02</span> Register as a seller and list your property</li>
                    <li><span class="feature-icon">03</span> Quickly find rental homes and apartments</li>
                </ul>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
