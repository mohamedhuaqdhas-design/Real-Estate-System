<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
if (!$user) {
    header('Location: login page.php');
    exit;
}

$fee = (float)(get_setting('seller_registration_fee', '2000'));
$stmt = $pdo->prepare('SELECT * FROM seller_registrations WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1');
$stmt->execute([':user_id' => $user['id']]);
$sellerRegistration = $stmt->fetch(PDO::FETCH_ASSOC);
$registrationApproved = $sellerRegistration && ($sellerRegistration['payment_status'] ?? '') === 'approved';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_rental'])) {
    if (!$registrationApproved) {
        $message = 'You must complete the seller registration fee before posting rental properties.';
        $messageType = 'error';
    } else {
        $ownerName = trim($_POST['owner_name'] ?? '');
        $propertyType = trim($_POST['property_type'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $monthlyRent = (float)($_POST['monthly_rent'] ?? 0);
        $advancePayment = (float)($_POST['advance_payment'] ?? 0);
        $rooms = (int)($_POST['rooms'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $contactNumber = normalize_phone($_POST['contact_number'] ?? '');

        if ($ownerName === '' || $propertyType === '' || $location === '' || $monthlyRent <= 0 || $advancePayment < 0 || $rooms <= 0 || $description === '' || $contactNumber === '') {
            $message = 'Please complete all rental property fields.';
            $messageType = 'error';
        } else {
            $files = save_uploaded_files($_FILES['property_images'] ?? [], 'uploads/rentals');
            $imageJson = json_encode($files);
            $stmt = $pdo->prepare('INSERT INTO rental_properties (owner_id, owner_name, property_type, location, monthly_rent, advance_payment, rooms, description, contact_number, image_paths, status) VALUES (:owner_id, :owner_name, :property_type, :location, :monthly_rent, :advance_payment, :rooms, :description, :contact_number, :image_paths, :status)');
            $stmt->execute([
                ':owner_id' => $user['id'],
                ':owner_name' => $ownerName,
                ':property_type' => $propertyType,
                ':location' => $location,
                ':monthly_rent' => $monthlyRent,
                ':advance_payment' => $advancePayment,
                ':rooms' => $rooms,
                ':description' => $description,
                ':contact_number' => $contactNumber,
                ':image_paths' => $imageJson,
                ':status' => 'pending',
            ]);
            $message = 'Rental property submitted successfully and is pending admin approval.';
            $messageType = 'success';
            log_activity('rental_created', 'User ' . $user['id'] . ' submitted a new rental listing.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Post for Rent | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="page-intro">
        <div class="container">
            <span class="kicker">Rental listing</span>
            <h1>Post your property for rent</h1>
        </div>
    </section>

    <section class="section" style="padding-top:20px;">
        <div class="container">
            <?php if ($message): ?><div class="inline-message <?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>
            <?php if (!$registrationApproved): ?>
                <div class="auth-card">
                    <p>You must complete the seller registration fee of <strong><?= htmlspecialchars(format_currency($fee)) ?></strong> before posting rental properties.</p>
                    <a href="selling page.php" class="btn btn-primary">Go to Seller Fee Payment</a>
                </div>
            <?php else: ?>
                <div class="auth-card">
                    <form class="auth-form" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="submit_rental" value="1">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Owner Name</label>
                                <input type="text" name="owner_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Property Type</label>
                                <select name="property_type" required>
                                    <option value="Apartment">Apartment</option>
                                    <option value="House">House</option>
                                    <option value="Villa">Villa</option>
                                    <option value="Commercial Property">Commercial Property</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Location</label>
                                <input type="text" name="location" required>
                            </div>
                            <div class="form-group">
                                <label>Monthly Rental Price</label>
                                <input type="number" name="monthly_rent" min="1" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Advance Payment</label>
                                <input type="number" name="advance_payment" min="0" value="0">
                            </div>
                            <div class="form-group">
                                <label>Number of Rooms</label>
                                <input type="number" name="rooms" min="1" value="2">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="5" required></textarea>
                        </div>
                        <div class="form-group">
                            <label>Contact Number</label>
                            <input type="tel" name="contact_number" value="<?= htmlspecialchars($user['phone']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Property Images</label>
                            <input type="file" name="property_images[]" multiple accept="image/*">
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Rental Listing</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
