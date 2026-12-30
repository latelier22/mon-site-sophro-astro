<?php
declare(strict_types=1);

date_default_timezone_set('Europe/Paris');
ini_set('display_errors', '0');
umask(0077);
const PRIVATE_PATH = __DIR__ . '/private';
const ORIGINS = ['https://www.alexandracoirier-sophrologue.fr', 'https://alexandracoirier-sophrologue.fr'];
const ACTIONS = [
    'envol' => 'Découvrir ENVOL', 'cadeau' => 'Découvrir le bon cadeau',
    'contact-envol' => 'Contacter pour ENVOL', 'commande' => 'Commander un bon cadeau',
    'rdv' => 'Prendre rendez-vous', 'tel' => 'Téléphoner', 'mail' => 'Écrire un e-mail',
    'form' => 'Envoyer le formulaire', 'instagram' => 'Instagram', 'facebook' => 'Facebook',
    'parent' => 'Parent – Enfant',
];
const SOURCES = ['direct' => 'Direct ou inconnu', 'search' => 'Moteur de recherche',
    'social' => 'Réseaux sociaux', 'other' => 'Autres sites'];
const SCREENS = ['small' => 'Petit écran', 'medium' => 'Écran moyen', 'large' => 'Grand écran'];

function pages(): array {
    static $pages;
    return $pages ??= json_decode(file_get_contents(__DIR__ . '/pages.json'), true, 10, JSON_THROW_ON_ERROR);
}

function stop(int $code): never {
    http_response_code($code);
    exit;
}

function localTest(): bool {
    return PHP_SAPI === 'cli-server' && getenv('STATS_LOCAL') === '1'
        && in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'], true);
}

function startRequest(): void {
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
    set_exception_handler(function (Throwable $e) {
        error_log('Statistiques indisponibles (' . get_class($e) . ')');
        stop(503);
    });
    if (!localTest() && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) stop(403);
    if (!is_file(PRIVATE_PATH . '/password.hash')) stop(503);
}

function db(): PDO {
    static $db;
    if (isset($db)) return $db;
    $db = new PDO('sqlite:' . PRIVATE_PATH . '/stats.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 4,
    ]);
    $db->exec('CREATE TABLE IF NOT EXISTS counts (
        day TEXT NOT NULL, page TEXT NOT NULL, metric TEXT NOT NULL, n INTEGER NOT NULL,
        PRIMARY KEY (day,page,metric)) WITHOUT ROWID;
        CREATE TABLE IF NOT EXISTS failures (at INTEGER NOT NULL)');
    return $db;
}

function adminSession(): bool {
    session_name('sophro_stats');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['secure'=>!localTest(), 'httponly'=>true, 'samesite'=>'Strict', 'path'=>'/']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    $valid = ($_SESSION['last'] ?? 0) > time() - 1800 && ($_SESSION['started'] ?? 0) > time() - 28800
        && hash_equals(hash_file('sha256', PRIVATE_PATH . '/password.hash'), $_SESSION['version'] ?? '');
    if ($valid) $_SESSION['last'] = time();
    return $valid;
}

function login(string $password): bool {
    $db = db();
    $db->prepare('DELETE FROM failures WHERE at < ?')->execute([time()-300]);
    if ((int)$db->query('SELECT COUNT(*) FROM failures')->fetchColumn() >= 10) stop(429);
    $hash = trim(file_get_contents(PRIVATE_PATH . '/password.hash'));
    if (strlen($password) > 160 || !password_verify($password, $hash)) {
        $db->prepare('INSERT INTO failures VALUES (?)')->execute([time()]);
        return false;
    }
    session_regenerate_id(true);
    $_SESSION = ['started'=>time(), 'last'=>time(), 'version'=>hash_file('sha256', PRIVATE_PATH . '/password.hash'),
        'csrf'=>bin2hex(random_bytes(24))];
    return true;
}

function saveEvent(array $event): void {
    $page = $event['page'] ?? null;
    $action = $event['action'] ?? null;
    if (!is_string($page) || !isset(pages()[$page]) || !is_string($action)) stop(400);
    $metrics = [];
    if ($action === 'view') {
        $allowed = ['page','action','site','local','source','screen'];
        if (array_diff(array_keys($event), $allowed)) stop(400);
        foreach (['site'=>'*', 'local'=>$page] as $scope=>$id) {
            $flags = $event[$scope] ?? null;
            if (!is_int($flags) || $flags < 0 || $flags > 7 || (($flags & 2) && !($flags & 1))) stop(400);
            $metrics[$id] = ['views'];
            foreach ([1=>'daily',2=>'monthly',4=>'visits'] as $mask=>$metric) {
                if ($flags & $mask) $metrics[$id][] = $metric;
            }
        }
        if (($event['site'] & ~$event['local']) !== 0) stop(400);
        if ($event['site'] & 4) {
            $source = $event['source'] ?? '';
            $screen = $event['screen'] ?? '';
            if (!is_string($source) || !isset(SOURCES[$source]) || !is_string($screen) || !isset(SCREENS[$screen])) stop(400);
            $metrics['*'][] = 'source:' . $source;
            $metrics['*'][] = 'screen:' . $screen;
        }
    } else {
        $nav = str_starts_with($action, 'nav:') && isset(pages()[substr($action,4)]);
        if (count($event)!==2 || (!$nav && !isset(ACTIONS[$action]))) stop(400);
        $metrics[$page] = ['click:' . $action];
    }

    $day = date('Y-m-d');
    $db = db();
    $db->beginTransaction();
    try {
        $q = $db->prepare('INSERT INTO counts VALUES (?, ?, ?, 1)
            ON CONFLICT(day,page,metric) DO UPDATE SET n=n+1');
        foreach ($metrics as $id=>$list) {
            foreach ($list as $metric) $q->execute([$day,$id,$metric]);
        }
        $db->prepare('DELETE FROM counts WHERE day < ?')->execute([date('Y-m-01', strtotime('first day of -12 months'))]);
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollBack();
        throw $ex;
    }
}
