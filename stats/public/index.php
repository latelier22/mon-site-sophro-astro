<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app.php';
startRequest();
$authenticated = adminSession();
$failed = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) stop(403);
    if (isset($_POST['logout'])) {
        $_SESSION = [];
        session_destroy();
    } elseif (!is_string($_POST['password'] ?? null) || !login($_POST['password'])) {
        $failed = true;
    }
    if (!$failed) {
        header('Location: /', true, 303);
        exit;
    }
}
$csrf = htmlspecialchars($_SESSION['csrf'], ENT_QUOTES);
session_write_close();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <title>Statistiques du site · Alexandra Coirier</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<header><div class="wrap mast">
  <div class="brand">
    <svg viewBox="0 0 42 42" width="38" height="38" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
      <path d="M21 36Q5 21 21 5Q37 21 21 36ZM21 36Q6 35 4 16Q12 17 16 22M21 36Q36 35 38 16Q30 17 26 22"/>
    </svg>
    <div>Alexandra Coirier<small>Sophrologue</small></div>
  </div>
  <?php if ($authenticated): ?>
    <form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button name="logout" class="logout">Déconnexion</button></form>
  <?php endif ?>
</div></header>
<?php if (!$authenticated): ?>
<main class="login">
  <div class="kicker">Espace privé</div>
  <h1>Statistiques du site</h1>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <label for="password">Mot de passe</label>
    <input id="password" name="password" type="password" autocomplete="current-password" maxlength="160" required>
    <?php if ($failed): ?><p role="alert">Mot de passe incorrect.</p><?php endif ?>
    <button class="primary">Se connecter</button>
  </form>
</main>
<?php else: ?>
<?php readfile(__DIR__ . '/../dashboard.html'); ?>
<script src="/dashboard.js" defer></script>
<?php endif ?>
</body>
</html>
