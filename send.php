<?php
// Audit form handler for Optimize Master (cPanel / PHP 7.4+)
header('Content-Type: application/json; charset=utf-8');

$TO   = 'info@optimizemasters.com';
$HOST = preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'optimizemasters.com');
$FROM = 'no-reply@' . $HOST; // must be a real domain on this cPanel account for best delivery

function fail($msg, $code = 400) { http_response_code($code); echo json_encode(['ok' => false, 'error' => $msg]); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.', 405);
if (!empty($_POST['company_fax'])) { echo json_encode(['ok' => true]); exit; } // honeypot: silently drop bots

$clean = function ($v) { return trim(str_replace(["\r", "\n"], ' ', strip_tags((string)$v))); };
$website  = $clean($_POST['website']  ?? '');
$email    = $clean($_POST['email']    ?? '');
$location = $clean($_POST['location'] ?? '');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address.');
if (!filter_var($website, FILTER_VALIDATE_URL)) fail('Please enter a valid website URL (including https://).');
if ($location === '' || strlen($location) > 120) fail('Please enter your city and country.');

// simple rate limit: 1 request / 30s per IP
$ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
$lock = sys_get_temp_dir() . '/om_' . md5($ip);
if (file_exists($lock) && time() - filemtime($lock) < 30) fail('Please wait a moment before trying again.', 429);
@touch($lock);

$body = "New free audit request\n\nWebsite: $website\nEmail: $email\nLocation: $location\nIP: $ip\nTime: " . date('c') . "\n";
$headers = "From: Optimize Master <$FROM>\r\nReply-To: $email\r\nContent-Type: text/plain; charset=utf-8\r\n";

if (!mail($TO, 'New audit request - ' . $website, $body, $headers, '-f' . $FROM)) {
    fail('We could not send your request. Please email ' . $TO . ' directly.', 500);
}
echo json_encode(['ok' => true]);
