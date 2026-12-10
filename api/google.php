<?php
/** Google sign-in → verify the ID token → add / update the lead in the XRover CRM. */
require __DIR__ . '/lib.php';

$in = body();
$claims = google_verify((string)($in['credential'] ?? ''), (string)($CFG['google_client_id'] ?? ''));
if (!$claims) out(['ok' => false, 'error' => 'Google sign-in could not be verified. Please try again.'], 401);

$user = [
    'sub'     => (string)$claims['sub'],
    'email'   => strtolower((string)$claims['email']),
    'name'    => mb_substr((string)($claims['name'] ?? ''), 0, 100),
    'picture' => (string)($claims['picture'] ?? ''),
];
$plan = clean_plan($in['plan'] ?? null);

$r = crm([
    'action'  => 'web_signup',
    'google'  => $user['sub'],
    'email'   => $user['email'],
    'name'    => $user['name'],
    'plan'    => $plan,
    'page'    => mb_substr((string)($in['page'] ?? ''), 0, 300),
    'ref'     => mb_substr((string)($in['ref'] ?? ''), 0, 300),
    'ip'      => client_ip(),
]);

session_regenerate_id(true);
$_SESSION['user'] = $user + ['lead' => (int)($r['lead'] ?? 0), 'phone' => (string)($r['phone'] ?? '')];

// Sign-in still works if the CRM is briefly down; the lead is sent again when the number is saved.
out(['ok' => true, 'user' => [
    'name' => $user['name'], 'email' => $user['email'], 'picture' => $user['picture'],
    'phone' => (string)($r['phone'] ?? ''), 'access' => $r['access'] ?? null,
]]);
