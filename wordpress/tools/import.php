<?php
// Execute only against the dedicated staging WordPress: wp eval-file tools/import.php.
if (!defined('WP_CLI')) exit;
if (get_posts(['post_type'=>'page','post_status'=>'any','meta_key'=>'_ac_native_version','numberposts'=>1])) {
    throw new RuntimeException('Pages already use the native WordPress editor. The legacy Elementor import is disabled.');
}
$catalogue = ac_catalogue();
$media = [];
add_filter('intermediate_image_sizes_advanced', '__return_empty_array');
require_once ABSPATH.'wp-admin/includes/image.php';
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ABSPATH.'images', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!preg_match('/\.(webp|png|jpe?g)$/i', $file->getFilename())) continue;
    $path = substr($file->getPathname(), strlen(ABSPATH)-1);
    $existing = get_posts(['post_type'=>'attachment', 'meta_key'=>'_ac_original', 'meta_value'=>$path, 'numberposts'=>1]);
    if ($existing) { $id=$existing[0]->ID; }
    else {
        $upload = wp_upload_bits($file->getFilename(), null, file_get_contents($file->getPathname()));
        if ($upload['error']) throw new RuntimeException($upload['error']);
        $type = wp_check_filetype($upload['file']);
        $id = wp_insert_attachment(['post_mime_type'=>$type['type'], 'post_title'=>pathinfo($file->getFilename(), PATHINFO_FILENAME), 'post_status'=>'inherit'], $upload['file']);
        update_post_meta($id, '_ac_original', $path);
        wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $upload['file']));
    }
    // Attachments and pages otherwise compete for slugs such as /accompagnement/.
    wp_update_post(['ID'=>$id, 'post_name'=>'ac-image-'.$id]);
    $media[$path] = ['id'=>$id, 'url'=>wp_get_attachment_url($id)];
}
function ac_element($id, $block, $media) {
    $settings = [];
    foreach ($block['fields'] as $key=>$field) {
        $value = $field['default'];
        if ($field['kind'] === 'media') $value = $media[$value['url']] ?? $value;
        $settings[$key] = $value;
    }
    return ['id'=>substr(md5($id),0,8), 'elType'=>'widget', 'widgetType'=>'ac_'.$id, 'settings'=>$settings, 'elements'=>[]];
}
function ac_save_elementor($id, $elements) {
    update_post_meta($id, '_elementor_edit_mode', 'builder');
    update_post_meta($id, '_elementor_template_type', 'wp-page');
    update_post_meta($id, '_elementor_version', ELEMENTOR_VERSION);
    update_post_meta($id, '_elementor_data', wp_slash(wp_json_encode($elements)));
}
foreach ($catalogue['pages'] as $slug=>$page) {
    $imported = get_posts(['post_type'=>'page','meta_key'=>'_ac_source','meta_value'=>$slug,'numberposts'=>1]);
    $existing = $imported ? $imported[0] : get_page_by_path($slug, OBJECT, ['page']);
    if ($existing && !get_post_meta($existing->ID, '_ac_source', true)) throw new RuntimeException('Unrelated page exists: '.$slug);
    $id = wp_insert_post(['ID'=>$existing ? $existing->ID : 0, 'post_type'=>'page', 'post_status'=>'publish', 'post_name'=>$slug, 'post_title'=>$page['title']], true);
    if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
    update_post_meta($id, '_ac_source', $slug);
    $elements = [];
    foreach ($page['blocks'] as $block_id) $elements[] = ac_element($block_id, $catalogue['blocks'][$block_id], $media);
    ac_save_elementor($id, $elements);
    if ($slug === 'accueil') { update_option('show_on_front','page'); update_option('page_on_front',$id); }
    $templates = get_posts(['post_type'=>'elementor_library', 'meta_key'=>'_ac_model', 'meta_value'=>'page_'.$slug, 'numberposts'=>1]);
    $template = wp_insert_post(['ID'=>$templates ? $templates[0]->ID : 0, 'post_type'=>'elementor_library', 'post_status'=>'publish', 'post_title'=>'Alexandra — Page — '.$slug]);
    ac_save_elementor($template, $elements);
    update_post_meta($template, '_elementor_template_type', 'page');
    update_post_meta($template, '_ac_model', 'page_'.$slug);
    wp_set_object_terms($template, 'page', 'elementor_library_type');
}
foreach ($catalogue['blocks'] as $block_id=>$block) {
    $templates = get_posts(['post_type'=>'elementor_library','meta_key'=>'_ac_model','meta_value'=>$block_id,'numberposts'=>1]);
    $id = wp_insert_post(['ID'=>$templates ? $templates[0]->ID : 0, 'post_type'=>'elementor_library','post_status'=>'publish','post_title'=>'Alexandra — Bloc — '.$block['title']]);
    ac_save_elementor($id, [ac_element($block_id, $block, $media)]);
    update_post_meta($id, '_elementor_template_type', 'section');
    update_post_meta($id, '_ac_model', $block_id);
    wp_set_object_terms($id, 'section', 'elementor_library_type');
}
update_option('blog_public', 0);
update_option('elementor_disable_color_schemes', 'yes');
update_option('elementor_disable_typography_schemes', 'yes');
update_option('permalink_structure', '/%postname%/');
flush_rewrite_rules();
\Elementor\Plugin::$instance->files_manager->clear_cache();
WP_CLI::success(count($catalogue['pages']).' pages, '.count($catalogue['blocks']).' modèles de blocs, '.count($media).' images.');
