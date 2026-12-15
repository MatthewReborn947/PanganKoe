<?php
// Fungsi pembantu umum: escape, format, flash, CSRF, BMR.

/** Escape HTML untuk output. */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Format rupiah. */
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

/** URL absolut dalam aplikasi. */
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }

/** Redirect lalu berhenti. */
function redirect(string $path): never { header('Location: ' . url($path)); exit; }

/** Pesan satu kali tampil (flash) disimpan di session. */
function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Token CSRF untuk form POST. */
function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

/** Validasi token CSRF; hentikan bila tidak cocok. */
function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Permintaan tidak valid (CSRF).');
    }
}

/** BMR Mifflin-St Jeor. $gender: 'L' atau 'P'. */
function calc_bmr(string $gender, float $weight, float $height, int $age): float
{
    $base = 10 * $weight + 6.25 * $height - 5 * $age;
    return $gender === 'L' ? $base + 5 : $base - 161;
}

/** Kebutuhan kalori harian = BMR x faktor aktivitas. */
function calc_kcal(float $bmr, float $factor): int { return (int)round($bmr * $factor); }

/** Kategori budget (dari desain awal PanganKoe). */
function budget_label(int $b): string
{
    return $b < 500000 ? 'Sangat Hemat' : ($b <= 900000 ? 'Hemat' : ($b <= 1500000 ? 'Menengah' : 'Premium'));
}

/** Ambil int dari POST dengan batas; null jika tidak valid. */
function post_int(string $key, int $min, int $max): ?int
{
    $v = filter_var($_POST[$key] ?? '', FILTER_VALIDATE_INT);
    return ($v === false || $v < $min || $v > $max) ? null : $v;
}

/** Awal pekan (Senin) untuk meal plan. */
function week_start(): string { return date('Y-m-d', strtotime('monday this week')); }

/** Panjang string (karakter); tetap jalan bila ekstensi mbstring tidak aktif. */
function str_len(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s) : strlen(utf8_decode($s)); }
