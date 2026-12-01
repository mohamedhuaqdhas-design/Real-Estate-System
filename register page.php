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
$registrationComplete = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $countryCode = trim($_POST['country_code'] ?? '+94');
    $phoneNumber = preg_replace('/\D+/', '', $_POST['phone'] ?? '');
    $phone = normalize_phone($countryCode . ltrim($phoneNumber, '0'));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($fullName === '' || $email === '' || $phoneNumber === '' || $password === '' || $confirmPassword === '') {
        $message = 'Please fill in all registration fields.';
        $messageType = 'error';
    } elseif (!is_valid_email($email)) {
        $message = 'Please enter a valid email address.';
        $messageType = 'error';
    } elseif (strlen($password) < 6) {
        $message = 'Password must be at least 6 characters long.';
        $messageType = 'error';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
        $messageType = 'error';
    } else {
        $existing = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $existing->execute([':email' => strtolower($email)]);
        if ($existing->fetch()) {
            $message = 'An account with this email already exists.';
            $messageType = 'error';
        } else {
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (:full_name, :email, :phone, :password_hash, :role)');
            $stmt->execute([
                ':full_name' => $fullName,
                ':email' => strtolower($email),
                ':phone' => $phone,
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':role' => 'user',
            ]);
            $message = 'Registration successful. Please sign in.';
            $messageType = 'success';
            $registrationComplete = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main class="container auth-shell auth-single">
    <div class="auth-card" id="register">
        <div class="page-intro">
            <span class="kicker">Create account</span>
            <h1>Register as a new user</h1>
        </div>
        <?php if ($message): ?><div class="inline-message <?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if (!$registrationComplete): ?>
        <form class="auth-form" method="post">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input id="full_name" type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label for="register_email">Email Address</label>
                <input id="register_email" type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="phone-input-group">
                <div class="form-group">
                    <label for="country_code">Country Code</label>
                    <select id="country_code" name="country_code" required>
                        <option value="+94" selected>Sri Lanka (+94)</option>
                        <option value="+91">India (+91)</option>
                        <option value="+1">United States / Canada (+1)</option>
                        <option value="+44">United Kingdom (+44)</option>
                        <option value="+61">Australia (+61)</option>
                        <option value="+971">United Arab Emirates (+971)</option>
                        <option value="+966">Saudi Arabia (+966)</option>
                        <option value="+974">Qatar (+974)</option>
                        <option value="+965">Kuwait (+965)</option>
                        <option value="+880">Bangladesh (+880)</option>
                        <option value="+92">Pakistan (+92)</option>
                        <option value="+60">Malaysia (+60)</option>
                        <option value="+65">Singapore (+65)</option>
                        <option value="+960">Maldives (+960)</option>
                        <option value="+81">Japan (+81)</option>
                        <option value="+86">China (+86)</option>
                        <option value="+49">Germany (+49)</option>
                        <option value="+33">France (+33)</option>
                        <option value="+27">South Africa (+27)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input id="phone" type="tel" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" inputmode="numeric" autocomplete="tel-national" placeholder="Enter phone number" pattern="[0-9]{4,15}" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input id="confirm_password" type="password" name="confirm_password" minlength="6" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Create Account</button>
            <p>Already have an account? <a href="login page.php">Login</a></p>
        </form>
        <?php else: ?>
            <a href="login page.php" class="btn btn-primary">Continue to Login</a>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
