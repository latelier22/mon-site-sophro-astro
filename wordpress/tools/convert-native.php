<?php
// Offline: convert the current rendered pages, not the initial Astro defaults.
if (PHP_SAPI!=='cli' || $argc!==3) exit(1);
libxml_use_internal_errors(true);
$pages=json_decode(file_get_contents($argv[1]),true,512,JSON_THROW_ON_ERROR);
$media=json_decode(file_get_contents(dirname($argv[1]).'/media.json'),true,512,JSON_THROW_ON_ERROR);
$layouts=[]; $counter=0; $scope='';
function ac_inner($node) { $html=''; foreach($node->childNodes as $child) $html.=$node->ownerDocument->saveHTML($child); return $html; }
function ac_attrs($node) { $attrs=[]; foreach($node->attributes as $attr) $attrs[$attr->name]=$attr->value; return $attrs; }
function ac_excerpt($text,$length=60) { return mb_substr(preg_replace('/\s+/u',' ',trim($text)),0,$length); }
function ac_name($node,$kind) {
    $text=ac_excerpt($node->textContent);
    if ($kind==='image') return 'Image — '.($node->getAttribute('alt') ?: basename(parse_url($node->getAttribute('src'),PHP_URL_PATH) ?: 'Photo'));
    if ($kind==='heading') return 'Titre — '.$text;
    if ($kind==='text') return ($node->nodeName==='li' ? 'Élément — ' : 'Texte — ').$text;
    if ($kind==='link') return 'Bouton — '.$text;
    if ($kind==='details') return 'Déplier — '.$text;
    $heading=(new DOMXPath($node->ownerDocument))->query('.//*[self::h1 or self::h2 or self::h3]',$node)->item(0);
    $class=$node->getAttribute('class');
    $prefix=strpos($class,'grid')!==false ? 'Colonnes' : (strpos($class,'soft-card')!==false ? 'Carte' : ($node->nodeName==='section' ? 'Section' : 'Groupe'));
    if ($heading) return $prefix.' — '.ac_excerpt($heading->textContent);
    if (strpos($class,'image')!==false || strpos($class,'photo')!==false || strpos($class,'portrait')!==false) return 'Cadre photo';
    if (strpos($class,'flex')!==false) return 'Boutons et liens';
    if ($node->nodeName==='ul' || $node->nodeName==='ol') return 'Liste';
    return $prefix;
}
function ac_descriptor($node) {
    global $layouts,$counter,$scope,$media;
    if (!($node instanceof DOMElement)) return null;
    $tag=strtolower($node->tagName);
    if ($tag==='img' && $node->getAttribute('src')==='') return null;
    if (in_array($tag,['script','style','svg','input','textarea','select','iframe','noscript','hr','br'],true)) return null;
    // Technical controls contain no text or photo for the client to edit.
    if ($tag==='button' && !$node->hasAttribute('data-calendly-url') && ($node->hasAttribute('data-next') || $node->hasAttribute('data-prev') || $node->hasAttribute('data-close-lightbox') || $node->hasAttribute('data-open-modal') || $node->hasAttribute('data-dot') || $node->getAttribute('type')==='submit')) return null;
    $id=$scope.'_'.(++$counter);
    $kind='container'; $name='core/group'; $attrs=[]; $children=[];
    if (preg_match('/^h[1-6]$/',$tag)) { $kind='heading'; $name='core/heading'; $attrs=['level'=>(int)substr($tag,1),'content'=>ac_inner($node)]; }
    elseif ($tag==='img') {
        $kind='image'; $name='core/image'; $url=$node->getAttribute('src');
        $attrs=['url'=>$url,'alt'=>$node->getAttribute('alt'),'sizeSlug'=>'full','linkDestination'=>'none'];
        if (isset($media[$url])) $attrs['id']=$media[$url];
    } elseif (($tag==='a' || $tag==='button') && !(new DOMXPath($node->ownerDocument))->query('.//img | .//h1 | .//h2 | .//h3 | .//div | .//svg',$node)->length) {
        $kind='link'; $name='core/button'; $attrs=['text'=>ac_inner($node),'url'=>$node->getAttribute($tag==='button' ? 'data-calendly-url' : 'href')];
    } elseif ($tag==='details') {
        $kind='details'; $name='core/details';
        $summary=(new DOMXPath($node->ownerDocument))->query('./summary',$node)->item(0);
        $attrs=['summary'=>$summary ? ac_inner($summary) : 'Lire la suite','showContent'=>$node->hasAttribute('open')];
    } elseif (trim($node->textContent)!=='' && !(new DOMXPath($node->ownerDocument))->query('.//*[self::div or self::section or self::article or self::p or self::h1 or self::h2 or self::h3 or self::ul or self::ol or self::li or self::img or self::script or self::style or self::svg or self::button or self::input or self::textarea or self::iframe or self::details]',$node)->length && !in_array($tag,['ul','ol','form'],true)) {
        $kind='text'; $name=$tag==='li' ? 'core/list-item' : 'core/paragraph'; $attrs=['content'=>ac_inner($node)];
    }
    $definition=['key'=>$id,'tag'=>$tag,'attrs'=>ac_attrs($node),'kind'=>$kind];
    if ($kind==='container' || $kind==='details') {
        if ($tag==='ul' || $tag==='ol') { $name='core/list'; $attrs=['ordered'=>$tag==='ol']; }
        $before=[]; $pending='';
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($kind==='details' && $child instanceof DOMElement && $child->nodeName==='summary') { $definition['summaryAttrs']=ac_attrs($child); continue; }
            $converted=ac_descriptor($child);
            if ($converted) { $before[$converted['attributes']['acLayout']]=$pending; $pending=''; $children[]=$converted; }
            else $pending.=$node->ownerDocument->saveHTML($child);
        }
        if (!$children && $kind!=='details') return null;
        if ($name==='core/list') foreach($children as $child) if($child['name']!=='core/list-item') { $name='core/group'; break; }
        $definition['before']=$before; $definition['tail']=$pending;
        // Collapse purely structural chains in List View, retaining their markup.
        if ($name==='core/group' && count($children)===1 && $children[0]['name']==='core/group') {
            $child=$children[0]; $childId=$child['attributes']['acLayout'];
            $definition['inner']=$layouts[$childId];
            $definition['prefix']=$before[$childId] ?? '';
            $children=$child['innerBlocks'];
            $deepClass=$child['attributes']['className'] ?? '';
        }
        if ($name==='core/group') $attrs=['layout'=>['type'=>'default']];
    }
    $class=$node->getAttribute('class');
    if (isset($deepClass)) $class=trim($class.' '.$deepClass);
    if ($class!=='') $attrs['className']=$class;
    if ($name==='core/group') $attrs['tagName']='div';
    $attrs['acLayout']=$id;
    $attrs['metadata']=['name'=>ac_name($node,$kind)];
    $layouts[$id]=$definition;
    return ['name'=>$name,'attributes'=>$attrs,'innerBlocks'=>$children];
}
$convertedPages=[];
foreach($pages as $page) {
    $scope=str_replace('-','_',$page['source']); $counter=0;
    $doc=new DOMDocument('1.0','UTF-8');
    $doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body><div id="ac-convert-root">'.$page['html'].'</div></body></html>');
    $xpath=new DOMXPath($doc);
    // Elementor's editor wrappers must not appear in the WordPress tree.
    $wrappers=$xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," elementor ") or contains(concat(" ",normalize-space(@class)," ")," elementor-widget ") or contains(concat(" ",normalize-space(@class)," ")," elementor-widget-container ")]');
    foreach(array_reverse(iterator_to_array($wrappers)) as $wrapper) {
        while($wrapper->firstChild) $wrapper->parentNode->insertBefore($wrapper->firstChild,$wrapper);
        $wrapper->parentNode->removeChild($wrapper);
    }
    $blocks=[]; $assets='';
    foreach(iterator_to_array($doc->getElementById('ac-convert-root')->childNodes) as $node) {
        $block=ac_descriptor($node);
        if ($block) $blocks[]=$block;
        elseif ($node instanceof DOMElement) $assets.=$doc->saveHTML($node);
    }
    if (!$blocks) throw new RuntimeException('Empty page: '.$page['source']);
    $convertedPages[]=['ID'=>$page['ID'],'slug'=>$page['slug'],'title'=>$page['title'],'blocks'=>$blocks,'assets'=>$assets];
}
file_put_contents($argv[2],json_encode(['pages'=>$convertedPages,'layouts'=>$layouts],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
echo count($convertedPages).' pages, '.count($layouts)." éléments WordPress préparés.\n";
