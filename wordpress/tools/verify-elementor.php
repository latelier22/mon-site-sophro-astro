<?php
if (!defined('WP_CLI')) exit;
$catalogue = ac_catalogue();
foreach ($catalogue['blocks'] as $id=>$block) {
    $settings=[];
    foreach ($block['fields'] as $key=>$field) $settings[$key]=$field['default'];
    $data=['id'=>'acverify','elType'=>'widget','widgetType'=>'ac_'.$id,'settings'=>$settings];
    $widget=\Elementor\Plugin::$instance->elements_manager->create_element_instance($data);
    if (!$widget || $widget->get_name() !== 'ac_'.$id) throw new RuntimeException('Invalid widget: '.$id);
    foreach ($block['fields'] as $key=>$field) {
        if (!isset($widget->get_controls()[$key])) throw new RuntimeException('Missing control: '.$id.' '.$key);
    }
    ob_start(); $widget->render_content(); $rendered=ob_get_clean();
    if (preg_match('/@@(?:text|image|alt|link)_\d+@@/', $rendered)) throw new RuntimeException('Unresolved token: '.$id);
}
$first_id=array_key_first($catalogue['blocks']);
$first_block=$catalogue['blocks'][$first_id];
$settings=[];
foreach ($first_block['fields'] as $key=>$field) $settings[$key]=$field['default'];
foreach ($first_block['fields'] as $key=>$field) {
    if ($field['kind']==='html') { $settings[$key]='TEST-CONTENU-CLIENTE<script>alert(1)</script>'; break; }
}
$widget=\Elementor\Plugin::$instance->elements_manager->create_element_instance(['id'=>'acedit','elType'=>'widget','widgetType'=>'ac_'.$first_id,'settings'=>$settings]);
ob_start(); $widget->render_content(); $rendered=ob_get_clean();
if (strpos($rendered,'TEST-CONTENU-CLIENTE')===false || strpos($rendered,'<script>alert(1)</script>')!==false) throw new RuntimeException('Content edit sanitization failed');
WP_CLI::success('33 widgets rendus, contrôles présents, modification de texte et nettoyage HTML vérifiés sans modifier les pages.');
