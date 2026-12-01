<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
$filters = [
    'property_type' => trim($_GET['property_type'] ?? ''),
    'location' => trim($_GET['location'] ?? ''),
    'district' => trim($_GET['district'] ?? ''),
    'min_price' => trim($_GET['min_price'] ?? ''),
    'max_price' => trim($_GET['max_price'] ?? ''),
    'bedrooms' => trim($_GET['bedrooms'] ?? ''),
    'size' => trim($_GET['size'] ?? ''),
    'sort' => trim($_GET['sort'] ?? 'newest'),
];

$query = 'SELECT p.*, u.email AS owner_email FROM properties p LEFT JOIN users u ON u.id = p.seller_id WHERE p.status = :status';
$params = [':status' => 'approved'];
$conditions = [];

if ($filters['property_type'] !== '') {
    $conditions[] = 'p.property_type = :property_type';
    $params[':property_type'] = $filters['property_type'];
}
if ($filters['location'] !== '') {
    $conditions[] = 'LOWER(p.location) LIKE :location';
    $params[':location'] = '%' . strtolower($filters['location']) . '%';
}
if ($filters['district'] !== '') {
    $conditions[] = 'LOWER(p.district) LIKE :district';
    $params[':district'] = '%' . strtolower($filters['district']) . '%';
}
if ($filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
    $conditions[] = 'p.price >= :min_price';
    $params[':min_price'] = (float)$filters['min_price'];
}
if ($filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
    $conditions[] = 'p.price <= :max_price';
    $params[':max_price'] = (float)$filters['max_price'];
}
if ($filters['bedrooms'] !== '' && is_numeric($filters['bedrooms'])) {
    $conditions[] = 'p.bedrooms >= :bedrooms';
    $params[':bedrooms'] = (int)$filters['bedrooms'];
}
if ($filters['size'] !== '' && is_numeric($filters['size'])) {
    $conditions[] = 'CAST(REPLACE(REPLACE(p.size, "sqft", ""), ",", "") AS REAL) >= :size';
    $params[':size'] = (float)$filters['size'];
}
if ($conditions) {
    $query .= ' AND ' . implode(' AND ', $conditions);
}

switch ($filters['sort']) {
    case 'price_asc':
        $query .= ' ORDER BY p.price ASC';
        break;
    case 'price_desc':
        $query .= ' ORDER BY p.price DESC';
        break;
    case 'bedrooms':
        $query .= ' ORDER BY p.bedrooms DESC';
        break;
    default:
        $query .= ' ORDER BY p.created_at DESC';
        break;
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy Property | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="page-intro">
        <div class="container">
            <span class="kicker">Property search</span>
            <h1>Find your dream property</h1>
        </div>
    </section>

    <section class="section" style="padding-top: 20px;">
        <div class="container">
            <div class="auth-card">
                <form method="get" class="auth-form">
                    <div class="search-grid">
                        <div class="form-group">
                            <label>Property Type</label>
                            <select name="property_type">
                                <option value="">Any</option>
                                <option value="House" <?= ($filters['property_type'] === 'House') ? 'selected' : '' ?>>House</option>
                                <option value="Apartment" <?= ($filters['property_type'] === 'Apartment') ? 'selected' : '' ?>>Apartment</option>
                                <option value="Land" <?= ($filters['property_type'] === 'Land') ? 'selected' : '' ?>>Land</option>
                                <option value="Commercial Property" <?= ($filters['property_type'] === 'Commercial Property') ? 'selected' : '' ?>>Commercial Property</option>
                                <option value="Villa" <?= ($filters['property_type'] === 'Villa') ? 'selected' : '' ?>>Villa</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="location" value="<?= htmlspecialchars($filters['location']) ?>">
                        </div>
                        <div class="form-group">
                            <label>District</label>
                            <input type="text" name="district" value="<?= htmlspecialchars($filters['district']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Min Price</label>
                            <input type="number" name="min_price" value="<?= htmlspecialchars($filters['min_price']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Max Price</label>
                            <input type="number" name="max_price" value="<?= htmlspecialchars($filters['max_price']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Bedrooms</label>
                            <input type="number" name="bedrooms" value="<?= htmlspecialchars($filters['bedrooms']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Property Size (sqft)</label>
                            <input type="number" name="size" value="<?= htmlspecialchars($filters['size']) ?>">
                        </div>
                        <div class="form-group">
                            <label>Sort By</label>
                            <select name="sort">
                                <option value="newest" <?= ($filters['sort'] === 'newest') ? 'selected' : '' ?>>Newest</option>
                                <option value="price_asc" <?= ($filters['sort'] === 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                                <option value="price_desc" <?= ($filters['sort'] === 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                                <option value="bedrooms" <?= ($filters['sort'] === 'bedrooms') ? 'selected' : '' ?>>Bedrooms</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-actions" style="margin-top:20px;">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="buying page.php" class="btn btn-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <section class="section" style="padding-top: 0;">
        <div class="container">
            <?php if (empty($properties)): ?>
                <div class="inline-message info">No Properties Found.</div>
            <?php else: ?>
                <div class="property-grid">
                    <?php foreach ($properties as $property): $images = property_image_list($property['image_paths']); $image = $images[0] ?? 'https://images.unsplash.com/photo-1505693416388-ac5ce068fe85?auto=format&fit=crop&w=900&q=80'; ?>
                        <article class="card">
                            <div class="card-media">
                                <span class="badge"><?= htmlspecialchars($property['property_type']) ?></span>
                                <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($property['location']) ?> property">
                            </div>
                            <div class="card-body">
                                <div class="card-head">
                                    <h3 class="card-title"><?= htmlspecialchars($property['location']) ?></h3>
                                    <span class="price"><?= htmlspecialchars(format_currency((float)$property['price'])) ?></span>
                                </div>
                                <div class="meta">
                                    <span><?= htmlspecialchars($property['district']) ?></span>
                                    <span><?= (int)$property['bedrooms'] ?> Beds</span>
                                    <span><?= htmlspecialchars($property['size']) ?></span>
                                </div>
                                <p style="color:#5c6b7d; margin:0;"><?= htmlspecialchars(substr($property['description'], 0, 120)) ?>...</p>
                                <div class="card-actions">
                                    <a href="property-details.php?id=<?= (int)$property['id'] ?>" class="btn btn-primary">View Details</a>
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
