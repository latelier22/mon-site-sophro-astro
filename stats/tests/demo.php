<?php
// Génère une copie hors ligne du tableau avec un jeu de données fictif reproductible.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/app.php';
chdir(dirname(__DIR__));
mt_srand(418);
$rows = [];
for ($i=0; $i<114; $i++) {
    $day = date('Y-m-d',strtotime("2026-09-01 +$i days"));
    $start = date('d',strtotime($day)) === '01';
    $n = mt_rand(9,24) + intdiv($i,14) + (int)round(4*sin($i/3));
    $visits = $n + mt_rand(1,5);
    $counts = ['*'=>['daily'=>$n,'monthly'=>$start ? $n : $n-mt_rand(1,4),'visits'=>$visits,'views'=>0]];
    for ($v=0; $v<$visits; $v++) {
        $src = ['search','search','search','search','search','direct','direct','social','social','other'][mt_rand(0,9)];
        $screen = ['small','small','small','small','small','small','large','large','large','medium'][mt_rand(0,9)];
        foreach (['source:'.$src,'screen:'.$screen] as $key) $counts['*'][$key]=($counts['*'][$key]??0)+1;
    }
    foreach ([80,9,38,28,21,17,8,7,10,13,4,19,6,1,1,2,0] as $j=>$weight) {
        $page = sprintf('p%02d',$j+1);
        $unique = (int)floor($n*$weight/100*mt_rand(75,121)/100 + mt_rand(0,99)/100);
        if (!$unique) continue;
        $sessions = min($visits,$unique+mt_rand(0,1));
        $views = $sessions+mt_rand(0,2);
        $counts[$page] = ['daily'=>$unique,'monthly'=>$start ? $unique : max(0,$unique-mt_rand(0,1)),
            'visits'=>$sessions,'views'=>$views];
        $counts['*']['views'] += $views;
        $pool = match($page) {
            'p01'=>['envol','cadeau','nav:p03','nav:p04','nav:p12','nav:p05','nav:p06','rdv'],
            'p03'=>['contact-envol','commande','nav:p04','rdv','nav:p05','nav:p01'],
            'p05'=>['form','mail','tel','rdv','nav:p01'],
            default=>['nav:p01','nav:p03','nav:p04','nav:p05','nav:p12','instagram','facebook','parent','rdv','tel','mail']
        };
        for ($c=0; $c<$unique; $c++) {
            if (mt_rand(1,100)>($j===0 ? 72 : 32)) continue;
            $action = $pool[array_rand($pool)];
            if ($action === 'nav:'.$page) continue;
            $key = 'click:'.$action;
            $counts[$page][$key] = ($counts[$page][$key]??0)+1;
        }
    }
    foreach ($counts as $page=>$items) {
        foreach ($items as $metric=>$count) if ($count) $rows[]=[$day,$page,$metric,$count];
    }
}
$demo = ['today'=>$day,'first'=>'2026-09','pages'=>pages(),'actions'=>ACTIONS,
    'sources'=>SOURCES,'screens'=>SCREENS,'rows'=>$rows];
$index = file_get_contents('public/index.php');
$head = substr($index,strpos($index,'<!doctype'));
$head = strstr($head,'<?php',true);
echo str_replace(['<link rel="stylesheet" href="/style.css">','<title>'],
    ['<style>'.file_get_contents('public/style.css').'</style>','<title>Démo · '],$head);
echo '<span>Démo</span></div></header>',file_get_contents('dashboard.html');
echo '<script>window.DEMO=',json_encode($demo,JSON_HEX_TAG|JSON_THROW_ON_ERROR),";\n",
    file_get_contents('public/dashboard.js'),'</script></body></html>';
