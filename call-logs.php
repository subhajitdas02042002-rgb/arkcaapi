<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $data): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'POST required']);
}
$cfgPath = __DIR__ . '/config.php';
if (!is_file($cfgPath)) respond(500, ['error' => 'Missing api/config.php']);
$cfg = require $cfgPath;
if (($cfg['password'] ?? '') === '' || ($cfg['password'] ?? '') === 'CHANGE_THIS') {
    respond(500, ['error' => 'Set the rotated VICIDIAL API password in api/config.php']);
}
$input = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($input)) respond(400, ['error' => 'Invalid JSON request']);

$start = (string)($input['start_date'] ?? '');
$end = (string)($input['end_date'] ?? '');
$agent = trim((string)($input['agent_user'] ?? 'ALL'));
$type = strtoupper(trim((string)($input['call_type'] ?? 'ALL')));
$dateOk = static function(string $d): bool {
    $dt = DateTime::createFromFormat('!Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
};
if (!$dateOk($start) || !$dateOk($end) || $start > $end) respond(400, ['error' => 'Invalid date range']);
if ($agent === '' || strlen($agent) > 64) respond(400, ['error' => 'Invalid agent_user']);
if (!in_array($type, ['ALL', 'INBOUND', 'OUTBOUND'], true)) respond(400, ['error' => 'Invalid call type']);

$params = [
    'source' => $cfg['source'],
    'user' => $cfg['user'],
    'pass' => $cfg['password'],
    'function' => $cfg['function'] ?? 'call_log_export',
    'datetime_start' => $start,
    'datetime_end' => $end,
    'agent_user' => $agent,
    'type' => $type,
    'stage' => 'json',
];
$url = rtrim($cfg['api_url'], '?') . '?' . http_build_query($params);
$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => false,
    CURLOPT_CONNECTTIMEOUT => (int)($cfg['connect_timeout'] ?? 10),
    CURLOPT_TIMEOUT => (int)($cfg['timeout'] ?? 60),
    CURLOPT_HTTPHEADER => ['Accept: application/json'],
]);
$body = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($body === false) respond(502, ['error' => 'VICIDIAL connection failed: ' . $curlError]);
if ($httpCode < 200 || $httpCode >= 300) respond(502, ['error' => 'VICIDIAL returned HTTP ' . $httpCode]);

$data = json_decode($body, true);
if (json_last_error() !== JSON_ERROR_NONE) {
    respond(502, ['error' => 'VICIDIAL response was not valid JSON', 'response_preview' => substr($body, 0, 500)]);
}
if (is_array($data) && !array_is_list($data)) {
    foreach (['data', 'records', 'results', 'call_logs', 'calls'] as $key) {
        if (isset($data[$key]) && is_array($data[$key])) { $data = $data[$key]; break; }
    }
}
if (!is_array($data)) respond(502, ['error' => 'Unexpected VICIDIAL JSON structure']);
echo json_encode($data, JSON_UNESCAPED_SLASHES);
