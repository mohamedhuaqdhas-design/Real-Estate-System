<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
if ($user) {
    if (($user['role'] ?? 'user') === 'admin') {
        header('Location: admin.php');
        exit;
    }
    header('Location: home page.php');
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
        $stmt->execute([':email' => strtolower($email)]);
        $userRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($userRecord && password_verify($password, $userRecord['password_hash'])) {
            $_SESSION['user_id'] = $userRecord['id'];
            log_activity('user_login', $userRecord['email']);
            header('Location: home page.php');
            exit;
        }

        $message = 'Invalid email or password.';
        $messageType = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main class="container auth-shell auth-single">
    <div class="auth-card">
        <div class="page-intro">
            <span class="kicker">Welcome back</span>
            <h1>Login to your account</h1>
        </div>
        <?php if ($message): ?><div class="inline-message <?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <form class="auth-form" method="post">
            <div class="form-group">
                <label for="login_email">Email Address</label>
                <input id="login_email" type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="login_password">Password</label>
                <input id="login_password" type="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-primary">Login</button>
            <p>New to ChoiseHome? <a href="register page.php">Create an account</a></p>
        </form>
    </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
