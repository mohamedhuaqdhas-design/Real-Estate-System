<?php
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}

function ensure_logged_in(): void
{
    if (!current_user()) {
        redirect('login page.php');
    }
}

function ensure_admin(): void
{
    $user = current_user();
    if (!$user || $user['role'] !== 'admin') {
        redirect('login page.php');
    }
}

function get_setting(string $key, string $default = ''): string
{
    global $pdo;
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :key LIMIT 1');
    $stmt->execute([':key' => $key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row['setting_value'] ?? $default;
}

function set_setting(string $key, string $value): void
{
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:key, :value) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value');
    $stmt->execute([':key' => $key, ':value' => $value]);
}

function log_activity(string $action, ?string $details = null): void
{
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO admin_activity (action, details) VALUES (:action, :details)');
    $stmt->execute([
        ':action' => $action,
        ':details' => $details,
    ]);
}

function format_currency(float $value): string
{
    return 'LKR ' . number_format($value, 2);
}

function property_image_list(?string $imagePaths): array
{
    if (empty($imagePaths)) {
        return [];
    }

    $decoded = json_decode($imagePaths, true);
    return is_array($decoded) ? $decoded : [];
}

function asset(string $path): string
{
    return 'assets/' . ltrim($path, '/');
}

function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function slugify(string $value): string
{
    return strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', trim($value)));
}

function save_uploaded_files(array $files, string $folder): array
{
    if (!isset($files['name']) || !is_array($files['name'])) {
        return [];
    }

    $saved = [];
    $baseDir = __DIR__ . '/' . ltrim($folder, '/');
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0777, true);
    }

    foreach ($files['name'] as $index => $fileName) {
        if ($fileName === '') {
            continue;
        }

        $tmpName = $files['tmp_name'][$index];
        $error = $files['error'][$index];
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmpName)) {
            continue;
        }

        $safeName = time() . '_' . $index . '_' . preg_replace('/[^A-Za-z0-9_.-]/', '_', basename($fileName));
        $target = $baseDir . '/' . $safeName;

        if (move_uploaded_file($tmpName, $target)) {
            $saved[] = $folder . '/' . $safeName;
        }
    }

    return $saved;
}

function normalize_phone(string $phone): string
{
    return preg_replace('/[^0-9+]/', '', $phone);
}
