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
    <title>Give & Get | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main class="container" style="padding:60px 0;">
    <div class="auth-card">
        <span class="kicker">Community</span>
        <h1>Give & Get</h1>
        <p>Give & Get helps people share referrals, local opportunities, and trusted connections across the real estate community.</p>
        <ul class="feature-list">
            <li><span class="feature-icon">✓</span> Connect buyers with trusted sellers</li>
            <li><span class="feature-icon">✓</span> Share rental and moving opportunities</li>
            <li><span class="feature-icon">✓</span> Promote community listings and referrals</li>
        </ul>
    </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
