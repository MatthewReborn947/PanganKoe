<?php
// Session, login state, dan penjaga akses berdasarkan role.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

/** Data user yang sedang login (dibaca ulang dari DB agar role selalu terkini). */
function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = isset($_SESSION['uid']) ? db_one('SELECT id,name,email,role FROM users WHERE id=?', 'i', [$_SESSION['uid']]) : null;
    }
    return $u;
}

/** Wajib login. */
function require_login(): array
{
    $u = current_user();
    if (!$u) { redirect('login.php'); }
    return $u;
}

/** Wajib admin. */
function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Akses ditolak.'); }
    return $u;
}

/** Tamu saja (halaman login/register); user yang login diarahkan ke dashboard. */
function require_guest(): void { if (current_user()) { redirect('dashboard.php'); } }
