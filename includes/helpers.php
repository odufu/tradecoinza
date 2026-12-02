<?php
declare(strict_types=1);

/**
 * Escapes HTML entities safely for output.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Builds an application-relative URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    if (BASE_URL === '') {
        return '/' . $clean;
    }
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}

/**
 * Resolves an asset or upload path cleanly for <img src>.
 */
function asset_url(string $path): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return url($path);
}

/**
 * Redirects to a relative app path and exits.
 */
function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

/**
 * Formats USD currency values cleanly.
 */
function money(float|int|string $amount, int $decimals = 2): string
{
    $num = (float)$amount;
    $sign = $num < 0 ? '-' : '';
    return $sign . '$' . number_format(abs($num), $decimals);
}

/**
 * Formats percentage values with optional sign.
 */
function pct(float|int|string $value, bool $signed = false): string
{
    $num = (float)$value;
    $prefix = ($signed && $num > 0) ? '+' : '';
    return $prefix . number_format($num, 2) . '%';
}

/**
 * Generates or returns the session CSRF token.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Renders a hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifies the submitted CSRF token.
 */
function verify_csrf(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }
    return hash_equals(csrf_token(), $submitted);
}

/**
 * Requires a valid CSRF token on POST requests, or aborts with flash/JSON error.
 */
function require_csrf(bool $json = false): void
{
    if (!verify_csrf()) {
        if ($json) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.']);
            exit;
        }
        flash('error', 'Security verification failed. Please try again.');
        redirect($_SERVER['REQUEST_URI'] ?? 'index.php');
    }
}

/**
 * Sets or consumes flash alerts in session.
 */
function flash(string $type, ?string $message = null): ?string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if ($message !== null) {
        $_SESSION['flash'][$type] = $message;
        return null;
    }
    $val = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $val;
}

/**
 * Reads all pending flash messages and clears them.
 */
function consume_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Generates a unique short transaction reference code.
 */
function ref_code(string $prefix = 'CNZ'): string
{
    return strtoupper($prefix) . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Validates and saves an uploaded image safely into /uploads/<subdir>.
 * Returns relative path like 'uploads/landing/xyz.png' or null on failure.
 */
function save_uploaded_image(array $file, string $subdir, string &$error = '', bool $allowPdf = false): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'File upload failed or no file was selected.';
        return null;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        $error = 'File exceeds 5MB maximum limit.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';

    $allowed = [
        'image/jpeg'    => 'jpg',
        'image/png'     => 'png',
        'image/webp'    => 'webp',
        'image/svg+xml' => 'svg',
    ];
    if ($allowPdf) {
        $allowed['application/pdf'] = 'pdf';
    }

    if (!isset($allowed[$mime])) {
        $error = 'Unsupported file type. Allowed: JPG, PNG, WEBP, SVG' . ($allowPdf ? ', PDF' : '') . '.';
        return null;
    }

    $ext = $allowed[$mime];
    $safeDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subdir);
    $targetDir = UPLOAD_PATH . DIRECTORY_SEPARATOR . $safeDir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
        $error = 'Unable to create upload folder.';
        return null;
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $ext;
    $destination = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $error = 'Could not save uploaded file.';
        return null;
    }

    return 'uploads/' . $safeDir . '/' . $filename;
}

/**
 * Returns user initials (e.g. "Joel Odufu" -> "JO").
 */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    if (count($parts) === 0) {
        return 'CZ';
    }
    if (count($parts) === 1) {
        return strtoupper(mb_substr($parts[0], 0, 2));
    }
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
}

/**
 * Loads landing settings as an associative key => value array.
 */
function get_landing_settings(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT setting_key, setting_value FROM landing_settings');
    $out = [];
    foreach ($stmt->fetchAll() as $row) {
        $out[$row['setting_key']] = $row['setting_value'];
    }
    return $out;
}

/**
 * Renders the dual-theme transparent Coinza logo inheriting host background color.
 */
