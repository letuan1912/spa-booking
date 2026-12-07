<?php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Phương thức không hợp lệ'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$userMessage = clean($input['message'] ?? '');
$sessionId = clean($input['session_id'] ?? session_id());

if ($userMessage === '') {
    jsonResponse(['error' => 'Vui lòng nhập câu hỏi'], 400);
}

$services = $pdo->query("SELECT name, description, duration_minutes, price FROM services WHERE status='active'")->fetchAll();
$serviceList = '';
foreach ($services as $s) {
    $serviceList .= "- {$s['name']}: {$s['description']} (Thời gian: {$s['duration_minutes']} phút, Giá: " . formatMoney($s['price']) . ")\n";
}

// Lấy lịch sử hội thoại gần nhất trong session này (tối đa 10 tin nhắn gần nhất)
$stmt = $pdo->prepare("SELECT sender, message FROM chat_logs WHERE session_id = ? ORDER BY id DESC LIMIT 10");
$stmt->execute([$sessionId]);
$history = array_reverse($stmt->fetchAll());

$messages = [];
foreach ($history as $h) {
    $messages[] = [
        'role' => $h['sender'] === 'user' ? 'user' : 'assistant',
        'content' => $h['message'],
    ];
}
// Gemini dùng role 'user' và 'model' (không phải 'assistant')
$contents = [];
foreach ($history as $h) {
    $contents[] = [
        'role'  => $h['sender'] === 'user' ? 'user' : 'model',
        'parts' => [['text' => $h['message']]],
    ];
}
$contents[] = ['role' => 'user', 'parts' => [['text' => $userMessage]]];

$systemPrompt = "Bạn là trợ lý ảo chăm sóc khách hàng của {SITE_NAME}, một spa chăm sóc sắc đẹp và thư giãn. "
    . "Nhiệm vụ của bạn là tư vấn dịch vụ, trả lời câu hỏi về giá cả, thời gian, hướng dẫn đặt lịch, "
    . "và hỗ trợ khách hàng thân thiện, chuyên nghiệp bằng tiếng Việt. "
    . "Nếu khách muốn đặt lịch, hướng dẫn họ vào trang \"Đặt lịch\" trên website hoặc để lại số điện thoại để nhân viên liên hệ. "
    . "Không tự đặt lịch hộ khách, không bịa thông tin không có trong danh sách dịch vụ dưới đây.\n\n"
    . "DANH SÁCH DỊCH VỤ HIỆN CÓ:\n{$serviceList}";
$systemPrompt = str_replace('{SITE_NAME}', SITE_NAME, $systemPrompt);

$payload = [
    'system_instruction' => ['parts' => [['text' => $systemPrompt]]],
    'contents'           => $contents,
    'generationConfig'   => ['maxOutputTokens' => 1024],
];

$url = 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent';

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'x-goog-api-key: ' . GEMINI_API_KEY,
    ],
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT => 30,
]);
$response  = curl_exec($ch);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError || $httpCode !== 200) {
    error_log("Gemini API error [$httpCode]: $curlError | Response: $response");
    $aiReply = "Xin lỗi, hệ thống trợ lý đang gặp sự cố. Bạn vui lòng gọi hotline 1900 1234 hoặc thử lại sau ít phút nhé!";
} else {
    $data = json_decode($response, true);
    $text = '';
    foreach ($data['candidates'][0]['content']['parts'] ?? [] as $part) {
        if (!empty($part['thought'])) continue;
        $text .= $part['text'] ?? '';
    }
    $aiReply = trim($text) !== '' ? trim($text) : 'Xin lỗi, tôi chưa thể trả lời câu hỏi này.';
}

$stmt = $pdo->prepare("INSERT INTO chat_logs (session_id, customer_id, sender, message) VALUES (?, ?, 'user', ?)");
$stmt->execute([$sessionId, currentCustomerId(), $userMessage]);

$stmt = $pdo->prepare("INSERT INTO chat_logs (session_id, customer_id, sender, message) VALUES (?, ?, 'ai', ?)");
$stmt->execute([$sessionId, currentCustomerId(), $aiReply]);

jsonResponse(['reply' => $aiReply, 'session_id' => $sessionId]);
