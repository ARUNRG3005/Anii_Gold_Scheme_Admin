<?php
/**
 * ANII Admin Dashboard — Helper Functions
 */

// ─── CSRF ─────────────────────────────────────────────────────────────────────

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Output / Sanitise ────────────────────────────────────────────────────────

function sanitize(string $value): string {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

// ─── JSON API Response ────────────────────────────────────────────────────────

function send_json(bool $success, string $message = '', $data = null, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ─── Formatting ───────────────────────────────────────────────────────────────

function format_currency(float $amount): string {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

function format_date(string $date, string $format = 'd M Y'): string {
    if (empty($date) || $date === '0000-00-00') return '—';
    try {
        return (new DateTime($date))->format($format);
    } catch (Exception) {
        return $date;
    }
}

function format_datetime(string $dt): string {
    return format_date($dt, 'd M Y, h:i A');
}

function time_ago(string $dt): string {
    try {
        $diff = (new DateTime())->diff(new DateTime($dt));
        if ($diff->days === 0)  return 'Today';
        if ($diff->days === 1)  return 'Yesterday';
        if ($diff->days < 7)   return $diff->days . ' days ago';
        if ($diff->days < 30)  return floor($diff->days / 7) . ' weeks ago';
        if ($diff->days < 365) return floor($diff->days / 30) . ' months ago';
        return floor($diff->days / 365) . ' years ago';
    } catch (Exception) {
        return $dt;
    }
}

// ─── Permission / RBAC ───────────────────────────────────────────────────────

function has_permission(string $required_role): bool {
    $hierarchy = ['support' => 1, 'manager' => 2, 'superadmin' => 3];
    $current   = $hierarchy[$_SESSION['admin_role'] ?? ''] ?? 0;
    $required  = $hierarchy[$required_role] ?? 99;
    return $current >= $required;
}

function require_permission(string $role): void {
    if (!has_permission($role)) {
        http_response_code(403);
        include ROOT_PATH . '/403.php';
        exit;
    }
}

// ─── Audit Log ────────────────────────────────────────────────────────────────

function log_audit(int $admin_id, string $action, string $module,
                   ?int $record_id = null, $old_value = null, $new_value = null): void {
    try {
        $pdo = get_pdo();
        $stmt = $pdo->prepare("
            INSERT INTO audit_log (admin_id, action, module, record_id, old_value, new_value, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $admin_id,
            $action,
            $module,
            $record_id,
            $old_value !== null ? json_encode($old_value) : null,
            $new_value !== null ? json_encode($new_value) : null,
            $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
        ]);
    } catch (Exception $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}

// ─── File Upload ──────────────────────────────────────────────────────────────

function secure_upload(array $file, array $allowed, string $subfolder = 'misc'): string {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Upload failed with error code: ' . $file['error']);
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new Exception('File exceeds 5 MB limit.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) {
        throw new Exception('File type not allowed.');
    }

    $ext_map  = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];
    $ext      = $ext_map[$mime] ?? 'bin';
    $uuid     = bin2hex(random_bytes(16));
    $filename = $uuid . '.' . $ext;

    $dest_dir = UPLOAD_PATH . $subfolder . DIRECTORY_SEPARATOR;
    if (!is_dir($dest_dir)) {
        mkdir($dest_dir, 0750, true);
    }

    if (!move_uploaded_file($file['tmp_name'], $dest_dir . $filename)) {
        throw new Exception('Could not move uploaded file.');
    }

    return $subfolder . '/' . $filename;
}

// ─── Pagination ───────────────────────────────────────────────────────────────

function paginate(int $total, int $per_page, int $current_page): array {
    $total_pages = (int)ceil($total / $per_page);
    return [
        'total'        => $total,
        'per_page'     => $per_page,
        'current_page' => $current_page,
        'total_pages'  => $total_pages,
        'offset'       => ($current_page - 1) * $per_page,
        'has_prev'     => $current_page > 1,
        'has_next'     => $current_page < $total_pages,
    ];
}

// ─── Status Badge ─────────────────────────────────────────────────────────────

function status_badge(string $status): string {
    $map = [
        'active'    => 'success',
        'paid'      => 'success',
        'verified'  => 'success',
        'completed' => 'info',
        'sent'      => 'info',
        'pending'   => 'warning',
        'paused'    => 'warning',
        'draft'     => 'secondary',
        'cancelled' => 'danger',
        'overdue'   => 'danger',
        'failed'    => 'danger',
        'rejected'  => 'danger',
        'inactive'  => 'secondary',
    ];
    $class = $map[strtolower($status)] ?? 'secondary';
    return '<span class="badge badge-' . $class . '">' . h(ucfirst($status)) . '</span>';
}

// ─── Setting Getter ───────────────────────────────────────────────────────────

function get_setting(string $key, string $default = ''): string {
    try {
        $pdo  = get_pdo();
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? ($row['setting_value'] ?? $default) : $default;
    } catch (Exception) {
        return $default;
    }
}

function get_ip_address(): string {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

