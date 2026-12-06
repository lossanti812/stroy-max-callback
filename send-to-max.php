<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается']);
    exit;
}

$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Файл config.php не найден на сервере']);
    exit;
}
$config = require $configFile;

// Защита от спам-ботов
if (!empty($_POST['website_url'])) {
    echo json_encode(['success' => true, 'message' => 'Заявка отправлена']);
    exit;
}

$name    = htmlspecialchars(trim($_POST['name'] ?? 'Не указано'), ENT_QUOTES, 'UTF-8');
$phone   = htmlspecialchars(trim($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8');
$service = htmlspecialchars(trim($_POST['service'] ?? 'Консультация'), ENT_QUOTES, 'UTF-8');
$area    = htmlspecialchars(trim($_POST['area'] ?? ''), ENT_QUOTES, 'UTF-8');
$pageUrl = htmlspecialchars($_SERVER['HTTP_REFERER'] ?? 'Не определена', ENT_QUOTES, 'UTF-8');

$digitsOnly = preg_replace('/\D/', '', $phone);
if (strlen($digitsOnly) < 10) {
    echo json_encode(['success' => false, 'message' => 'Введите корректный номер телефона']);
    exit;
}

$areaText = !empty($area) ? "\n📐 **Площадь объекта:** {$area} м²" : "";

$messageText = "🏗 **Новая заявка с сайта!**\n\n"
             . "👤 **Клиент:** {$name}\n"
             . "📞 **Телефон:** `{$phone}`\n"
             . "🔨 **Задача:** {$service}"
             . $areaText . "\n"
             . "🌐 **Страница:** {$pageUrl}\n"
             . "🕒 **Время:** " . date('d.m.Y H:i');

$apiUrl = "https://max.ru" . urlencode($config['max_chat_id']);

$payload = json_encode([
    'text'   => $messageText,
    'format' => 'markdown'
], JSON_UNESCAPED_UNICODE);

$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: ' . $config['max_bot_token'],
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 300) {
    echo json_encode([
        'success' => true, 
        'message' => 'Спасибо! Инженер-сметчик перезвонит вам в течение 5 минут.'
    ]);
} else {
    echo json_encode([
        'success' => false, 
        'message' => 'Ошибка отправки заявки. Пожалуйста, позвоните нам напрямую.'
    ]);
}
