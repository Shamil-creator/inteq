<?php
/**
 * Обработчик заявок с сайта интек-спб.рф
 * Рассылает сообщение всем подписчикам бота из subscribers.txt
 */

// ─── Настройки ───────────────────────────────────────────
define('TG_BOT_TOKEN', '8747691905:AAHZNglG1AOzIFw0ZbJp6QW4716Aqm9E1bQ');
define('SUBSCRIBERS_FILE', __DIR__ . '/subscribers.txt');

// ─── CORS и метод ────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

// ─── Получение данных ────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);

$name    = trim($input['name'] ?? '');
$phone   = trim($input['phone'] ?? '');
$message = trim($input['message'] ?? '');

// ─── Валидация ───────────────────────────────────────────
if ($name === '' || $phone === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Имя и телефон обязательны']);
    exit;
}

// ─── Подписчики ──────────────────────────────────────────
$subscribers = [];
if (file_exists(SUBSCRIBERS_FILE)) {
    $subscribers = file(SUBSCRIBERS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $subscribers = array_unique(array_filter($subscribers));
}

if (empty($subscribers)) {
    http_response_code(200);
    echo json_encode(['ok' => true, 'note' => 'No subscribers yet']);
    exit;
}

// ─── Формируем сообщение ─────────────────────────────────
$text  = "📩 *Новая заявка с сайта*\n\n";
$text .= "👤 *Имя:* " . escapeMarkdown($name) . "\n";
$text .= "📞 *Телефон:* \\+7 " . escapeMarkdown($phone) . "\n";
if ($message !== '') {
    $text .= "💬 *Сообщение:* " . escapeMarkdown($message) . "\n";
}
$text .= "\n🕐 " . escapeMarkdown(date('d.m.Y H:i', time() + 3 * 3600)); // МСК

// ─── Рассылка всем подписчикам ───────────────────────────
$url = 'https://api.telegram.org/bot' . TG_BOT_TOKEN . '/sendMessage';
$sent = 0;

foreach ($subscribers as $chatId) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode([
            'chat_id'    => $chatId,
            'text'       => $text,
            'parse_mode' => 'MarkdownV2',
        ]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 200) $sent++;
}

echo json_encode(['ok' => true, 'sent' => $sent]);

// ─── Экранирование для MarkdownV2 ───────────────────────
function escapeMarkdown(string $text): string {
    return preg_replace('/([_\[\]()~`>#\+\-=|{}.!])/', '\\\\$1', $text);
}
