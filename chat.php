<?php
// D: Chat Assistant Chatbot AI Gizi via API Gemini (server-side only; API key disimpan di includes/config.local.php / env dan TIDAK pernah tampil di UI).
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mealplan_lib.php';
require_once __DIR__ . '/includes/ai.php';
$u = require_login();
$uid = (int)$u['id'];
$todayStart = date('Y-m-d 00:00:00');

/** Jumlah chat user hari ini. */
function chat_used(int $uid, string $since): int
{
    return (int)db_one('SELECT COUNT(*) n FROM chat_logs WHERE user_id=? AND created_at>=?', 'is', [$uid, $since])['n'];
}

/** Kirim respon JSON lalu hentikan eksekusi. */
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$err = '';
$isAjax = ($_POST['ajax'] ?? '') === '1';
$serverApiKey = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
$activeModel = ai_resolve_model(defined('GEMINI_MODEL') ? GEMINI_MODEL : null);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        if ($isAjax) json_out(['ok' => false, 'error' => 'Sesi tidak valid (CSRF). Muat ulang halaman.'], 400);
        http_response_code(400);
        exit('Permintaan tidak valid (CSRF).');
    }

    $msg = trim((string)($_POST['message'] ?? ''));
    $usedNow = chat_used($uid, $todayStart);

    if ($msg === '' || str_len($msg) > 500) {
        $err = 'Pesan wajib diisi, maksimal 500 karakter.';
    } elseif ($usedNow >= CHAT_DAILY_QUOTA) {
        $err = 'Kuota chat hari ini (' . CHAT_DAILY_QUOTA . ') sudah habis. Coba lagi besok.';
    } else {
        $p = family_profile($uid);
        $mode = 'local';

        if ($serverApiKey === '' || $serverApiKey === 'ISI_API_KEY_DI_SINI') {
            $err = 'API Key Gemini belum dipasang di server (includes/config.local.php). Kuota harianmu tidak terpotong.';
            $reply = null;
        } else {
            $mode = 'gemini';
            $history = db_all('SELECT message,reply FROM chat_logs WHERE user_id=? AND created_at>=? ORDER BY id', 'is', [$uid, $todayStart]);
            $res = ai_ask_detailed($msg, ai_system_prompt($p), $serverApiKey, $activeModel, $history);
            if (!$res['ok']) {
                $err = $res['error'] . ' (Kuota harianmu tidak terpotong.)';
                $reply = null;
            } else {
                $reply = $res['text'];
            }
        }

        if ($err === '' && $reply !== null) {
            db_exec('INSERT INTO chat_logs (user_id,message,reply,created_at) VALUES (?,?,?,?)', 'isss', [$uid, $msg, $reply, date('Y-m-d H:i:s')]);
            $remaining = max(0, CHAT_DAILY_QUOTA - ($usedNow + 1));
            if ($isAjax) {
                json_out(['ok' => true, 'reply' => $reply, 'mode' => $mode, 'remaining' => $remaining, 'quota' => CHAT_DAILY_QUOTA]);
            }
            redirect('chat.php');
        }
    }

    if ($isAjax) {
        json_out(['ok' => false, 'error' => $err ?: 'Terjadi kesalahan.'], 400);
    }
}

$used = chat_used($uid, $todayStart);
$remaining = max(0, CHAT_DAILY_QUOTA - $used);
$logs = db_all('SELECT message,reply FROM chat_logs WHERE user_id=? AND created_at>=? ORDER BY id', 'is', [$uid, $todayStart]);
$hasServerKey = $serverApiKey !== '' && $serverApiKey !== 'ISI_API_KEY_DI_SINI';
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$csrfToken = $_SESSION['csrf'];

$title = 'Chat Gizi';
include __DIR__ . '/includes/header.php';
?>
<div class="page container">
  <div class="row">
    <div>
      <h1 class="page-title">Chat Assistant AI Gizi</h1>
      <p class="muted">Konsultasi menu hemat, kalori, dan gizi keluarga secara real-time.</p>
    </div>
    <div class="chat-status-group">
      <span class="status-badge<?= $hasServerKey ? ' is-ai' : '' ?>" id="aiModeBadge">
        <?= $hasServerKey ? 'AI Gizi Aktif (' . e($activeModel) . ')' : 'API Key Belum Dipasang' ?>
      </span>
      <span class="status-badge status-quota" id="quotaBadge">
        Kuota: <span><strong id="quotaRemaining"><?= $remaining ?></strong>/<?= CHAT_DAILY_QUOTA ?></span>
      </span>
    </div>
  </div>

  <!-- Area Percakapan -->
  <section class="panel chat-panel">
    <div class="chat-log" id="log" aria-live="polite">
      <?php if (!$logs): ?>
        <div class="chat-empty" id="chatEmpty">
          <p><strong>Halo! Saya Asisten Gizi PanganKoe.</strong></p>
          <p class="muted">Tanyakan soal kebutuhan kalori, ide menu hemat, pembagian porsi keluarga, atau bahan pengganti alergi.</p>
        </div>
      <?php endif; ?>
      <?php foreach ($logs as $l): ?>
        <div class="bubble me"><?= e($l['message']) ?></div>
        <div class="bubble ai" data-raw="<?= e($l['reply']) ?>"><?= e($l['reply']) ?></div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Form Kirim Pesan -->
  <form class="panel chat-composer" id="chatForm" method="POST" data-csrf="<?= e($csrfToken) ?>" data-endpoint="<?= e(url('chat.php')) ?>">
    <?= csrf_field() ?>
    <div class="field">
      <div class="row">
        <label for="message">Pertanyaan Anda</label>
        <small class="muted" id="charCount">0 / 500</small>
      </div>
      <textarea class="input" id="message" name="message" rows="3" maxlength="500" placeholder="Tulis pertanyaan gizi Anda di sini... (Enter untuk kirim, Shift+Enter baris baru)" required></textarea>
      <small class="error" id="chatError" role="alert"><?= e($err) ?></small>
    </div>
    <div class="row" style="margin-top:1rem">
      <small class="muted">Tips: Tekan <strong>Enter</strong> untuk mengirim cepat.</small>
      <button class="submit-button" id="sendBtn" type="submit"<?= $remaining <= 0 ? ' disabled' : '' ?>>Kirim Pesan</button>
    </div>
  </form>
</div>
<script defer src="<?= url('assets/js/chat.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php';
