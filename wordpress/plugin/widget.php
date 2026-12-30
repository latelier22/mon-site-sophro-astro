<?php
defined('ABSPATH') || exit;
class AC_Astro_Widget extends \Elementor\Widget_Base {
    private $block_id;
    public function __construct($data = [], $args = null, $block_id = '') {
        $this->block_id = $block_id ?: preg_replace('/^ac_/', '', $data['widgetType'] ?? '');
        parent::__construct($data, $args);
    }
    public function get_name() { return 'ac_'.$this->block_id; }
    public function get_title() { return ac_catalogue()['blocks'][$this->block_id]['title']; }
    public function get_icon() { return 'eicon-post-content'; }
    public function get_categories() { return ['alexandra']; }
    protected function register_controls() {
        $this->start_controls_section('content', ['label'=>'Contenu du modèle']);
        foreach (ac_catalogue()['blocks'][$this->block_id]['fields'] as $key=>$field) {
            $types = ['html'=>\Elementor\Controls_Manager::WYSIWYG, 'media'=>\Elementor\Controls_Manager::MEDIA, 'text'=>\Elementor\Controls_Manager::TEXT, 'url'=>\Elementor\Controls_Manager::TEXT];
            $this->add_control($key, ['label'=>$field['label'], 'type'=>$types[$field['kind']], 'default'=>$field['default'], 'label_block'=>true]);
        }
        $this->end_controls_section();
    }
    protected function render() {
        $block = ac_catalogue()['blocks'][$this->block_id];
        $settings = $this->get_settings_for_display();
        $replace = [];
        foreach ($block['fields'] as $key=>$field) {
            $value = $settings[$key] ?? $field['default'];
            if ($field['kind'] === 'html') {
                // Keep phrasing markup only: the surrounding layout belongs to the model.
                $value = wp_kses($value, ['strong'=>[], 'em'=>[], 'b'=>[], 'i'=>[], 'br'=>[], 'u'=>[], 's'=>[], 'a'=>['href'=>[], 'title'=>[], 'target'=>[], 'rel'=>[]]]);
            } elseif ($field['kind'] === 'media') $value = esc_url($value['url'] ?? '');
            elseif ($field['kind'] === 'url') $value = esc_url($value);
            else $value = esc_attr($value);
            $replace['@@'.$key.'@@'] = $value;
        }
        echo strtr($block['html'], $replace); // Bundled markup, sanitized editable fields.
    }
}
