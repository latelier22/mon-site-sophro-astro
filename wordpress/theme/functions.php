<?php
defined('ABSPATH') || exit;
add_action('after_setup_theme', function() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('elementor');
    add_theme_support('editor-styles');
    add_theme_support('align-wide');
    add_theme_support('responsive-embeds');
    add_editor_style(['editor-base.css','editor.css']);
});
add_action('wp_enqueue_scripts', function() {
    foreach (glob(ABSPATH.'_astro/*.css') as $file) {
        wp_enqueue_style('ac-'.md5(basename($file)), home_url('/_astro/'.basename($file)), [], filemtime($file));
    }
    wp_enqueue_style('alexandra-theme', get_stylesheet_uri(), [], '0.1.0');
});
add_filter('elementor/frontend/print_google_fonts', '__return_false');
// Elementor's global typography/colors would override the original Astro palette.
add_filter('elementor/hello-theme/page_title', '__return_false');

add_action('customize_register', function($customizer) {
    if (!function_exists('ac_catalogue')) return;
    foreach (ac_catalogue()['globals'] ?? [] as $area=>$block) {
        $section='ac_'.$area;
        $customizer->add_section($section, ['title'=>$area==='header' ? 'Alexandra — En-tête' : 'Alexandra — Pied de page', 'priority'=>30]);
        foreach ($block['fields'] as $key=>$field) {
            $setting=$section.'_'.$key;
            $default=$field['kind']==='media' ? $field['default']['url'] : $field['default'];
            $sanitize=$field['kind']==='url' || $field['kind']==='media' ? 'esc_url_raw' : ($field['kind']==='html' ? 'wp_kses_post' : 'sanitize_text_field');
            $customizer->add_setting($setting, ['default'=>$default, 'sanitize_callback'=>$sanitize, 'capability'=>'edit_theme_options']);
            $args=['label'=>$field['label'], 'section'=>$section, 'settings'=>$setting];
            if ($field['kind']==='media') $customizer->add_control(new WP_Customize_Image_Control($customizer,$setting,$args));
            else $customizer->add_control($setting,$args+['type'=>$field['kind']==='html' ? 'textarea' : ($field['kind']==='url' ? 'url' : 'text')]);
        }
    }
});

function ac_global_markup($area, $fallback) {
    $block=ac_catalogue()['globals'][$area] ?? null;
    if (!$block) return $fallback;
    $replace=[];
    foreach ($block['fields'] as $key=>$field) {
        $default=$field['kind']==='media' ? $field['default']['url'] : $field['default'];
        $value=get_theme_mod('ac_'.$area.'_'.$key,$default);
        if ($field['kind']==='html') $value=wp_kses_post($value);
        elseif ($field['kind']==='media' || $field['kind']==='url') $value=esc_url($value);
        else $value=esc_attr($value);
        $replace['@@'.$key.'@@']=$value;
    }
    return strtr($block['html'],$replace);
}
