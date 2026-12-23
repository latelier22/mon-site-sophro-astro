<?php
// `wp eval-file tools/admin-access.php`: no credentials in process args or output.
if (!defined('WP_CLI')) exit;
$password = wp_generate_password(40, true, false);
$file = '/home/debian/.config/alexandra-wordpress/access.txt';
if (is_blog_installed()) {
    $user = get_user_by('login', 'cyrille');
    if (!$user) throw new RuntimeException('Missing staging administrator');
    wp_set_password($password, $user->ID);
} else {
    require_once ABSPATH.'wp-admin/includes/upgrade.php';
    add_filter('pre_wp_mail', '__return_false');
    wp_install('Alexandra Coirier — Site de test', 'cyrille', 'admin@latelier22.fr', false, '', $password);
}
file_put_contents($file, "URL: https://alexandracoirier-sophrologue.latelier22.fr/wp-admin/\nUtilisateur: cyrille\nMot de passe: ".$password."\n");
chmod($file, 0600);
WP_CLI::success('Accès administrateur enregistré dans le fichier privé.');
