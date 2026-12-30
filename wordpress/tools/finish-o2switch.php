<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$file='/home/yljd7979/wordpress/wp-config.php';
$config=file_get_contents($file);
if (strpos($config,"stop editing!")===false) {
    $needle="if (!defined('ABSPATH'))";
    if (strpos($config,$needle)===false) throw new RuntimeException('Unexpected configuration structure.');
    $config=str_replace($needle,"/* That's all, stop editing! Happy publishing. */\n".$needle,$config);
}
if (strpos($config,"'FORCE_SSL_ADMIN'")===false) {
    $config=str_replace('/* That\'s all, stop editing! Happy publishing. */',"define('FORCE_SSL_ADMIN', true);\n/* That's all, stop editing! Happy publishing. */",$config);
}
file_put_contents($file,$config);
chmod($file,0600);
$temporary='/home/yljd7979/.local/share/alexandra-o2switch.J7oNLqj9/db-password.txt';
if (is_file($temporary)) unlink($temporary);
echo "Configuration finalisée, HTTPS administrateur requis, copie temporaire du mot de passe BDD supprimée.\n";
