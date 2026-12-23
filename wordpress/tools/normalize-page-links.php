<?php
// Update only the two legacy link destinations; preserve all editorial changes.
if (!defined('WP_CLI')) exit;
function ac_normalize_page_links($value) {
    if (is_array($value)) return array_map('ac_normalize_page_links', $value);
    return $value === '/accompagnement' || $value === '/tarifs' ? $value.'/' : $value;
}
$updated=0;
foreach (get_posts(['post_type'=>['page','elementor_library'], 'post_status'=>'any', 'numberposts'=>-1]) as $post) {
    $raw=get_post_meta($post->ID, '_elementor_data', true);
    if (!$raw) continue;
    $data=json_decode($raw,true);
    if (!is_array($data)) continue;
    $normalized=ac_normalize_page_links($data);
    if ($normalized !== $data) {
        update_post_meta($post->ID,'_elementor_data',wp_slash(wp_json_encode($normalized)));
        $updated++;
    }
}
$mods=get_theme_mods();
foreach ($mods ?: [] as $key=>$value) {
    $normalized=ac_normalize_page_links($value);
    if ($normalized !== $value) set_theme_mod($key,$normalized);
}
\Elementor\Plugin::$instance->files_manager->clear_cache();
WP_CLI::success($updated.' pages/modèles : liens normalisés, contenu conservé.');
