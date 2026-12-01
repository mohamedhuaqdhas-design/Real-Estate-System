<?php
if (!isset($user)) {
    $user = current_user();
}
$uri = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$pages = [
    ['label' => 'Home', 'url' => 'home page.php'],
    ['label' => 'Buy Property', 'url' => 'buying page.php'],
    ['label' => 'Sell Property', 'url' => 'selling page.php'],
    ['label' => 'Rental', 'url' => 'rental page.php'],
    ['label' => 'Post for Rent', 'url' => 'rental page2.php'],
    ['label' => 'Search Rental', 'url' => 'rental page.php'],
    ['label' => 'About', 'url' => 'about.php'],
];
?>
<header>
    <div class="container navbar">
        <a href="home page.php" class="brand" aria-label="ChoiseHome home">
            <span class="brand-mark">CH</span>
            <span>ChoiseHome</span>
        </a>

        <nav class="nav-links" data-nav-links>
            <?php foreach ($pages as $page): ?>
                <a href="<?= htmlspecialchars($page['url']) ?>" class="<?= basename($_SERVER['PHP_SELF'] ?? '') === basename($page['url']) ? 'active' : '' ?>"><?= htmlspecialchars($page['label']) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="nav-actions">
            <?php if ($user): ?>
                <span class="user-pill">Hi, <?= htmlspecialchars($user['full_name']) ?></span>
                <?php if (($user['role'] ?? 'user') === 'admin'): ?>
                    <a href="admin.php" class="btn btn-secondary">Admin</a>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-primary">Logout</a>
            <?php else: ?>
                <a href="login page.php" class="btn btn-secondary">Login</a>
                <a href="register page.php" class="btn btn-primary">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>