function brand_logo_html(string $siteName = 'Coinza', string $height = '38px'): string
{
    $darkSrc = url('assets/branding/dark%20mode%20logo.png');
    $lightSrc = url('assets/branding/light%20mode%20logo.png');
    $style = 'height:' . e($height) . ';width:auto;object-fit:contain;';

    return '<span class="brand-logo-wrap">'
        . '<img src="' . e($darkSrc) . '" alt="' . e($siteName) . '" class="brand-logo-img logo-for-dark" style="' . $style . '">'
        . '<img src="' . e($lightSrc) . '" alt="' . e($siteName) . '" class="brand-logo-img logo-for-light" style="' . $style . '">'
        . '</span>';
}

/**
 * Renders user avatar (uploaded profile image or initials circle) with optional online dot.
 */
function user_avatar_html(array $user, string $extraClass = '', bool $showOnline = false): string
{
    $name = (string)($user['full_name'] ?? 'Coinza User');
    $avatarPath = trim((string)($user['avatar_path'] ?? ''));
    $inner = $avatarPath !== ''
        ? '<img src="' . e(asset_url($avatarPath)) . '" alt="' . e($name) . '" class="avatar-img">'
        : e(initials($name));
    $dot = $showOnline ? '<span class="online-dot"></span>' : '';

    return '<span class="avatar-wrap ' . e($extraClass) . '">'
        . '<span class="avatar-circle ' . e($extraClass) . '" style="margin:0;">' . $inner . '</span>'
        . $dot
        . '</span>';
}

/**
 * Generates a unique 10-digit numeric tracking number.
 */
function generate_tracking_number(string $prefixDigit = '1'): string
{
    return $prefixDigit . str_pad((string)random_int(0, 999999999), 9, '0', STR_PAD_LEFT);
}

/**
 * Renders a crisp deterministic barcode SVG for a tracking number.
 */
function render_barcode_svg(string $code): string
{
    $digits = preg_replace('/[^0-9A-Za-z]/', '', $code) ?: '1352980860';
    $x = 6;
    $bars = '';
    $len = strlen($digits);
    for ($i = 0; $i < $len; $i++) {
        $ord = ord($digits[$i]);
        for ($b = 0; $b < 4; $b++) {
            $w = (($ord + $b * 3) % 3) + 1;
            if (($b % 2) === 0) {
                $bars .= '<rect x="' . $x . '" y="4" width="' . $w . '" height="54" fill="currentColor"/>';
            }
            $x += $w + 2;
        }
        $x += 2;
    }
    $totalW = max(180, $x + 6);
    return '<svg viewBox="0 0 ' . $totalW . ' 62" style="width:100%;max-width:260px;height:62px;display:block;margin:0 auto;" aria-label="Barcode ' . e($code) . '">' . $bars . '</svg>';
}

/**
 * Renders a 4-stage horizontal progress stepper matching the tracking design.
 */
function render_tracking_stepper(int $currentStep, array $labels, string $status = 'pending'): string
{
    $isRejected = ($status === 'rejected' || $status === 'cancelled');
    $html = '<div class="tracking-stepper">';
    foreach ($labels as $idx => $label) {
        $stepNum = $idx + 1;
        $done = !$isRejected && ($stepNum <= $currentStep);
        $isFinal = ($stepNum === count($labels));
        $cls = $isRejected && $stepNum === $currentStep ? 'rejected' : ($done ? 'done' : '');

        if ($idx > 0) {
            $lineDone = !$isRejected && ($stepNum <= $currentStep);
            $html .= '<div class="ts-line ' . ($lineDone ? 'done' : '') . '"></div>';
        }
        $dotInner = ($done && $isFinal) ? '&#10003;' : (($isRejected && $stepNum === $currentStep) ? '&times;' : '');
        $html .= '<div class="ts-node ' . $cls . '">'
            . '<span class="ts-dot">' . $dotInner . '</span>'
            . '<span class="ts-label">' . e($label) . '</span>'
            . '</div>';
    }
    $html .= '</div>';
    return $html;
}
