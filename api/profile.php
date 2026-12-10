<?php
/** After Google sign-in: WhatsApp number + plan of interest → CRM lead. */
require __DIR__ . '/lib.php';

$in = body();
$u = $_SESSION['user'] ?? null;
if (!$u) out(['ok' => false, 'error' => 'Please sign in with Google first.'], 401);

$phone = preg_replace('/[^\d+]/', '', (string)($in['phone'] ?? ''));
if (strlen(preg_replace('/\D/', '', $phone)) < 10) out(['ok' => false, 'error' => 'Please enter your WhatsApp number with country code.']);
$plan = clean_plan($in['plan'] ?? null);

$r = crm([
    'action' => 'web_signup', 'google' => $u['sub'], 'email' => $u['email'], 'name' => $u['name'],
    'phone' => $phone, 'plan' => $plan, 'ip' => client_ip(),
]);
if (empty($r['ok'])) out(['ok' => false, 'error' => 'We could not save that right now. Please try again or WhatsApp us.']);

$_SESSION['user']['phone'] = $phone;
$_SESSION['user']['lead'] = (int)($r['lead'] ?? 0);
out(['ok' => true]);
