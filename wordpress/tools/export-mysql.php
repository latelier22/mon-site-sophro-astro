<?php
// Run through WP-CLI on the SQLite source; output stays outside the document root.
if (!defined('WP_CLI')) exit;
global $wpdb, $table_prefix;
$directory=getenv('AC_MIGRATION_DIR');
if (!$directory || !is_dir($directory) || strpos(realpath($directory),realpath(ABSPATH).DIRECTORY_SEPARATOR)===0) {
    throw new RuntimeException('Use a private export directory outside the website.');
}
umask(0077);
$tables=$wpdb->get_col('SHOW TABLES');
if ($wpdb->last_error) throw new RuntimeException('Unable to list source tables.');
$tables=array_values(array_filter($tables, static function($table) use ($table_prefix) {
    return strpos($table,$table_prefix)===0;
}));
if (!$tables) throw new RuntimeException('No WordPress tables found.');
$file=fopen($directory.'/wordpress-mysql.sql','xb');
if (!$file) throw new RuntimeException('Export already exists or cannot be created.');
function ac_mysql_literal($value) {
    if ($value===null) return 'NULL';
    return "'".strtr((string)$value,["\\"=>"\\\\", "\0"=>"\\0", "\n"=>"\\n", "\r"=>"\\r", "'"=>"\\'", "\x1a"=>"\\Z"])."'";
}
function ac_mysql_identifier($value) { return '`'.str_replace('`','``',$value).'`'; }
$manifest=['wordpress_version'=>get_bloginfo('version'),'prefix'=>$table_prefix,'source_url'=>home_url(),'tables'=>[]];
fwrite($file,"-- WordPress SQLite -> MySQL; preserve source IDs and serialized content.\nSET NAMES utf8mb4;\nSET SESSION sql_mode='NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS=0;\n");
if ($wpdb->query('START TRANSACTION')===false) throw new RuntimeException('Cannot start consistent read transaction.');
try {
    foreach ($tables as $table) {
        $identifier=ac_mysql_identifier($table);
        $ddl=$wpdb->get_row('SHOW CREATE TABLE '.$identifier, ARRAY_N);
        if (!$ddl || empty($ddl[1]) || $wpdb->last_error) throw new RuntimeException('Cannot reconstruct schema: '.$table);
        $schema=rtrim($ddl[1],"; \r\n");
        if (stripos($schema,'CREATE TABLE')!==0) throw new RuntimeException('Unexpected schema: '.$table);
        fwrite($file,$schema.";\n");
        $count=(int)$wpdb->get_var('SELECT COUNT(*) FROM '.$identifier);
        $written=0;
        for ($offset=0;$offset<$count;$offset+=200) {
            $rows=$wpdb->get_results('SELECT * FROM '.$identifier.' LIMIT 200 OFFSET '.(int)$offset,ARRAY_A);
            if ($wpdb->last_error) throw new RuntimeException('Cannot read rows: '.$table);
            foreach ($rows as $row) {
                $columns=implode(',',array_map('ac_mysql_identifier',array_keys($row)));
                $values=implode(',',array_map('ac_mysql_literal',array_values($row)));
                fwrite($file,'INSERT INTO '.$identifier.' ('.$columns.') VALUES ('.$values.");\n");
                $written++;
            }
        }
        if ($written!==$count) throw new RuntimeException('Row count mismatch: '.$table);
        $manifest['tables'][$table]=$count;
    }
    fwrite($file,"SET FOREIGN_KEY_CHECKS=1;\n");
    $wpdb->query('ROLLBACK');
    fclose($file);
    file_put_contents($directory.'/manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
} catch (Throwable $error) {
    $wpdb->query('ROLLBACK');
    fclose($file);
    throw $error;
}
WP_CLI::success(count($tables).' tables et '.array_sum($manifest['tables']).' lignes exportées en SQL MySQL.');
