<?php
// CLI-only migration into the dedicated, empty o2switch database.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if ($argc!==2) throw new RuntimeException('Usage: php import-o2switch.php PRIVATE_MIGRATION_DIRECTORY');
$directory=realpath($argv[1]);
if (!$directory || !is_file($directory.'/manifest.json')) throw new RuntimeException('Missing migration manifest.');
umask(0077);
$site=$directory.'/site';
$password=rtrim(file_get_contents($directory.'/db-password.txt'),"\r\n");
if ($password==='') throw new RuntimeException('Missing database password.');
$manifest=json_decode(file_get_contents($directory.'/manifest.json'),true,512,JSON_THROW_ON_ERROR);
if (empty($manifest['tables']) || !preg_match('/^[A-Za-z0-9_]+$/',$manifest['prefix'])) throw new RuntimeException('Invalid manifest.');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db=new mysqli('localhost','yljd7979_user_bd_alexandra',$password,'yljd7979_alexandra_wp');
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $error) {
    throw new RuntimeException('Database connection failed (code '.$error->getCode().'). Check user, password and privileges.');
}
if ($db->query('SHOW TABLES')->num_rows!==0) throw new RuntimeException('Destination database is not empty; import stopped without changing it.');
if (!is_file($site.'/wp-load.php')) throw new RuntimeException('Missing WordPress files.');
$sql=file_get_contents($directory.'/wordpress-mysql.sql');
$statement=0;
try {
    $db->multi_query($sql);
    do {
        $statement++;
        if ($result=$db->store_result()) $result->free();
        if (!$db->more_results()) break;
    } while ($db->next_result());
} catch (mysqli_sql_exception $error) {
    // Do not log the query or values: the database contains private account data.
    throw new RuntimeException('SQL import failed near statement '.$statement.' (code '.$error->getCode().'). Files have not been published.');
}
foreach ($manifest['tables'] as $table=>$expected) {
    $identifier='`'.str_replace('`','``',$table).'`';
    $actual=(int)$db->query('SELECT COUNT(*) FROM '.$identifier)->fetch_row()[0];
    if ($actual!==(int)$expected) throw new RuntimeException('Row count mismatch: '.$table);
}
$constants=[
    'DB_NAME'=>'yljd7979_alexandra_wp', 'DB_USER'=>'yljd7979_user_bd_alexandra',
    'DB_PASSWORD'=>$password, 'DB_HOST'=>'localhost', 'DB_CHARSET'=>'utf8mb4', 'DB_COLLATE'=>'',
    'WP_HOME'=>'https://wordpress.alexandracoirier-sophrologue.fr',
    'WP_SITEURL'=>'https://wordpress.alexandracoirier-sophrologue.fr',
    'WP_ENVIRONMENT_TYPE'=>'staging','DISALLOW_FILE_EDIT'=>true,'WP_MEMORY_LIMIT'=>'128M','FS_METHOD'=>'direct','FORCE_SSL_ADMIN'=>true,
];
foreach (['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'] as $key) $constants[$key]=bin2hex(random_bytes(48));
$config="<?php\n// Dedicated o2switch WordPress configuration.\n";
foreach ($constants as $key=>$value) $config.='define('.var_export($key,true).', '.var_export($value,true).");\n";
$config.='$table_prefix = '.var_export($manifest['prefix'],true).";\n";
$config.="/* That's all, stop editing! Happy publishing. */\n";
$config.="if (!defined('ABSPATH')) define('ABSPATH', __DIR__.'/');\nrequire_once ABSPATH.'wp-settings.php';\n";
file_put_contents($site.'/wp-config.php',$config);
chmod($site.'/wp-config.php',0600);
if (is_file($site.'/wp-content/db.php')) {
    if (!rename($site.'/wp-content/db.php',$directory.'/source-sqlite-dropin.php')) throw new RuntimeException('Unable to disable the source SQLite drop-in.');
}
unlink($directory.'/db-password.txt');
echo count($manifest['tables']).' MySQL tables imported; '.array_sum($manifest['tables'])." rows verified. Fresh WordPress configuration written.\n";
