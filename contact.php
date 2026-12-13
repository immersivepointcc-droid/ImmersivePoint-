<?php
/**
 * ImmersivePoint contact endpoint (Hostinger shared hosting, PHP 8+).
 * Accepts POST from the homepage form and emails info@immersivepoint.io.
 * No secrets live here: this repo is public.
 */
declare(strict_types=1);

const TO_ADDRESS   = 'info@immersivepoint.io';
const FROM_ADDRESS = 'no-reply@immersivepoint.io';
const TOPICS = ['Smart Business Services','SparkLab','XR Studio','Glow Country','Partnership','Something else'];
const RATE_WINDOW = 600; // seconds
const RATE_MAX    = 5;   // messages per IP per window

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function respond(bool $ok, string $error = '', int $code = 200): never {
    global $wantsJson;
    http_response_code($code);
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'error' => $error]);
    } else {
        header('Location: /' . ($ok ? '?sent=1#begin' : '?error=1#begin'), true, 303);
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') respond(false, 'Method not allowed', 405);

// Honeypot: bots fill hidden fields. Pretend success.
if (trim($_POST['website'] ?? '') !== '') respond(true);

// Simple per-IP rate limit stored outside the web root when possible.
$ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$dir = sys_get_temp_dir() . '/ip-contact';
@mkdir($dir, 0700, true);
$file = $dir . '/' . hash('sha256', $ip);
$now = time();
$hits = array_filter(
    is_file($file) ? array_map('intval', explode(',', (string)file_get_contents($file))) : [],
    fn($t) => $t > $now - RATE_WINDOW
);
if (count($hits) >= RATE_MAX) respond(false, 'Too many messages. Please try again later.', 429);
$hits[] = $now;
@file_put_contents($file, implode(',', $hits), LOCK_EX);

// Validate.
$clean = fn(string $k, int $max) => mb_substr(trim(str_replace(["\r", "\0"], '', (string)($_POST[$k] ?? ''))), 0, $max);
$name    = $clean('name', 120);
$email   = $clean('email', 200);
$topic   = $clean('topic', 80);
$message = $clean('message', 5000);

if ($name === '' || $message === '') respond(false, 'Please fill in your name and message.', 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(false, 'Please enter a valid email.', 422);
if (!in_array($topic, TOPICS, true)) $topic = 'Something else';
$name = str_replace("\n", ' ', $name); // no header injection

$subject = "Website inquiry: {$topic}";
$body = "Name: {$name}\nEmail: {$email}\nInterested in: {$topic}\n\n{$message}\n\n--\nSent from immersivepoint.io";
$headers = implode("\r\n", [
    'From: ImmersivePoint Website <' . FROM_ADDRESS . '>',
    'Reply-To: ' . $email,
    'Content-Type: text/plain; charset=UTF-8',
    'X-Mailer: ImmersivePoint',
]);

$sent = mail(TO_ADDRESS, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers, '-f' . FROM_ADDRESS);
$sent ? respond(true) : respond(false, 'Mail could not be sent.', 500);
