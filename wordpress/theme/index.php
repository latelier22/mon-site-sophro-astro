<?php
defined('ABSPATH') || exit;
$slug = get_post_meta(get_queried_object_id(), '_ac_source', true) ?: 'accueil';
$ac_page_data = function_exists('ac_catalogue') ? (ac_catalogue()['pages'][$slug] ?? ac_catalogue()['pages']['accueil']) : null;
?><!DOCTYPE html><html lang="fr"><head><?php
if ($ac_page_data) echo $ac_page_data['head'];
wp_head();
?></head><body id="site-top" <?php body_class('min-h-screen'); ?>><?php wp_body_open();
if ($ac_page_data) echo ac_global_markup('header', $ac_page_data['before']);
echo '<main'.($ac_page_data['main_attrs'] ?? '').'>';
while (have_posts()) { the_post(); the_content(); }
if (function_exists('ac_native_registry') && get_post_meta(get_queried_object_id(),'_ac_native_version',true)) {
    echo ac_native_registry()['pages'][$slug]['assets'] ?? '';
}
echo '</main>';
if ($ac_page_data) {
    // Keep page-specific animation scripts and use shared editable footer markup.
    $ac_after=$ac_page_data['after'];
    $ac_home_after=ac_catalogue()['pages']['accueil']['after'];
    preg_match('~<footer\b.*?</footer>~s',$ac_after,$ac_footer);
    preg_match('~<footer\b.*?</footer>~s',ac_global_markup('footer',$ac_home_after),$ac_global_footer);
    if ($ac_footer && $ac_global_footer) $ac_after=str_replace($ac_footer[0],$ac_global_footer[0],$ac_after);
    echo $ac_after;
}
wp_footer();
?></body></html>
