<?php
if (!defined('WP_CLI')) exit;
$target=getenv('AC_EDITOR_EXPORT');
if (!$target || !is_dir(dirname($target))) throw new RuntimeException('A private output directory is required.');
umask(0077);
$data=[];
foreach (get_posts(['post_type'=>'page','post_status'=>'any','numberposts'=>-1]) as $post) {
    if (!get_post_meta($post->ID,'_ac_source',true)) continue;
    $data[]=[
        'ID'=>$post->ID,'slug'=>$post->post_name,'title'=>$post->post_title,
        'content'=>$post->post_content,'modified'=>$post->post_modified,
        'source'=>get_post_meta($post->ID,'_ac_source',true),
        'elementor'=>json_decode(get_post_meta($post->ID,'_elementor_data',true) ?: '[]',true),
        'html'=>class_exists('Elementor\\Plugin') ? \Elementor\Plugin::$instance->frontend->get_builder_content_for_display($post->ID) : $post->post_content,
    ];
}
file_put_contents($target,wp_json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));
chmod($target,0600);
$media=[];
foreach (get_posts(['post_type'=>'attachment','post_status'=>'inherit','numberposts'=>-1]) as $attachment) {
    $media[wp_get_attachment_url($attachment->ID)]=$attachment->ID;
    $original=get_post_meta($attachment->ID,'_ac_original',true);
    if ($original) $media[$original]=$attachment->ID;
}
file_put_contents(dirname($target).'/media.json',wp_json_encode($media,JSON_UNESCAPED_SLASHES));
WP_CLI::success(count($data).' pages exportées avec leur état éditorial actuel.');
