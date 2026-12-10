<?php
/** TickStation website — shared helpers for Google sign-in and the XRover CRM. */
declare(strict_types=1);

$CFG = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];

session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
session_name('ts_web');
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out(array $a, int $code = 200): never { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }

function body(): array
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(['ok' => false, 'error' => 'POST only'], 405);
    $raw = (string)file_get_contents('php://input');
    if (strlen($raw) > 8000) out(['ok' => false, 'error' => 'Too large'], 413);
    return json_decode($raw, true) ?: [];
}

function http_post_json(string $url, string $body, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $headers)]);
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$code, is_string($res) ? (json_decode($res, true) ?: []) : []];
}

/** Check a Google ID token with Google and return its claims, or null. */
function google_verify(string $idToken, string $clientId): ?array
{
    if ($idToken === '' || $clientId === '') return null;
    $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    if ($code !== 200 || !is_string($res)) return null;
    $c = json_decode($res, true) ?: [];
    if (($c['aud'] ?? '') !== $clientId) return null;
    if (!in_array($c['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) return null;
    if ((int)($c['exp'] ?? 0) < time()) return null;
    if (($c['email_verified'] ?? '') !== 'true' && ($c['email_verified'] ?? null) !== true) return null;
    return $c;
}

/** Send a signed request to the XRover CRM (webhook/tickstation.php). */
function crm(array $payload): array
{
    global $CFG;
    if (empty($CFG['crm_webhook']) || empty($CFG['crm_secret'])) return ['ok' => false, 'error' => 'CRM not configured'];
    $payload['ts'] = time();
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    [$code, $j] = http_post_json($CFG['crm_webhook'], $body, ['X-Signature: ' . hash_hmac('sha256', $body, $CFG['crm_secret'])]);
    if ($code !== 200 || empty($j)) {
        error_log('TickStation website → CRM failed: HTTP ' . $code . ' ' . json_encode($j));
        return ['ok' => false, 'error' => $j['error'] ?? 'CRM unreachable'];
    }
    return $j;
}

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64); }

function clean_plan(?string $p): string { return in_array($p, ['trial', 'premium', 'pro'], true) ? $p : ''; }
