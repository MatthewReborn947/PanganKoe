<?php
// Konfigurasi global PanganKoe (satu sumber untuk seluruh anggota tim).
date_default_timezone_set('Asia/Jakarta');

// Koneksi database (default XAMPP).
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'pangankoe';

// Aturan bisnis.
const BUDGET_MIN = 300000;      // validasi budget minimum (Rp)
const BUDGET_MAX = 2000000;     // validasi budget maksimum (Rp)
const BUDGET_DEFAULT = 750000;
const CHAT_DAILY_QUOTA = 10;    // kuota chat AI per user per hari
const DEFAULT_KCAL = 2000;      // target kalori bila belum ada anggota keluarga

// API AI (Gemini). Kosongkan kunci => chat memakai jawaban lokal (fallback).
// Cara termudah di XAMPP: salin includes/config.local.example.php menjadi includes/config.local.php
// lalu isi API key di sana (file itu tidak ikut di-commit). Alternatif: variabel lingkungan GEMINI_API_KEY.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
} elseif (is_file(__DIR__ . '/config.local.example.php')) {
    require __DIR__ . '/config.local.example.php';
}
defined('GEMINI_API_KEY') || define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
defined('GEMINI_MODEL') || define('GEMINI_MODEL', getenv('GEMINI_MODEL') ?: 'gemini-3.1-flash-lite');

// BASE_URL otomatis (mis. "/pangankoe" di XAMPP, "" bila root server).
$root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
define('BASE_URL', ($doc !== '' && strpos($root, $doc) === 0) ? rtrim(substr($root, strlen($doc)), '/') : '');

// Daftar tetap (dipakai form, validasi, dan seed database).
const DIETS = ['umum' => 'Umum', 'halal' => 'Halal', 'vegetarian' => 'Vegetarian', 'vegan' => 'Vegan'];
const ALLERGENS = ['kacang' => 'Kacang', 'telur' => 'Telur', 'ikan' => 'Ikan', 'udang' => 'Udang',
                   'susu' => 'Susu', 'gluten' => 'Gluten', 'kedelai' => 'Kedelai'];
const MEAL_TYPES = ['breakfast' => 'Sarapan', 'lunch' => 'Makan Siang', 'dinner' => 'Makan Malam', 'snack' => 'Camilan'];
const ACTIVITY = ['1.2' => 'Sangat jarang beraktivitas', '1.375' => 'Aktivitas ringan',
                  '1.55' => 'Aktivitas sedang', '1.725' => 'Sangat aktif'];
