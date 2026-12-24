<?php
require __DIR__ . '/config.php';
date_default_timezone_set('Asia/Almaty');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function out($data, $code = 200) { http_response_code($code); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

// база лежит на уровень выше папки сайта, чтобы её нельзя было скачать по ссылке
if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0700, true);
$db = new PDO('sqlite:' . DATA_DIR . '/bookings.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA busy_timeout = 5000');
$db->exec('CREATE TABLE IF NOT EXISTS bookings (id INTEGER PRIMARY KEY, doctor TEXT NOT NULL, day TEXT NOT NULL, slot TEXT NOT NULL,
  service TEXT NOT NULL, name TEXT NOT NULL, phone TEXT NOT NULL, UNIQUE (doctor, day, slot))');
$db->exec('CREATE TABLE IF NOT EXISTS fails (at INTEGER)');
function q($sql, $args = []) { global $db; $s = $db->prepare($sql); $s->execute($args); return $s; }

$a = $_GET['a'] ?? '';
if ($a === 'busy') out(q('SELECT doctor, day, slot FROM bookings WHERE day >= ?', [date('Y-m-d')])->fetchAll());

// изменения принимаем только как JSON POST (защита от чужих форм)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) out(['error' => 'BAD_DATA'], 400);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$s = fn($k) => is_string($in[$k] ?? null) ? trim($in[$k]) : '';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);

// Без ФИО и телефона: серверы Telegram находятся не в Казахстане
function notify($doctor, $t, $service) {
  $chat = TG_CHATS[$doctor] ?? '';
  if (TG_TOKEN === '' || $chat === '') return;
  $text = "Новая заявка SayaMed\n" . $t->format('d.m.Y, H:i') . (in_array($service, ['Приём гинеколога', 'УЗИ', 'Приём гастроэнтеролога'], true) ? "\n$service" : '')
    . (SITE_URL ? "\nКто записался: " . rtrim(SITE_URL, '/') . '/admin.html' : '');
  $ok = @file_get_contents('https://api.telegram.org/bot' . TG_TOKEN . '/sendMessage', false, stream_context_create(['http' => [
    'method' => 'POST', 'timeout' => 4, 'header' => 'Content-Type: application/x-www-form-urlencoded',
    'content' => http_build_query(['chat_id' => $chat, 'text' => $text])]]));
  if ($ok === false) error_log('SayaMed: уведомление в Telegram не отправлено');
}

function add($s, $byStaff) {
  $doctor = $s('doctor'); $day = $s('day'); $slot = $s('slot'); $name = $s('name'); $phone = $s('phone'); $service = $s('service');
  $t = DateTime::createFromFormat('!Y-m-d H:i', "$day $slot");
  if (!in_array($doctor, ['saya', 'indira'], true) || !$t || $t->format('Y-m-d H:i') !== "$day $slot"
      || !preg_match('/^1[0-7]:(00|30)$/', $slot)) out(['error' => 'BAD_TIME'], 400);
  if (mb_strlen($name) < 2 || mb_strlen($name) > 120 || mb_strlen($service) > 100 || mb_strlen($phone) > 20) out(['error' => 'BAD_DATA'], 400);
  if (!$byStaff) {
    if ($t <= new DateTime() || $t > new DateTime('+31 days') || $t->format('N') > 5 || in_array($day, CLOSED, true)) out(['error' => 'BAD_TIME'], 400);
    if (!preg_match('/^7\d{10}$/', $phone)) out(['error' => 'BAD_DATA'], 400);
    if (q('SELECT COUNT(*) FROM bookings WHERE phone = ? AND day >= ?', [$phone, date('Y-m-d')])->fetchColumn() >= 3) out(['error' => 'LIMIT'], 429);
  }
  try { q('INSERT INTO bookings (doctor, day, slot, service, name, phone) VALUES (?,?,?,?,?,?)', [$doctor, $day, $slot, $service, $name, $phone]); }
  catch (PDOException $e) { if ($e->getCode() === '23000') out(['error' => 'TAKEN'], 409); throw $e; }
  if (!$byStaff) notify($doctor, $t, $service);
  out(['ok' => true]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'BAD_DATA'], 405);
if ($a === 'book') add($s, false);

session_start();
if ($a === 'login') {
  q('DELETE FROM fails WHERE at < ?', [time() - 900]);
  if (q('SELECT COUNT(*) FROM fails')->fetchColumn() >= 10) out(['error' => 'WAIT'], 429);
  if (ADMIN_PASSWORD === '' || !hash_equals(ADMIN_PASSWORD, $s('password'))) { q('INSERT INTO fails VALUES (?)', [time()]); out(['error' => 'AUTH'], 401); }
  session_regenerate_id(true); $_SESSION['staff'] = true; out(['ok' => true]);
}
if (empty($_SESSION['staff'])) out(['error' => 'AUTH'], 401);
if ($a === 'list') out(q('SELECT * FROM bookings WHERE day >= ? ORDER BY day, slot', [date('Y-m-d')])->fetchAll());
if ($a === 'add') add($s, true);
if ($a === 'delete') { q('DELETE FROM bookings WHERE id = ?', [(int)($in['id'] ?? 0)]); out(['ok' => true]); }
out(['error' => 'BAD_DATA'], 404);
