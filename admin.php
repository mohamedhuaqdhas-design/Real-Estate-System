<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

$user = current_user();
if (!$user || ($user['role'] ?? 'user') !== 'admin') {
    header('Location: admin-login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_fee') {
        $fee = (float)($_POST['seller_registration_fee'] ?? 0);
        if ($fee > 0) {
            set_setting('seller_registration_fee', (string)$fee);
            log_activity('fee_updated', 'Admin set seller registration fee to ' . $fee);
        }
    }
    if ($action === 'approve_property') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE properties SET status = :status WHERE id = :id')->execute([':status' => 'approved', ':id' => $id]);
        log_activity('property_approved', 'Property ID ' . $id . ' approved by admin');
    }
    if ($action === 'reject_property') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE properties SET status = :status WHERE id = :id')->execute([':status' => 'rejected', ':id' => $id]);
        log_activity('property_rejected', 'Property ID ' . $id . ' rejected by admin');
    }
    if ($action === 'delete_property') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM properties WHERE id = :id')->execute([':id' => $id]);
        log_activity('property_deleted', 'Property ID ' . $id . ' deleted by admin');
    }
    if ($action === 'approve_rental') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE rental_properties SET status = :status WHERE id = :id')->execute([':status' => 'approved', ':id' => $id]);
        log_activity('rental_approved', 'Rental property ID ' . $id . ' approved by admin');
    }
    if ($action === 'reject_rental') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE rental_properties SET status = :status WHERE id = :id')->execute([':status' => 'rejected', ':id' => $id]);
        log_activity('rental_rejected', 'Rental property ID ' . $id . ' rejected by admin');
    }
    if ($action === 'delete_rental') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM rental_properties WHERE id = :id')->execute([':id' => $id]);
        log_activity('rental_deleted', 'Rental property ID ' . $id . ' deleted by admin');
    }
    header('Location: admin.php');
    exit;
}

