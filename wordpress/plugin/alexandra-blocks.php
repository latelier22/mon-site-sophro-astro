<?php
/**
 * Plugin Name: Alexandra — Blocs WordPress et modèles
 * Description: Blocs du site original, avec textes, images et liens modifiables.
 * Version: 0.1.0
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/native-blocks.php';
function ac_catalogue() {
    static $data;
    return $data ?? ($data = json_decode(file_get_contents(__DIR__.'/catalogue/site.json'), true));
}
add_action('elementor/elements/categories_registered', function($manager) {
    $manager->add_category('alexandra', ['title'=>'Alexandra — modèles du site', 'icon'=>'fa fa-leaf']);
});
add_action('elementor/widgets/register', function($manager) {
    require_once __DIR__.'/widget.php';
    foreach (ac_catalogue()['blocks'] as $id=>$block) $manager->register(new AC_Astro_Widget([], null, $id));
});
// A staging site must never send real messages from the copied contact form.
add_action('template_redirect', function() {
    if (!is_admin()) header('X-Robots-Tag: noindex, nofollow', true);
});
add_filter('pre_wp_mail', '__return_false');
add_action('wp_body_open', function() {
    echo '<div style="padding:8px;text-align:center;background:#6f4a3a;color:white;font:14px sans-serif">Site de test — les formulaires et les e-mails sont désactivés.</div>';
});
add_action('wp_footer', function() {
    echo '<script>document.querySelectorAll("form[action=\"/contact.php\"]").forEach(form=>{form.addEventListener("submit",e=>e.preventDefault());form.querySelectorAll("[type=submit]").forEach(button=>{button.disabled=true;button.textContent="Envoi désactivé sur le site de test";});});</script>';
});
