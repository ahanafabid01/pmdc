<?php
require_once dirname(__DIR__) . '/includes/contact-data.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Method not allowed.', 405);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$d  = [];
foreach (['name' => 150, 'email' => 190, 'phone' => 30, 'subject' => 200, 'message' => 5000] as $k => $max) $d[$k] = is_string($in[$k] ?? null) ? mb_substr(trim($in[$k]), 0, $max) : '';
if ($d['name'] === '' || $d['subject'] === '' || $d['message'] === '') json_error(t('সব প্রয়োজনীয় ঘর পূরণ করুন।', 'Please fill in every required field.'));
if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) json_error(t('সঠিক ইমেইল ঠিকানা লিখুন।', 'Please enter a valid email address.'));
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
if (q("SELECT COUNT(*) FROM login_attempts WHERE username = '#contact' AND ip = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE", [$ip])->fetchColumn() >= 5) json_error(t('আপনি কয়েকটি বার্তা পাঠিয়েছেন। কিছুক্ষণ পর আবার চেষ্টা করুন।', 'You have sent several messages already. Please wait a few minutes.'), 429);
q("INSERT INTO login_attempts (username, ip) VALUES ('#contact', ?)", [$ip]);
pmdc_contact_insert($d);
json_out(['ok' => true, 'msg' => 'Your message has been sent. The office will reply by email or phone.']);