$stats = [
    'users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
    'sellers' => (int)$pdo->query('SELECT COUNT(*) FROM seller_registrations')->fetchColumn(),
    'properties' => (int)$pdo->query('SELECT COUNT(*) FROM properties')->fetchColumn(),
    'rentals' => (int)$pdo->query('SELECT COUNT(*) FROM rental_properties')->fetchColumn(),
    'payments' => (int)$pdo->query('SELECT COUNT(*) FROM payments')->fetchColumn(),
    'fee' => (float)get_setting('seller_registration_fee', '2000'),
];
$users = $pdo->query('SELECT * FROM users ORDER BY created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
$sellers = $pdo->query('SELECT sr.*, u.full_name, u.email, p.status AS payment_status FROM seller_registrations sr LEFT JOIN users u ON u.id = sr.user_id LEFT JOIN payments p ON p.id = sr.payment_id ORDER BY sr.created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
$properties = $pdo->query('SELECT p.*, u.full_name AS owner_name FROM properties p LEFT JOIN users u ON u.id = p.seller_id ORDER BY p.created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
$rentals = $pdo->query('SELECT r.*, u.full_name AS owner_name FROM rental_properties r LEFT JOIN users u ON u.id = r.owner_id ORDER BY r.created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
$payments = $pdo->query('SELECT p.*, u.full_name FROM payments p LEFT JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
$activity = $pdo->query('SELECT * FROM admin_activity ORDER BY created_at DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | ChoiseHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/header.php'; ?>
<main class="container admin-grid">
    <aside class="admin-sidebar">
        <h3>ChoiseHome Admin</h3>
        <a href="#overview">Overview</a>
        <a href="#users">Users</a>
        <a href="#sellers">Sellers</a>
        <a href="#properties">Properties</a>
        <a href="#rentals">Rentals</a>
        <a href="#payments">Payments</a>
        <a href="#activity">Activity</a>
        <a href="logout.php">Logout</a>
    </aside>

    <div class="admin-content">
        <section id="overview">
            <div class="section-header">
                <div>
                    <span class="kicker">Dashboard</span>
                    <h2>Overview</h2>
                </div>
            </div>
            <div class="stat-boxes">
                <div class="stat-box"><div class="stat-number"><?= $stats['users'] ?></div><div>Users</div></div>
                <div class="stat-box"><div class="stat-number"><?= $stats['sellers'] ?></div><div>Sellers</div></div>
                <div class="stat-box"><div class="stat-number"><?= $stats['properties'] ?></div><div>Properties</div></div>
                <div class="stat-box"><div class="stat-number"><?= $stats['rentals'] ?></div><div>Rentals</div></div>
            </div>
        </section>

        <section class="auth-card">
            <h3>Seller registration fee</h3>
            <form method="post" class="auth-form" style="max-width: 320px;">
                <input type="hidden" name="action" value="update_fee">
                <div class="form-group">
                    <label>Fee (LKR)</label>
                    <input type="number" name="seller_registration_fee" value="<?= htmlspecialchars((string)$stats['fee']) ?>" min="1" step="0.01">
                </div>
                <button type="submit" class="btn btn-primary">Update Fee</button>
            </form>
        </section>

        <section id="users" class="auth-card">
            <h3>Registered users</h3>
            <table class="minimal-table">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th></tr></thead>
                <tbody>
                    <?php foreach ($users as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['full_name']) ?></td>
                            <td><?= htmlspecialchars($row['email']) ?></td>
                            <td><?= htmlspecialchars($row['phone']) ?></td>
                            <td><?= htmlspecialchars($row['role']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="sellers" class="auth-card">
            <h3>Seller registrations</h3>
            <table class="minimal-table">
                <thead><tr><th>Seller</th><th>Fee</th><th>Payment</th></tr></thead>
                <tbody>
                    <?php foreach ($sellers as $seller): ?>
                        <tr>
                            <td><?= htmlspecialchars($seller['full_name'] ?? 'Unknown') ?></td>
                            <td><?= htmlspecialchars(format_currency((float)$seller['registration_fee'])) ?></td>
                            <td><?= htmlspecialchars($seller['payment_status'] ?? 'pending') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="properties" class="auth-card">
            <h3>Property listings</h3>
            <table class="minimal-table">
                <thead><tr><th>Owner</th><th>Type</th><th>Location</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($properties as $property): ?>
                        <tr>
                            <td><?= htmlspecialchars($property['owner_name']) ?></td>
                            <td><?= htmlspecialchars($property['property_type']) ?></td>
                            <td><?= htmlspecialchars($property['location']) ?></td>
                            <td><?= htmlspecialchars($property['status']) ?></td>
                            <td>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="action" value="approve_property">
                                    <input type="hidden" name="id" value="<?= (int)$property['id'] ?>">
                                    <button class="btn btn-secondary" type="submit">Approve</button>
                                </form>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="action" value="reject_property">
                                    <input type="hidden" name="id" value="<?= (int)$property['id'] ?>">
                                    <button class="btn btn-danger" type="submit">Reject</button>
                                </form>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="action" value="delete_property">
                                    <input type="hidden" name="id" value="<?= (int)$property['id'] ?>">
                                    <button class="btn btn-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="rentals" class="auth-card">
            <h3>Rental listings</h3>
            <table class="minimal-table">
                <thead><tr><th>Owner</th><th>Type</th><th>Location</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($rentals as $rental): ?>
                        <tr>
                            <td><?= htmlspecialchars($rental['owner_name']) ?></td>
                            <td><?= htmlspecialchars($rental['property_type']) ?></td>
                            <td><?= htmlspecialchars($rental['location']) ?></td>
                            <td><?= htmlspecialchars($rental['status']) ?></td>
                            <td>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="action" value="approve_rental">
                                    <input type="hidden" name="id" value="<?= (int)$rental['id'] ?>">
                                    <button class="btn btn-secondary" type="submit">Approve</button>
                                </form>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="action" value="reject_rental">
                                    <input type="hidden" name="id" value="<?= (int)$rental['id'] ?>">
                                    <button class="btn btn-danger" type="submit">Reject</button>
                                </form>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="action" value="delete_rental">
                                    <input type="hidden" name="id" value="<?= (int)$rental['id'] ?>">
                                    <button class="btn btn-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="payments" class="auth-card">
            <h3>Payment records</h3>
            <table class="minimal-table">
                <thead><tr><th>User</th><th>Type</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td><?= htmlspecialchars($payment['full_name']) ?></td>
                            <td><?= htmlspecialchars($payment['type']) ?></td>
                            <td><?= htmlspecialchars(format_currency((float)$payment['amount'])) ?></td>
                            <td><?= htmlspecialchars($payment['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <section id="activity" class="auth-card">
            <h3>Website activity</h3>
            <table class="minimal-table">
                <thead><tr><th>Action</th><th>Details</th><th>Time</th></tr></thead>
                <tbody>
                    <?php foreach ($activity as $entry): ?>
                        <tr>
                            <td><?= htmlspecialchars($entry['action']) ?></td>
                            <td><?= htmlspecialchars($entry['details'] ?? '') ?></td>
                            <td><?= htmlspecialchars($entry['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </div>
</main>
<?php require __DIR__ . '/partials/footer.php'; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
