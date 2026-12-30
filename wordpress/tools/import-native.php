<?php
if (!defined('WP_CLI')) exit;
$directory=getenv('AC_NATIVE_DIRECTORY');
$mode=getenv('AC_NATIVE_MODE') ?: 'draft';
if (!$directory || !in_array($mode,['draft','publish'],true)) throw new RuntimeException('Specify a private migration directory and draft or publish mode.');
$data=json_decode(file_get_contents($directory.'/serialized.json'),true,512,JSON_THROW_ON_ERROR);
if (!empty($data['invalid'])) throw new RuntimeException('Invalid block serialization.');
if (!is_file($directory.'/native-validated.sha256') || trim(file_get_contents($directory.'/native-validated.sha256'))!==hash_file('sha256',$directory.'/serialized.json')) throw new RuntimeException('Validate the exact converted content before importing.');
function ac_native_save_content($id,$content,$source) {
    $result=wp_update_post(['ID'=>$id,'post_content'=>wp_slash($content)],true);
    if (is_wp_error($result)) throw new RuntimeException($result->get_error_message());
    if (get_post($id)->post_content!==$content) throw new RuntimeException('Stored content does not match the conversion.');
    update_post_meta($id,'_ac_source',$source);
    update_post_meta($id,'_ac_native_version','1');
    delete_post_meta($id,'_elementor_edit_mode');
}
if ($mode==='draft') {
    foreach($data['pages'] as $page) if($page['slug']==='accueil') {
        $id=wp_insert_post(['post_type'=>'page','post_status'=>'draft','post_title'=>'Essai — Accueil en blocs WordPress'],true);
        if (is_wp_error($id)) throw new RuntimeException($id->get_error_message());
        ac_native_save_content($id,$page['content'],'accueil');
        update_post_meta($id,'_ac_native_test',1);
        file_put_contents($directory.'/draft-id.txt',(string)$id);
        WP_CLI::success('Brouillon de contrôle créé : '.$id);
        return;
    }
    throw new RuntimeException('Homepage missing.');
}
$original=json_decode(file_get_contents($directory.'/pages-native.json'),true,512,JSON_THROW_ON_ERROR);
$byId=[]; foreach($original as $page) $byId[$page['ID']]=$page;
// Refuse to overwrite edits made while preparing the conversion.
foreach($data['pages'] as $page) {
    $post=get_post($page['ID']); $before=$byId[$page['ID']];
    if (get_post_meta($post->ID,'_ac_native_version',true)) throw new RuntimeException('Already converted: '.$page['slug']);
    $elementor=json_decode(get_post_meta($post->ID,'_elementor_data',true) ?: '[]',true);
    if ($post->post_content!==$before['content'] || $post->post_modified!==$before['modified'] || $elementor!==$before['elementor']) throw new RuntimeException('New edits detected; re-export this page: '.$page['slug']);
}
foreach($data['pages'] as $page) {
    ac_native_save_content($page['ID'],$page['content'],$byId[$page['ID']]['source']);
    WP_CLI::log('Converti : '.$page['slug']);
}
flush_rewrite_rules(false);
WP_CLI::success(count($data['pages']).' pages enregistrées en blocs WordPress natifs.');
