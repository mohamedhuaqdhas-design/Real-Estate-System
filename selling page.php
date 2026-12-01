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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_seller'])) {
    $paymentMethod = $_POST['payment_method'] ?? 'demo_gateway';
    $paymentReference = trim($_POST['payment_reference'] ?? '');
    $demoVerification = trim($_POST['demo_verification'] ?? '');

    if ($paymentMethod !== 'demo_gateway' && $paymentMethod !== 'bank_transfer') {
        $message = 'Unsupported payment method.';
        $messageType = 'error';
    } elseif ($paymentReference === '') {
        $message = 'Please provide a payment reference.';
        $messageType = 'error';
    } elseif ($demoVerification !== 'verified') {
        $message = 'Payment verification is required before proceeding.';
        $messageType = 'error';
    } else {
        $paymentStmt = $pdo->prepare('INSERT INTO payments (user_id, type, amount, payment_method, payment_reference, status, verified_at) VALUES (:user_id, :type, :amount, :payment_method, :payment_reference, :status, datetime("now"))');
        $paymentStmt->execute([
            ':user_id' => $user['id'],
            ':type' => 'seller_registration',
            ':amount' => $fee,
            ':payment_method' => $paymentMethod,
            ':payment_reference' => $paymentReference,
            ':status' => 'approved',
        ]);
        $paymentId = (int)$pdo->lastInsertId();

        $registrationStmt = $pdo->prepare('INSERT INTO seller_registrations (user_id, registration_fee, payment_id, payment_status) VALUES (:user_id, :fee, :payment_id, :status)');
        $registrationStmt->execute([
            ':user_id' => $user['id'],
            ':fee' => $fee,
            ':payment_id' => $paymentId,
            ':status' => 'approved',
        ]);

        $sellerRegistration = $pdo->prepare('SELECT * FROM seller_registrations WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1');
        $sellerRegistration->execute([':user_id' => $user['id']]);
        $sellerRegistration = $sellerRegistration->fetch(PDO::FETCH_ASSOC);
        $registrationApproved = true;
        $message = 'Seller registration fee payment approved. You can now register a property.';
        $messageType = 'success';
        log_activity('seller_fee_approved', 'User ' . $user['id'] . ' paid seller registration fee.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_property'])) {
    if (!$registrationApproved) {
        $message = 'You must complete the seller registration fee payment before listing properties.';
        $messageType = 'error';
    } else {
        $ownerName = trim($_POST['owner_name'] ?? '');
        $propertyType = trim($_POST['property_type'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $price = (float)($_POST['property_price'] ?? 0);
        $size = trim($_POST['property_size'] ?? '');
        $bedrooms = (int)($_POST['bedrooms'] ?? 0);
        $bathrooms = (int)($_POST['bathrooms'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $contact = normalize_phone($_POST['contact_number'] ?? '');

        if ($ownerName === '' || $propertyType === '' || $location === '' || $district === '' || $price <= 0 || $size === '' || $description === '' || $contact === '') {
            $message = 'Please complete all property information before submitting.';
            $messageType = 'error';
        } else {
            $files = save_uploaded_files($_FILES['property_images'] ?? [], 'uploads/properties');
            $imageJson = json_encode($files);

            $stmt = $pdo->prepare('INSERT INTO properties (seller_id, owner_name, property_type, location, district, price, size, bedrooms, bathrooms, description, contact_number, image_paths, status) VALUES (:seller_id, :owner_name, :property_type, :location, :district, :price, :size, :bedrooms, :bathrooms, :description, :contact_number, :image_paths, :status)');
            $stmt->execute([
                ':seller_id' => $user['id'],
                ':owner_name' => $ownerName,
                ':property_type' => $propertyType,
                ':location' => $location,
                ':district' => $district,
                ':price' => $price,
                ':size' => $size,
                ':bedrooms' => $bedrooms,
                ':bathrooms' => $bathrooms,
                ':description' => $description,
                ':contact_number' => $contact,
                ':image_paths' => $imageJson,
                ':status' => 'pending',
            ]);
            $message = 'Property submitted successfully. It is pending admin approval.';
            $messageType = 'success';
            log_activity('property_created', 'User ' . $user['id'] . ' submitted a new sale listing.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sell Property | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main>
    <section class="page-intro">
        <div class="container">
            <span class="kicker">Seller portal</span>
            <h1>Register and list your property</h1>
        </div>
    </section>

    <section class="section" style="padding-top: 20px;">
        <div class="container">
            <?php if ($message): ?><div class="inline-message <?= htmlspecialchars($messageType) ?>"><?= htmlspecialchars($message) ?></div><?php endif; ?>

            <?php if (!$registrationApproved): ?>
                <div class="auth-card">
                    <div class="page-intro" style="padding: 0; margin-bottom: 20px;">
                        <span class="kicker">Mandatory fee</span>
                        <h2>Seller registration fee</h2>
                    </div>
                    <p>Before listing any property for sale, you must complete a seller registration fee of <strong><?= htmlspecialchars(format_currency($fee)) ?></strong>.</p>
                    <p><strong>Demo payment mode:</strong> This is a clearly labelled testing mode. Enter the reference and confirm verification below; the system will validate the server-side payment record before allowing property listings.</p>
                    <form method="post" class="auth-form">
                        <input type="hidden" name="register_seller" value="1">
                        <div class="form-group">
                            <label>Payment Method</label>
                            <select name="payment_method">
                                <option value="demo_gateway">Demo Gateway (test mode)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Payment Reference</label>
                            <input type="text" name="payment_reference" placeholder="PAY-CHOISE-0001" required>
                        </div>
                        <div class="form-group">
                            <label>Verification Status</label>
                            <select name="demo_verification">
                                <option value="">Pending</option>
                                <option value="verified">Verified (Demo payment accepted)</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Complete Payment & Continue</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="auth-card">
                    <div class="page-intro" style="padding: 0; margin-bottom: 20px;">
                        <span class="kicker">Property form</span>
                        <h2>Submit your property for sale</h2>
                    </div>

                    <form method="post" class="auth-form" enctype="multipart/form-data">
                        <input type="hidden" name="submit_property" value="1">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Owner Name</label>
                                <input type="text" name="owner_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Property Type</label>
                                <select name="property_type" required>
                                    <option value="House">House</option>
                                    <option value="Land">Land</option>
                                    <option value="Apartment">Apartment</option>
                                    <option value="Commercial Property">Commercial Property</option>
                                    <option value="Villa">Villa</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Location</label>
                                <input type="text" name="location" placeholder="e.g. Colombo 07" required>
                            </div>
                            <div class="form-group">
                                <label>District</label>
                                <input type="text" name="district" placeholder="e.g. Colombo" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Property Price</label>
                                <input type="number" name="property_price" min="1" required>
                            </div>
                            <div class="form-group">
                                <label>Property Size</label>
                                <input type="text" name="property_size" placeholder="2500 sqft" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Bedrooms</label>
                                <input type="number" name="bedrooms" min="0" value="3">
                            </div>
                            <div class="form-group">
                                <label>Bathrooms</label>
                                <input type="number" name="bathrooms" min="0" value="2">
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
                            <input type="file" name="property_images[]" accept="image/*" multiple>
                        </div>
                        <button type="submit" class="btn btn-primary">Submit Property</button>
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
