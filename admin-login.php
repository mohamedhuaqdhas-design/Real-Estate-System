<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

if (current_user() && (current_user()['role'] ?? 'user') === 'admin') {
    header('Location: admin.php');
    exit;
}

$message = '';
$messageType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $message = 'Please enter both email and password.';
        $messageType = 'error';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash']) && ($user['role'] ?? 'user') === 'admin') {
            $_SESSION['user_id'] = $user['id'];
            log_activity('admin_login', 'Admin logged in: ' . $user['email']);
            header('Location: admin.php');
            exit;
        }

        $message = 'Invalid admin credentials.';
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php $user = current_user(); require __DIR__ . '/partials/header.php'; ?>
<main class="container auth-shell">
    <div class="auth-card">
        <div class="page-intro">
            <span class="kicker">Secure Access</span>
            <h1>Admin Login</h1>
        </div>
        <?php if ($message): ?><div class="inline-message <?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <div class="inline-message info">Demo admin access: admin@choicehome.com / admin123</div>
        <form class="auth-form" method="post">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required>
            </div>
            <button class="btn btn-primary" type="submit">Login to Admin Panel</button>
        </form>
    </div>
    <div class="auth-card">
        <div class="page-intro">
            <span class="kicker">Control Center</span>
            <h1>Admin Responsibilities</h1>
        </div>
        <ul class="feature-list">
            <li><span class="feature-icon">✓</span> Review seller registrations and payments</li>
            <li><span class="feature-icon">✓</span> Approve or reject listings</li>
            <li><span class="feature-icon">✓</span> Manage rental advertisements</li>
            <li><span class="feature-icon">✓</span> Update registration fee settings</li>
        </ul>
    </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
