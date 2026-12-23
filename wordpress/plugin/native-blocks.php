<?php
defined('ABSPATH') || exit;
function ac_native_registry() {
    static $data;
    if ($data===null) {
        $file=__DIR__.'/catalogue/native-layouts.json';
        $data=is_file($file) ? json_decode(file_get_contents($file),true) : ['layouts'=>[],'pages'=>[],'patterns'=>[]];
    }
    return $data;
}
add_filter('register_block_type_args',function($args,$name) {
    if (strpos($name,'core/')===0) $args['attributes']['acLayout']=['type'=>'string'];
    return $args;
},10,2);
function ac_native_inner_html($node) {
    $value=''; foreach($node->childNodes as $child) $value.=$node->ownerDocument->saveHTML($child); return $value;
}
function ac_native_tag($tag,$attrs,$content,$key='') {
    if ($key) $attrs['data-ac-native-node']=$key;
    $html='<'.$tag;
    foreach($attrs as $name=>$value) {
        // Definitions are trusted plugin assets; content comes from native blocks.
        if (!preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:.-]*$/',$name) || strpos(strtolower($name),'on')===0) continue;
        $html.=' '.$name.'="'.esc_attr($value).'"';
    }
    $html.='>';
    if (in_array($tag,['img','input','br','hr','source','wbr'],true)) return $html;
    return $html.$content.'</'.$tag.'>';
}
function ac_native_container_markup($definition,$nodes,$summary='') {
    if (isset($definition['inner'])) {
        $inside=($definition['prefix'] ?? '').ac_native_container_markup($definition['inner'],$nodes).($definition['tail'] ?? '');
    } else {
        $inside=$summary;
        foreach($nodes as $node) {
            $key=$node instanceof DOMElement ? $node->getAttribute('data-ac-native-node') : '';
            if ($key) $inside.=$definition['before'][$key] ?? '';
            $inside.=$node->ownerDocument->saveHTML($node);
        }
        $inside.=$definition['tail'] ?? '';
    }
    return ac_native_tag($definition['tag'],$definition['attrs'],$inside,$definition['key']);
}
add_filter('render_block',function($content,$block) {
    $id=$block['attrs']['acLayout'] ?? '';
    $definition=ac_native_registry()['layouts'][$id] ?? null;
    if (!$definition || $content==='') return $content;
    $doc=new DOMDocument('1.0','UTF-8');
    $previous=libxml_use_internal_errors(true);
    $doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$content.'</body></html>');
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    $body=$doc->getElementsByTagName('body')->item(0);
    $root=null;
    foreach($body->childNodes as $node) if ($node instanceof DOMElement && !in_array($node->tagName,['style','link'],true)) { $root=$node; break; }
    if (!$root) return $content;
    $kind=$definition['kind'];
    if ($kind==='container' || $kind==='details') {
        $holder=$root;
        $elements=[]; foreach($root->childNodes as $node) if($node instanceof DOMElement) $elements[]=$node;
        if (count($elements)===1 && strpos($elements[0]->getAttribute('class'),'wp-block-group__inner-container')!==false) $holder=$elements[0];
        $nodes=[]; $summary='';
        foreach($holder->childNodes as $node) {
            if ($kind==='details' && $node instanceof DOMElement && $node->tagName==='summary') {
                $summary=ac_native_tag('summary',$definition['summaryAttrs'] ?? [],ac_native_inner_html($node));
                continue;
            }
            if ($node instanceof DOMText && trim($node->textContent)==='') continue;
            $nodes[]=$node;
        }
        if ($kind==='details') {
            if ($root->hasAttribute('open')) $definition['attrs']['open']='';
            else unset($definition['attrs']['open']);
        }
        if ($root->hasAttribute('style')) $definition['attrs']['style']=($definition['attrs']['style'] ?? '').';'.$root->getAttribute('style');
        return ac_native_container_markup($definition,$nodes,$summary);
    }
    $attrs=$definition['attrs']; $tag=$definition['tag'];
    if ($kind==='image') {
        $image=$root->tagName==='img' ? $root : $root->getElementsByTagName('img')->item(0);
        if (!$image) return $content;
        foreach(['src','alt','srcset','sizes','width','height'] as $attr) {
            if ($image->hasAttribute($attr)) $attrs[$attr]=$image->getAttribute($attr);
            elseif (in_array($attr,['srcset','sizes'],true)) unset($attrs[$attr]);
        }
        return ac_native_tag('img',$attrs,'',$id);
    }
    if ($kind==='link') {
        $link=$root->tagName==='a' ? $root : $root->getElementsByTagName('a')->item(0);
        if (!$link) return $content;
        $attrs[$tag==='button' ? 'data-calendly-url' : 'href']=$link->getAttribute('href');
        if ($tag==='button') $attrs['type']='button';
        return ac_native_tag($tag,$attrs,ac_native_inner_html($link),$id);
    }
    if ($kind==='heading' && preg_match('/^h[1-6]$/',$root->tagName)) $tag=$root->tagName;
    if ($root->hasAttribute('style')) $attrs['style']=($attrs['style'] ?? '').';'.$root->getAttribute('style');
    return ac_native_tag($tag,$attrs,ac_native_inner_html($root),$id);
},1000,2);

function ac_native_editor_schema_script() {
    return "wp.hooks.addFilter('blocks.registerBlockType','alexandra/native-layout',function(settings,name){if(name.indexOf('core/')===0){settings.attributes=Object.assign({},settings.attributes,{acLayout:{type:'string'}});}return settings;});";
}
add_action('enqueue_block_editor_assets',function() {
    wp_add_inline_script('wp-blocks',ac_native_editor_schema_script(),'after');
    wp_enqueue_script('ac-native-editor',plugins_url('native-editor.js',__FILE__),['wp-blocks','wp-block-editor','wp-hooks','wp-element','wp-data','wp-dom-ready','wp-preferences'],'0.2.0',true);
    $layouts=[];
    foreach(ac_native_registry()['layouts'] as $id=>$layout) {
        $attrs=[];
        foreach($layout['attrs'] as $key=>$value) if(strpos($key,'data-astro-')===0 || $key==='style') $attrs[$key]=$value;
        $layouts[$id]=$attrs;
    }
    wp_add_inline_script('ac-native-editor','window.acNativeEditorLayouts='.wp_json_encode($layouts).';','before');
});
add_action('init',function() {
    if (!function_exists('register_block_pattern')) return;
    register_block_pattern_category('alexandra',['label'=>'Alexandra — modèles du site']);
    foreach(ac_native_registry()['patterns'] ?? [] as $id=>$pattern) register_block_pattern('alexandra/'.$id,$pattern+['categories'=>['alexandra'],'viewportWidth'=>1280]);
},20);
add_filter('use_block_editor_for_post',function($enabled,$post) {
    return get_post_meta($post->ID,'_ac_native_version',true) ? true : $enabled;
},20,2);
