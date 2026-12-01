<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
$filters = [
    'location' => trim($_GET['location'] ?? ''),
    'property_type' => trim($_GET['property_type'] ?? ''),
    'min_rent' => trim($_GET['min_rent'] ?? ''),
    'max_rent' => trim($_GET['max_rent'] ?? ''),
    'rooms' => trim($_GET['rooms'] ?? ''),
    'sort' => trim($_GET['sort'] ?? 'newest'),
];

$query = 'SELECT r.*, u.email AS owner_email FROM rental_properties r LEFT JOIN users u ON u.id = r.owner_id WHERE r.status = :status';
$params = [':status' => 'approved'];
$conditions = [];

if ($filters['location'] !== '') {
    $conditions[] = 'LOWER(r.location) LIKE :location';
    $params[':location'] = '%' . strtolower($filters['location']) . '%';
}
if ($filters['property_type'] !== '') {
    $conditions[] = 'r.property_type = :property_type';
    $params[':property_type'] = $filters['property_type'];
}
if ($filters['min_rent'] !== '' && is_numeric($filters['min_rent'])) {
    $conditions[] = 'r.monthly_rent >= :min_rent';
    $params[':min_rent'] = (float)$filters['min_rent'];
}
if ($filters['max_rent'] !== '' && is_numeric($filters['max_rent'])) {
    $conditions[] = 'r.monthly_rent <= :max_rent';
    $params[':max_rent'] = (float)$filters['max_rent'];
}
if ($filters['rooms'] !== '' && is_numeric($filters['rooms'])) {
    $conditions[] = 'r.rooms >= :rooms';
    $params[':rooms'] = (int)$filters['rooms'];
}
if ($conditions) {
    $query .= ' AND ' . implode(' AND ', $conditions);
}

switch ($filters['sort']) {
    case 'price_asc':
        $query .= ' ORDER BY r.monthly_rent ASC';
        break;
    case 'price_desc':
        $query .= ' ORDER BY r.monthly_rent DESC';
        break;
    case 'rooms':
        $query .= ' ORDER BY r.rooms DESC';
        break;
    default:
        $query .= ' ORDER BY r.created_at DESC';
        break;
}
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rentals = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Search | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="page-intro">
        <div class="container">
            <span class="kicker">Find a home</span>
            <h1>Search rental properties</h1>
        </div>
    </section>

    <section class="section" style="padding-top: 20px;">
        <div class="container">
            <div class="auth-card">
                <form method="get" class="auth-form">
                    <div class="search-grid">
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" value="<?= htmlspecialchars($filters['location']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Property Type</label>
                            <select name="property_type">
                                <option value="">Any</option>
                                <option value="Apartment" <?= ($filters['property_type'] === 'Apartment') ? 'selected' : '' ?>>Apartment</option>
                                <option value="House" <?= ($filters['property_type'] === 'House') ? 'selected' : '' ?>>House</option>
                                <option value="Villa" <?= ($filters['property_type'] === 'Villa') ? 'selected' : '' ?>>Villa</option>
                                <option value="Commercial Property" <?= ($filters['property_type'] === 'Commercial Property') ? 'selected' : '' ?>>Commercial Property</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Min Monthly Rent</label>
                            <input type="number" name="min_rent" value="<?= htmlspecialchars($filters['min_rent']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Max Monthly Rent</label>
                            <input type="number" name="max_rent" value="<?= htmlspecialchars($filters['max_rent']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Number of Rooms</label>
                            <input type="number" name="rooms" value="<?= htmlspecialchars($filters['rooms']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Sort By</label>
                            <select name="sort">
                                <option value="newest" <?= ($filters['sort'] === 'newest') ? 'selected' : '' ?>>Newest</option>
                                <option value="price_asc" <?= ($filters['sort'] === 'price_asc') ? 'selected' : '' ?>>Rent: Low to High</option>
                                <option value="price_desc" <?= ($filters['sort'] === 'price_desc') ? 'selected' : '' ?>>Rent: High to Low</option>
                                <option value="rooms" <?= ($filters['sort'] === 'rooms') ? 'selected' : '' ?>>Rooms</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-actions" style="margin-top:20px;">
                        <button type="submit" class="btn btn-primary">Search Rental</button>
                        <a href="rental page.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0;">
        <div class="container">
            <?php if (empty($rentals)): ?>
                <div class="inline-message info">No Properties Found.</div>
            <?php else: ?>
                <div class="property-grid">
                    <?php foreach ($rentals as $rental): $images = property_image_list($rental['image_paths']); $image = $images[0] ?? 'https://images.unsplash.com/photo-1564013799919-ab600027ffc6?auto=format&fit=crop&w=900&q=80'; ?>
                        <article class="card">
                            <div class="card-media">
                                <span class="badge"><?= htmlspecialchars($rental['property_type']) ?></span>
                                <img src="<?= htmlspecialchars($image) ?>" alt="Rental property image">
                            </div>
                            <div class="card-body">
                                <div class="card-head">
                                    <h3 class="card-title"><?= htmlspecialchars($rental['location']) ?></h3>
                                    <span class="price"><?= htmlspecialchars(format_currency((float)$rental['monthly_rent'])) ?> / month</span>
                                </div>
                                <div class="meta">
                                    <span><?= htmlspecialchars($rental['district'] ?? '') ?></span>
                                    <span><?= (int)$rental['rooms'] ?> Rooms</span>
                                    <span>Advance: <?= htmlspecialchars(format_currency((float)$rental['advance_payment'])) ?></span>
                                </div>
                                <p style="color:#5c6b7d; margin:0;"><?= htmlspecialchars(substr($rental['description'], 0, 120)) ?>...</p>
                                <div class="card-actions">
                                    <a href="tel:<?= rawurlencode($rental['contact_number']) ?>" class="btn btn-primary">Call Owner</a>
                                    <a href="https://wa.me/<?= rawurlencode(preg_replace('/[^0-9]/', '', $rental['contact_number'])) ?>?text=<?= rawurlencode('Hi, I am interested in renting the property at ' . $rental['location']) ?>" target="_blank" class="btn btn-secondary">WhatsApp</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
