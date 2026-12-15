<?php
// D: klien API AI (Gemini) via cURL dengan dukungan API key kustom (BYOK), riwayat percakapan,
// pengujian koneksi, dan jawaban lokal bila kunci API belum diisi.

const AI_MODELS = [
    'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite (Rekomendasi)',
    'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite',
    'gemini-3.8-flash'      => 'Gemini 3.8 Flash',
];

// Model lama / alias yang tidak dipakai.
const AI_RETIRED_MODELS = [
    'gemini-1.5-flash', 'gemini-1.5-flash-8b', 'gemini-1.5-pro',
    'gemini-2.0-flash', 'gemini-2.0-flash-001', 'gemini-2.0-flash-lite', 'gemini-2.0-flash-lite-001',
    'gemini-3-latest', 'gemini-flash-latest',
];

const AI_DEFAULT_MODEL = 'gemini-3.1-flash-lite';

/**
 * Ekstrak API key (dan opsional nama model) dari input mentah atau perintah cURL Gemini.
 * Contoh cURL: curl "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent" -H 'X-goog-api-key: ...'
 */
function ai_parse_key_input(string $raw): array
{
    $text = trim($raw);
    if ($text === '') return ['key' => '', 'model' => null];

    $key = $text;
    $model = null;

    // Jika user menempelkan perintah cURL, ambil nilai header X-goog-api-key & model dari URL.
    if (preg_match('/x-goog-api-key\s*:\s*([^\s\'"\\\\]+)/i', $text, $m)) {
        $key = trim($m[1]);
    }
    elseif (preg_match('/[?&]key=([^&\s\'"]+)/i', $text, $m)) {   // format lama: ...:generateContent?key=API_KEY
        $key = trim($m[1]);
    }
    if (preg_match('#/models/([a-zA-Z0-9._-]+):generateContent#i', $text, $m)) {
        $model = trim($m[1]);
    }

    return ['key' => ai_clean_key($key), 'model' => $model];
}

/** Pilih model valid; model lama yang sudah dimatikan diganti ke default. */
function ai_resolve_model(?string $model): string
{
    $m = trim((string)$model);
    if ($m !== '' && !in_array($m, AI_RETIRED_MODELS, true) && preg_match('/^[a-zA-Z0-9._-]{3,64}$/', $m)) {
        return $m;
    }
    $cfg = defined('GEMINI_MODEL') ? trim((string)GEMINI_MODEL) : '';
    return ($cfg !== '' && !in_array($cfg, AI_RETIRED_MODELS, true)) ? $cfg : AI_DEFAULT_MODEL;
}

/**
 * Bersihkan API key dari spasi/kutip/baris baru bekas copy-paste.
 * Key Gemini tidak pernah mengandung spasi, jadi aman dibuang semua.
 */
function ai_clean_key(string $key): string
{
    return preg_replace('/[\s"\']+/', '', $key) ?? '';
}

/** Path bundel sertifikat CA untuk cURL, atau null bila php.ini sudah mengaturnya sendiri. */
function ai_ca_bundle(): ?string
{
    if ((string)ini_get('curl.cainfo') !== '' || (string)ini_get('openssl.cafile') !== '') {
        return null;
    }
    $file = __DIR__ . '/cacert.pem';
    return is_file($file) ? $file : null;
}

/** Ambil teks jawaban dari respons Gemini. Mengembalikan [teks|null, pesan_error|null]. */
function ai_extract_text(array $json): array
{
    $cand = $json['candidates'][0] ?? null;
    $text = '';
    foreach (($cand['content']['parts'] ?? []) as $part) {
        if (isset($part['text']) && empty($part['thought'])) {
            $text .= $part['text'];
        }
    }
    if (trim($text) !== '') {
        return [trim($text), null];
    }
    $reason = (string)($cand['finishReason'] ?? '');
    if (!empty($json['promptFeedback']['blockReason']) || in_array($reason, ['SAFETY', 'PROHIBITED_CONTENT', 'BLOCKLIST'], true)) {
        return [null, 'Pertanyaan diblokir oleh filter keamanan Gemini. Coba ubah kalimatnya.'];
    }
    if ($reason === 'MAX_TOKENS') {
        return [null, 'Jawaban AI terpotong sebelum selesai. Coba pertanyaan yang lebih singkat.'];
    }
    return [null, 'AI tidak mengembalikan jawaban teks.'];
}

