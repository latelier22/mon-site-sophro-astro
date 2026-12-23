<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/app.php';
if (!extension_loaded('pdo_sqlite')) exit("Activez PDO SQLite.\n");
if (!is_dir(PRIVATE_PATH)) mkdir(PRIVATE_PATH,0700);
$file = PRIVATE_PATH . '/password.hash';
if (file_exists($file) && ($argv[1] ?? '') !== '--reset') exit("Déjà configuré. Utilisez --reset pour changer le mot de passe.\n");
db();
$pass = bin2hex(random_bytes(16));
if (!file_put_contents($file, password_hash($pass, PASSWORD_DEFAULT), LOCK_EX)) exit(1);
echo "Mot de passe à conserver dans votre gestionnaire de mots de passe\n", $pass, "\n";
