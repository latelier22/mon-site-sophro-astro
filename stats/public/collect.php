<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app.php';
startRequest();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') stop(405);
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!in_array($origin, ORIGINS, true) && !(localTest() && $origin === 'http://127.0.0.1:19801')) stop(403);
if (!is_file(PRIVATE_PATH . '/enabled')) stop(403);
header('Access-Control-Allow-Origin: ' . $origin);
header('Vary: Origin');
if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'text/plain')) stop(415);
$raw = file_get_contents('php://input', false, null, 0, 513);
if (strlen($raw)>512) stop(413);
$event=json_decode($raw,true,3);
if (!is_array($event)) stop(400);
saveEvent($event);
stop(204);
