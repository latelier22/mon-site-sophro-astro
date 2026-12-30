<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app.php';
startRequest();
if (!adminSession()) stop(401);
session_write_close();
$month = $_GET['month'] ?? date('Y-m');
$first = date('Y-m', strtotime('first day of -12 months'));
if (!is_string($month) || !preg_match('/^\d{4}-(0[1-9]|1[012])$/D',$month)
    || $month < $first || $month > date('Y-m')) stop(400);
$from = max($first, date('Y-m', strtotime($month . '-01 -1 month')));
$query = db()->prepare('SELECT day,page,metric,n FROM counts WHERE day>=? AND day<=? ORDER BY day');
$query->execute([$from.'-01', $month.'-31']);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['today'=>date('Y-m-d'),'first'=>$first,'month'=>$month,
    'enabled'=>is_file(PRIVATE_PATH . '/enabled'),'pages'=>pages(),'actions'=>ACTIONS,
    'sources'=>SOURCES,'screens'=>SCREENS,'rows'=>$query->fetchAll(PDO::FETCH_NUM)], JSON_THROW_ON_ERROR);