/**
 * Panggil Gemini API dengan dukungan API key kustom & konteks multi-turn.
 * Mengembalikan ['ok' => bool, 'text' => ?string, 'error' => ?string, 'http_code' => int].
 */
function ai_ask_detailed(string $message, string $system, ?string $apiKey = null, ?string $model = null, array $history = []): array
{
    $parsed = ai_parse_key_input((string)$apiKey);
    $key = $parsed['key'];
    if ($key === '' && defined('GEMINI_API_KEY')) {
        $key = trim((string)GEMINI_API_KEY);
    }
    if ($key === '') {
        return ['ok' => false, 'text' => null, 'error' => 'API Key belum diisi.', 'http_code' => 0];
    }

    $useModel = ai_resolve_model($parsed['model'] ?: $model);
    $base = defined('GEMINI_API_BASE') ? GEMINI_API_BASE : 'https://generativelanguage.googleapis.com/v1beta/models/';
    $url = $base . rawurlencode($useModel) . ':generateContent';

    $contents = [];
    // Ambil maksimal 6 pasang riwayat terakhir agar hemat token namun tetap kontekstual.
    foreach (array_slice($history, -6) as $turn) {
        if (!empty($turn['message'])) {
            $contents[] = ['role' => 'user', 'parts' => [['text' => (string)$turn['message']]]];
        }
        if (!empty($turn['reply'])) {
            $contents[] = ['role' => 'model', 'parts' => [['text' => (string)$turn['reply']]]];
        }
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

    $body = json_encode([
        'systemInstruction' => ['parts' => [['text' => $system]]],
        'contents' => $contents,
        // Tanpa 'temperature' (deprecated di Gemini 3.x). Token "thinking" ikut dihitung ke batas
        // maxOutputTokens, jadi batas dibuat longgar agar jawaban tidak kosong/terpotong.
        'generationConfig' => ['maxOutputTokens' => 4096],
    ], JSON_UNESCAPED_UNICODE);

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'text' => null, 'error' => 'Ekstensi PHP cURL belum aktif di server.', 'http_code' => 0];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-goog-api-key: ' . $key],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_CONNECTTIMEOUT => 10,
    ]);
    // XAMPP/Windows sering tidak punya bundel CA di php.ini -> "SSL certificate problem". Pakai bundel bawaan proyek.
    if ($ca = ai_ca_bundle()) {
        curl_setopt($ch, CURLOPT_CAINFO, $ca);
    }
    $raw = curl_exec($ch);
    $curlErr = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'text' => null, 'error' => 'Gagal menghubungi server Gemini (' . ($curlErr ?: 'timeout') . '). Periksa koneksi internet server.', 'http_code' => 0];
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) {
        $json = [];
    }
    if ($code !== 200) {
        $apiMsg = (string)($json['error']['message'] ?? '');
        $keyBad = stripos($apiMsg, 'api key') !== false || stripos($apiMsg, 'API_KEY') !== false;
        $hint = match (true) {
            $keyBad && in_array($code, [400, 401, 403], true) => 'API Key tidak valid atau sudah dicabut. Buat key baru di aistudio.google.com/apikey.',
            $code === 401 || $code === 403 => 'API Key ditolak (tidak punya izin untuk model ini, atau key dibatasi). Coba model lain atau buat key baru.',
            $code === 404 => 'Model "' . $useModel . '" tidak tersedia untuk API Key ini. Pilih "Gemini Flash Latest".',
            $code === 429 => 'Kuota/rate limit API Key tercapai. Tunggu sebentar lalu coba lagi.',
            $code === 503 => 'Server Gemini sedang sibuk. Coba lagi beberapa saat.',
            default => 'Server AI mengembalikan error (HTTP ' . $code . ').',
        };
        // Sertakan detail asli dari Google agar penyebab sebenarnya terlihat (kecuali masalah key).
        if ($apiMsg !== '' && !$keyBad) {
            $hint .= ' Detail: ' . substr($apiMsg, 0, 160);
        }
        return ['ok' => false, 'text' => null, 'error' => $hint, 'http_code' => $code];
    }

    [$text, $extractErr] = ai_extract_text($json);
    if ($text === null) {
        return ['ok' => false, 'text' => null, 'error' => $extractErr, 'http_code' => $code];
    }
    return ['ok' => true, 'text' => $text, 'error' => null, 'http_code' => $code];
}

