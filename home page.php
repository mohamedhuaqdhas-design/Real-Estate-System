<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
$featured = $pdo->query("SELECT p.*, u.email AS owner_email FROM properties p LEFT JOIN users u ON u.id = p.seller_id WHERE p.status = 'approved' ORDER BY p.created_at DESC LIMIT 3")->fetchAll(PDO::FETCH_ASSOC);
$latest = $pdo->query("SELECT p.*, u.email AS owner_email FROM properties p LEFT JOIN users u ON u.id = p.seller_id WHERE p.status = 'approved' ORDER BY p.created_at DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ChoiseHome Real Estate</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="hero">
        <div class="container hero-inner">
            <div>
                <span class="kicker" style="color:#dff4ff;">Your place to find the right move</span>
                <h1>Find the perfect home that fits your lifestyle.</h1>
                <p>From luxury villas to compact apartments, ChoiseHome helps buyers, sellers, and renters connect with confidence.</p>
                <div class="hero-stats">
                    <div class="hero-stat"><strong>2500+</strong> Homes</div>
                    <div class="hero-stat"><strong>320+</strong> Happy Buyers</div>
                    <div class="hero-stat"><strong>98%</strong> Satisfaction</div>
                </div>
            </div>
            <div class="search-panel">
                <div class="section-header" style="margin-bottom:20px;">
                    <h2 style="font-size:1.5rem; color:#fff;">Quick Search</h2>
                </div>
                <form action="buying page.php" method="get" class="auth-form">
                    <div class="search-grid">
                        <div class="form-group">
                            <label for="property_type">Property Type</label>
                            <select id="property_type" name="property_type">
                                <option value="">Any</option>
                                <option>House</option>
                                <option>Apartment</option>
                                <option>Land</option>
                                <option>Commercial Property</option>
                                <option>Villa</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="location">Location</label>
                            <input id="location" type="text" name="location" placeholder="City or area">
                        </div>
                        <div class="form-group">
                            <label for="min_price">Min Price</label>
                            <input id="min_price" type="number" name="min_price" placeholder="500000">
                        </div>
                        <div class="form-group">
                            <label for="max_price">Max Price</label>
                            <input id="max_price" type="number" name="max_price" placeholder="5000000">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary" style="margin-top:6px;">Search Properties</button>
                </form>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-header">
                <div>
                    <span class="kicker">Featured listings</span>
                    <h2>Handpicked properties for buyers</h2>
                </div>
                <a href="buying page.php" class="btn btn-secondary">Explore all</a>
            </div>
            <div class="property-grid">
                <?php foreach ($featured as $property): $images = property_image_list($property['image_paths']); $image = $images[0] ?? 'https://images.unsplash.com/photo-1568605114967-8130f3a36994?auto=format&fit=crop&w=900&q=80'; ?>
                    <article class="card">
                        <div class="card-media">
                            <span class="badge"><?= htmlspecialchars($property['property_type']) ?></span>
                            <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($property['property_type']) ?> property">
                        </div>
                        <div class="card-body">
                            <div class="card-head">
                                <h3 class="card-title"><?= htmlspecialchars($property['location']) ?></h3>
                                <span class="price"><?= htmlspecialchars(format_currency((float)$property['price'])) ?></span>
                            </div>
                            <div class="meta">
                                <span><?= htmlspecialchars($property['district']) ?></span>
                                <span><?= (int)$property['bedrooms'] ?> Bedrooms</span>
                                <span><?= htmlspecialchars($property['size']) ?></span>
                            </div>
                            <div class="card-actions">
                                <a href="property-details.php?id=<?= (int)$property['id'] ?>" class="btn btn-primary">View Details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section" style="background:#f3f8ff;">
        <div class="container">
            <div class="section-header">
                <div>
                    <span class="kicker">Newest options</span>
                    <h2>Latest properties on the market</h2>
                </div>
            </div>
            <div class="property-grid">
                <?php foreach ($latest as $property): $images = property_image_list($property['image_paths']); $image = $images[0] ?? 'https://images.unsplash.com/photo-1494526585095-c41746248156?auto=format&fit=crop&w=900&q=80'; ?>
                    <article class="card">
                        <div class="card-media">
                            <img src="<?= htmlspecialchars($image) ?>" alt="<?= htmlspecialchars($property['location']) ?> property">
                        </div>
                        <div class="card-body">
                            <div class="card-head">
                                <h3 class="card-title"><?= htmlspecialchars($property['property_type']) ?></h3>
                                <span class="price"><?= htmlspecialchars(format_currency((float)$property['price'])) ?></span>
                            </div>
                            <p style="color:#5c6b7d; margin:10px 0 0;"><?= htmlspecialchars($property['location']) ?> • <?= htmlspecialchars($property['district']) ?></p>
                            <div class="card-actions">
                                <a href="property-details.php?id=<?= (int)$property['id'] ?>" class="btn btn-secondary">Details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container info-banner">
            <div class="section-header" style="align-items:center; margin-bottom:0;">
                <div>
                    <span class="kicker">Why choose us</span>
                    <h2>Professional help for every step of your move</h2>
                </div>
                <a href="selling page.php" class="btn btn-primary">Start Selling</a>
            </div>
        </div>
    </section>

    <section class="section" style="background:#fff;">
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

    <section class="section" id="contact">
        <div class="container contact-grid">
            <div class="contact-card">
                <span class="kicker">Contact us</span>
                <h2>Let’s help you find your next address.</h2>
                <p>Email: hello@choicehome.com</p>
                <p>Phone: +94 77 123 4567</p>
                <p>Office: 12 Palm Avenue, Colombo</p>
            </div>
            <div class="contact-card">
                <form class="auth-form">
                    <div class="form-group">
                        <label>Name</label>
                        <input type="text" placeholder="Your full name">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" placeholder="Your email">
                    </div>
                    <div class="form-group">
                        <label>Message</label>
                        <textarea rows="4" placeholder="Tell us how we can help"></textarea>
                    </div>
                    <button type="button" class="btn btn-primary">Send Message</button>
                </form>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
