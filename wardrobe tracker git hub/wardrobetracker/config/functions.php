<?php
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header("Location: /{$path}");
    exit;
}

function sanitize(string $value): string {
    return trim(strip_tags($value));
}

function validateRequired(array $fields, array $data): array {
    $errors = [];
    foreach ($fields as $field) {
        if (empty($data[$field])) {
            $errors[] = "Field <strong>{$field}</strong> wajib diisi.";
        }
    }
    return $errors;
}

function uploadPhoto(array $file, string $folder = 'clothes'): string|false {
    $allowed   = ['image/jpeg', 'image/png', 'image/webp'];
    $maxSize   = 2 * 1024 * 1024;
    $uploadDir = __DIR__ . "/../uploads/{$folder}/";

    if ($file['error'] !== UPLOAD_ERR_OK)  return false;
    if (!in_array($file['type'], $allowed)) return false;
    if ($file['size'] > $maxSize)           return false;

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed)) return false;

    $ext = match($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => ''
    };
    if (!$ext) return false;

    $filename = uniqid('img_', true) . '.' . $ext;
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    return move_uploaded_file($file['tmp_name'], $uploadDir . $filename)
        ? $filename
        : false;
}

function deletePhoto(string $filename, string $folder = 'clothes'): void {
    $path = __DIR__ . "/../uploads/{$folder}/{$filename}";
    if (file_exists($path)) unlink($path);
}

function flashAlert(): string {
    $flash = getFlash();
    if (!$flash) return '';
    $type = e($flash['type']);
    $msg  = $flash['message'];
    return "<div class=\"alert alert-{$type} alert-dismissible fade show\" role=\"alert\">
                {$msg}
                <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
            </div>";
}

function getCategories(): array {
    return getDB()->query("SELECT * FROM categories ORDER BY name")->fetchAll();
}

// ── CSRF ─────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals(csrfToken(), $token)) {
        http_response_code(403);
        die('Request tidak valid. Silakan refresh halaman dan coba lagi.');
    }
}

// ── Rate limiter login ────────────────────────────────────────
function checkLoginRateLimit(): bool {
    $max    = 5;
    $window = 300;
    $now    = time();

    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }

    $_SESSION['login_attempts'] = array_filter(
        $_SESSION['login_attempts'],
        fn($t) => ($now - $t) < $window
    );

    return count($_SESSION['login_attempts']) < $max;
}

function recordLoginAttempt(): void {
    $_SESSION['login_attempts'][] = time();
}

function resetLoginAttempts(): void {
    $_SESSION['login_attempts'] = [];
}

// ── Format tanggal Indonesia ──────────────────────────────────
function tglIndo(string $date): string {
    $bulan = [
        1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
        7=>'Jul',8=>'Agt',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'
    ];
    $ts = strtotime($date);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

// ── Pagination ────────────────────────────────────────────────
function paginate(PDO $db, string $sql, array $params, int $page, int $perPage = 10): array {
    $countSql = "SELECT COUNT(*) FROM ({$sql}) AS sub";
    $stmt     = $db->prepare($countSql);
    $stmt->execute($params);
    $total    = (int)$stmt->fetchColumn();
    $pages    = max(1, (int)ceil($total / $perPage));
    $page     = max(1, min($page, $pages));
    $offset   = ($page - 1) * $perPage;

    $stmt = $db->prepare("{$sql} LIMIT {$perPage} OFFSET {$offset}");
    $stmt->execute($params);
    $data = $stmt->fetchAll();

    return compact('data', 'total', 'pages', 'page', 'perPage');
}

function paginationLinks(int $page, int $pages, string $baseUrl): string {
    if ($pages <= 1) return '';
    $html = '<nav><ul class="pagination pagination-sm mb-0">';

    $html .= sprintf(
        '<li class="page-item %s"><a class="page-link" href="%s">‹</a></li>',
        $page <= 1 ? 'disabled' : '',
        $baseUrl . '&page=' . ($page - 1)
    );

    for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++) {
        $html .= sprintf(
            '<li class="page-item %s"><a class="page-link" href="%s">%d</a></li>',
            $i === $page ? 'active' : '',
            $baseUrl . '&page=' . $i,
            $i
        );
    }

    $html .= sprintf(
        '<li class="page-item %s"><a class="page-link" href="%s">›</a></li>',
        $page >= $pages ? 'disabled' : '',
        $baseUrl . '&page=' . ($page + 1)
    );

    return $html . '</ul></nav>';
}