/** Panggil Gemini (kompatibel dengan pemanggilan lama). Mengembalikan teks atau null bila gagal. */
function ai_ask(string $message, string $system, ?string $apiKey = null, ?string $model = null, array $history = []): ?string
{
    $res = ai_ask_detailed($message, $system, $apiKey, $model, $history);
    return $res['ok'] ? $res['text'] : null;
}

/** Uji koneksi API Key Gemini dengan permintaan ringan. */
function ai_test_key(string $apiKey, ?string $model = null): array
{
    return ai_ask_detailed(
        'Balas singkat dengan kata: Koneksi berhasil.',
        'Kamu asisten gizi PanganKoe. Balas sangat singkat (maks 5 kata).',
        $apiKey,
        $model
    );
}

/** Instruksi sistem berisi konteks keluarga agar jawaban relevan sekaligus tetap menjawab pertanyaan umum. */
function ai_system_prompt(array $p): string
{
    return 'Kamu adalah Asisten AI PanganKoe. Jawab dalam bahasa Indonesia yang ramah, akurat, praktis, dan mudah dipahami (maks. 200 kata). '
         . 'Jawab pertanyaan apa pun yang diajukan pengguna secara langsung sesuai topiknya. '
         . 'Jika pengguna bertanya seputar gizi, makanan, resep, atau anggaran belanja, gunakan konteks keluarga pengguna berikut: '
         . $p['size'] . ' anggota keluarga, target rata-rata ' . $p['kcal'] . ' kkal/orang/hari, diet ' . $p['diet']
         . ', alergi: ' . ($p['allergies'] ? implode(', ', $p['allergies']) : 'tidak ada') . ', budget 7 hari Rp' . number_format($p['budget'], 0, ',', '.') . '. '
         . 'Untuk kondisi medis khusus, sarankan berkonsultasi ke tenaga kesehatan.';
}

