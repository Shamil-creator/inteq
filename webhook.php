<?php
/**
 * Telegram Bot Webhook — обработка команд /start и /stop
 * Хранит подписчиков в текстовом файле subscribers.txt (по одному chat_id на строку)
 */

define('TG_BOT_TOKEN', '8747691905:AAHZNglG1AOzIFw0ZbJp6QW4716Aqm9E1bQ');
define('SUBSCRIBERS_FILE', __DIR__ . '/subscribers.txt');

// ─── Получаем update от Telegram ─────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !isset($input['message'])) {
    http_response_code(200);
    exit;
}

$chatId = $input['message']['chat']['id'];
$text   = trim($input['message']['text'] ?? '');
$name   = $input['message']['from']['first_name'] ?? '';

// ─── Обработка команд ────────────────────────────────────
if ($text === '/start') {
    addSubscriber($chatId);
    sendTg($chatId, "Привет, $name! 👋\n\nВы подписались на уведомления о новых заявках с сайта интек-спб.рф.\n\nКак только поступит заявка — вы получите сообщение.\n\nДля отписки: /stop");
} elseif ($text === '/stop') {
    removeSubscriber($chatId);
    sendTg($chatId, "Вы отписались от уведомлений. Чтобы подписаться снова — /start");
}

http_response_code(200);

// ─── Функции ─────────────────────────────────────────────

function getSubscribers(): array {
    if (!file_exists(SUBSCRIBERS_FILE)) return [];
    $ids = file(SUBSCRIBERS_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_unique(array_filter($ids));
}

function addSubscriber(int $chatId): void {
    $subs = getSubscribers();
    if (!in_array((string)$chatId, $subs)) {
        file_put_contents(SUBSCRIBERS_FILE, $chatId . "\n", FILE_APPEND | LOCK_EX);
    }
}

function removeSubscriber(int $chatId): void {
    $subs = getSubscribers();
    $subs = array_filter($subs, fn($id) => (string)$id !== (string)$chatId);
    file_put_contents(SUBSCRIBERS_FILE, implode("\n", $subs) . "\n", LOCK_EX);
}

function sendTg(int $chatId, string $text): void {
    $url = 'https://api.telegram.org/bot' . TG_BOT_TOKEN . '/sendMessage';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode([
            'chat_id' => $chatId,
            'text'    => $text,
        ]),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 5,
    ]);
    curl_exec($ch);
    curl_close($ch);
}
