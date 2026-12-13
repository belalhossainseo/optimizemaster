<?php
// Form handler for Optimize Master (audit + contact). Needs PHP 7.4+ and a working mail() on cPanel.
header('Content-Type: application/json; charset=utf-8');
$TO   = 'info@optimizemasters.com';
$HOST = preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'optimizemasters.com');
$FROM = 'no-reply@' . $HOST; // use a real mailbox/domain on this cPanel account for best delivery

function fail($m, $c = 400) { http_response_code($c); echo json_encode(['ok' => false, 'error' => $m]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.', 405);
if (!empty($_POST['company_fax'])) { echo json_encode(['ok' => true]); exit; } // honeypot

$clean = function ($v) { return trim(str_replace(["\r", "\n"], ' ', strip_tags((string)$v))); };
$kind  = (($_POST['form'] ?? '') === 'audit') ? 'audit' : 'contact';
$skip  = ['form', 'page', 'company_fax'];
$lines = []; $email = ''; $url = '';
foreach ($_POST as $k => $v) {
    if (in_array($k, $skip, true) || is_array($v)) continue;
    $k = preg_replace('/[^a-z0-9_]/i', '', $k);
    $val = ($k === 'message') ? trim(strip_tags((string)$v)) : $clean($v);
    if (strlen($val) > 3000) fail('Message too long.');
    if (strpos($k, 'email') !== false) $email = $val;
    if (in_array($k, ['website', 'website_url'], true)) $url = $val;
    $lines[] = ucfirst(str_replace('_', ' ', $k)) . ': ' . $val;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address.');
if ($url !== '' && !filter_var($url, FILTER_VALIDATE_URL)) fail('Please enter a valid website URL (including https://).');

$ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
$lock = sys_get_temp_dir() . '/om_' . md5($ip);
if (file_exists($lock) && time() - filemtime($lock) < 30) fail('Please wait a moment before trying again.', 429);
@touch($lock);

$subject = $kind === 'audit' ? 'New free audit request' : 'New contact message';
$body = $subject . "\n\n" . implode("\n", $lines) . "\n\nPage: " . $clean($_POST['page'] ?? '') . "\nIP: $ip\nTime: " . date('c') . "\n";
$headers = "From: Optimize Master <$FROM>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=utf-8\r\n";
if (!mail($TO, '[Optimize Master] ' . $subject, $body, $headers, '-f' . $FROM)) fail('We could not send your request. Please email ' . $TO . ' directly.', 500);
echo json_encode(['ok' => true]);