/** Jawaban lokal pintar berbasis profil keluarga & database resep PanganKoe (fallback bila API key server belum diisi). */
function ai_fallback(string $message, array $p): string
{
    $m = strtolower($message);
    $pool = function_exists('eligible_recipes') ? eligible_recipes($p) : [];

    $pickList = static function (string $type, int $limit = 3) use ($pool, $p): string {
        $items = $pool[$type] ?? [];
        if (!$items) return '';
        shuffle($items);
        $lines = [];
        foreach (array_slice($items, 0, $limit) as $r) {
            $cost = (int)$r['price'] * (int)$p['size'];
            $lines[] = '- **' . $r['title'] . '** (' . (int)$r['calories'] . ' kkal · est. Rp ' . number_format($cost, 0, ',', '.') . ')';
        }
        return implode("\n", $lines);
    };

    if (preg_match('/sarapan|pagi/', $m)) {
        $list = $pickList('breakfast', 3);
        return "Berikut ide **sarapan sehat & hemat** (~25% dari target {$p['kcal']} kkal/hari) untuk {$p['size']} anggota:\n"
             . ($list ?: "- Oatmeal/nasi + telur dadar sayur\n- Roti gandum isi telur rebus")
             . "\n\nTips: padukan karbohidrat kompleks dengan protein agar kenyang lebih lama.";
    }
    if (preg_match('/siang|lunch/', $m)) {
        $list = $pickList('lunch', 3);
        return "Rekomendasi **makan siang bergizi** (~35% kalori harian) sesuai diet **{$p['diet']}**:\n"
             . ($list ?: "- Nasi + ayam/ikan + sayur tumis\n- Nasi + tempe/tahu + sayur bening")
             . "\n\nPastikan setengah piring berisi sayur/buah agar serat tercukupi.";
    }
    if (preg_match('/malam|dinner/', $m)) {
        $list = $pickList('dinner', 3);
        return "Rekomendasi **makan malam ringan & seimbang** (~30% kalori harian):\n"
             . ($list ?: "- Sup sayur + protein rendah lemak (tahu/tempe/ikan)\n- Tumis sayuran + telur/ayam")
             . "\n\nUsahakan makan malam 2–3 jam sebelum tidur.";
    }
    if (preg_match('/camilan|snack|ngemil/', $m)) {
        $list = $pickList('snack', 3);
        return "Ide **camilan sehat & hemat** (~10% kalori harian):\n"
             . ($list ?: "- Buah potong (pisang/pepaya)\n- Tahu kukus atau rebusan sayur/kacang")
             . "\n\nHindari camilan tinggi gula tambahan agar energi tetap stabil.";
    }
    if (preg_match('/kalori|kkal|bmr|pembagian|porsi/', $m)) {
        $b = (int)round($p['kcal'] * 0.25);
        $l = (int)round($p['kcal'] * 0.35);
        $d = (int)round($p['kcal'] * 0.30);
        $s = (int)round($p['kcal'] * 0.10);
        return "Target rata-rata keluargamu adalah **{$p['kcal']} kkal/orang/hari** ({$p['size']} anggota).\n"
             . "Saran pembagian kalori harian:\n"
             . "- **Sarapan (25%):** ~{$b} kkal\n"
             . "- **Makan Siang (35%):** ~{$l} kkal\n"
             . "- **Makan Malam (30%):** ~{$d} kkal\n"
             . "- **Camilan (10%):** ~{$s} kkal";
    }
    if (preg_match('/protein/', $m)) {
        return "Tips memenuhi **protein harian dengan hemat**:\n"
             . "- **Nabati hemat:** tempe, tahu, kacang-kacangan (bila tidak alergi).\n"
             . "- **Hewani terjangkau:** telur ayam, ikan kembung/tongkol, dada ayam.\n"
             . "- Usahakan ada 1 porsi protein di setiap kali makan (seperempat piring).";
    }
    if (preg_match('/hemat|murah|budget|anggaran|belanja/', $m)) {
        $perDay = (int)round($p['budget'] / 7);
        return "Budget 7 hari keluargamu **Rp " . number_format($p['budget'], 0, ',', '.') . "** (~Rp " . number_format($perDay, 0, ',', '.') . "/hari untuk {$p['size']} anggota).\n"
             . "Strategi hemat:\n"
             . "- Kombinasikan protein nabati (tahu/tempe) & telur dengan sayur musiman.\n"
             . "- Gunakan fitur **Meal Plan** lalu belanja persis sesuai **Daftar Belanja** agar tidak ada bahan terbuang.";
    }
    return "Halo! Asisten Gizi sedang berjalan di **Mode Lokal** (profilmu: {$p['size']} anggota, {$p['kcal']} kkal/hari, diet {$p['diet']}).\n"
         . "Coba tanyakan ide **sarapan**, **makan siang**, **makan malam**, **camilan**, **pembagian kalori**, **protein hemat**, atau **budget belanja**.";
}
