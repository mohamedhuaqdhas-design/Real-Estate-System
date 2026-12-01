<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: buying page.php');
    exit;
}

$stmt = $pdo->prepare('SELECT p.*, u.email AS owner_email, u.phone AS owner_phone, u.full_name AS owner_name FROM properties p LEFT JOIN users u ON u.id = p.seller_id WHERE p.id = :id AND p.status = :status LIMIT 1');
$stmt->execute([':id' => $id, ':status' => 'approved']);
$property = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$property) {
    header('Location: buying page.php');
    exit;
}

$images = property_image_list($property['image_paths']);
if (empty($images)) {
    $images = ['https://images.unsplash.com/photo-1568605114967-8130f3a36994?auto=format&fit=crop&w=1200&q=80'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($property['location']) ?> | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="page-intro">
        <div class="container">
            <span class="kicker">Property details</span>
            <h1><?= htmlspecialchars($property['property_type']) ?> in <?= htmlspecialchars($property['location']) ?></h1>
        </div>
    </section>

    <section class="section" style="padding-top: 20px;">
        <div class="container">
            <div class="property-grid" style="grid-template-columns: 1.2fr 0.8fr;">
                <div class="auth-card">
                    <div class="card-media" style="height:420px; border-radius:18px; overflow:hidden;">
                        <img src="<?= htmlspecialchars($images[0]) ?>" alt="Property photo">
                    </div>
                    <div class="meta" style="margin-top:18px;">
                        <span><?= htmlspecialchars($property['district']) ?></span>
                        <span><?= (int)$property['bedrooms'] ?> Bedrooms</span>
                        <span><?= (int)$property['bathrooms'] ?> Bathrooms</span>
                        <span><?= htmlspecialchars($property['size']) ?></span>
                    </div>
                    <p style="font-size:1.1rem; color:#112235; line-height:1.8;"><?= htmlspecialchars($property['description']) ?></p>
                    <div class="property-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top:20px;">
                        <?php foreach (array_slice($images, 1) as $image): ?>
                            <div class="card-media" style="height:210px; border-radius:16px;">
                                <img src="<?= htmlspecialchars($image) ?>" alt="Property image">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <aside class="auth-card">
                    <span class="kicker">Investment</span>
                    <h2 style="margin-top:0;"><?= htmlspecialchars(format_currency((float)$property['price'])) ?></h2>
                    <ul class="feature-list">
                        <li><span class="feature-icon">📍</span> <?= htmlspecialchars($property['location']) ?></li>
                        <li><span class="feature-icon">🏠</span> <?= htmlspecialchars($property['property_type']) ?></li>
                        <li><span class="feature-icon">🛏️</span> <?= (int)$property['bedrooms'] ?> Bedrooms</li>
                        <li><span class="feature-icon">🛁</span> <?= (int)$property['bathrooms'] ?> Bathrooms</li>
                        <li><span class="feature-icon">📐</span> <?= htmlspecialchars($property['size']) ?></li>
                    </ul>

                    <div class="card-actions" style="display:block; margin-top:22px;">
                        <a href="tel:<?= rawurlencode($property['contact_number']) ?>" class="btn btn-primary" style="display:block; margin-bottom:12px;">Call Owner</a>
                        <a href="https://wa.me/<?= rawurlencode(preg_replace('/[^0-9]/', '', $property['contact_number'])) ?>?text=<?= rawurlencode('Hi, I am interested in the property at ' . $property['location']) ?>" target="_blank" class="btn btn-secondary" style="display:block; margin-bottom:12px;">WhatsApp</a>
                    </div>

                    <div class="info-banner" style="margin-top:18px;
                        background: #edf5ff;">
                        <h3>Owner details</h3>
                        <p><strong>Name:</strong> <?= htmlspecialchars($property['owner_name']) ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($property['contact_number']) ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($property['owner_email'] ?: 'Not available') ?></p>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
