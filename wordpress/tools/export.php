<?php
// Run after `npm run build`. The generated catalogue is trusted theme source.
$root = dirname(__DIR__, 2);
$out = dirname(__DIR__) . '/plugin/catalogue';
@mkdir($out, 0775, true);
function html($doc, $node) { return $doc->saveHTML($node); }
function editable($markup) {
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="ac-export">'.$markup.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    $xp = new DOMXPath($doc);
    $fields = [];
    foreach ($xp->query('//*[@id="ac-export"]//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6 or self::p or self::li or self::summary or self::a or self::figcaption or self::label or self::button or self::span]') as $node) {
        if ($xp->query('.//*[self::h1 or self::h2 or self::h3 or self::p or self::li or self::summary or self::a or self::button or self::img or self::input or self::svg or self::span]', $node)->length || !trim($node->textContent)) continue;
        $key = 'text_' . count($fields);
        $value = '';
        foreach ($node->childNodes as $child) $value .= html($doc, $child);
        $fields[$key] = ['kind'=>'html', 'label'=>mb_substr(trim($node->textContent), 0, 65), 'default'=>$value];
        while ($node->firstChild) $node->removeChild($node->firstChild);
        $node->appendChild($doc->createTextNode('@@'.$key.'@@'));
    }
    foreach ($xp->query('//*[@id="ac-export"]//img') as $node) {
        $key = 'image_' . count($fields);
        $fields[$key] = ['kind'=>'media', 'label'=>'Image : '.($node->getAttribute('alt') ?: basename($node->getAttribute('src'))), 'default'=>['url'=>$node->getAttribute('src')]];
        $node->setAttribute('src', '@@'.$key.'@@');
        $node->removeAttribute('srcset');
        $alt = 'alt_'.count($fields);
        $fields[$alt] = ['kind'=>'text', 'label'=>'Description de l’image', 'default'=>$node->getAttribute('alt')];
        $node->setAttribute('alt', '@@'.$alt.'@@');
    }
    foreach ($xp->query('//*[@id="ac-export"]//a[@href]') as $node) {
        $key = 'link_'.count($fields);
        $fields[$key] = ['kind'=>'url', 'label'=>'Destination du lien : '.$node->getAttribute('href'), 'default'=>$node->getAttribute('href')];
        $node->setAttribute('href', '@@'.$key.'@@');
    }
    foreach ($xp->query('//*[@id="ac-export"]//*[@data-calendly-url]') as $node) {
        $key = 'booking_'.count($fields);
        $fields[$key] = ['kind'=>'url', 'label'=>'Lien de prise de rendez-vous', 'default'=>$node->getAttribute('data-calendly-url')];
        $node->setAttribute('data-calendly-url', '@@'.$key.'@@');
    }
    $markup = '';
    foreach ($doc->getElementById('ac-export')->childNodes as $child) $markup .= html($doc, $child);
    return ['html'=>$markup, 'fields'=>$fields];
}
$files = array_merge(glob($root.'/dist/*/index.html'), [$root.'/dist/index.html']);
$catalogue = ['pages'=>[], 'blocks'=>[]];
foreach ($files as $file) {
    $slug = dirname($file) === $root.'/dist' ? 'accueil' : basename(dirname($file));
    if ($slug === 'charte-graphique') continue;
    $source = file_get_contents($file);
    // Bypass legacy cached attachment redirects on the slashless page URLs.
    $source = preg_replace('~href="/(accompagnement|tarifs)"~', 'href="/$1/"', $source);
    preg_match('~<head[^>]*>(.*?)</head>~s', $source, $head);
    preg_match('~<body[^>]*>(.*?)<main([^>]*)>(.*?)</main>(.*?)</body>~s', $source, $body);
    if (!$body) throw new RuntimeException('Main missing: '.$file);
    preg_match('~<title>(.*?)</title>~s', $source, $title);
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8" ?><div id="ac-main">'.$body[3].'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    $ids = [];
    foreach ($doc->getElementById('ac-main')->childNodes as $node) {
        if (!($node instanceof DOMElement)) continue;
        $id = str_replace('-', '_', $slug).'_'.count($ids);
        $block = editable(html($doc, $node));
        $xp = new DOMXPath($doc);
        $heading = $xp->query('.//*[self::h1 or self::h2 or self::h3]', $node)->item(0);
        $block['title'] = mb_substr($heading ? trim($heading->textContent) : $slug.' — section '.(count($ids)+1), 0, 75);
        $catalogue['blocks'][$id] = $block;
        $ids[] = $id;
    }
    $catalogue['pages'][$slug] = [
        'title'=>html_entity_decode(strip_tags($title[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'head'=>preg_replace('~<title>.*?</title>~s', '', $head[1]),
        'before'=>$body[1], 'main_attrs'=>$body[2], 'after'=>$body[4], 'blocks'=>$ids,
    ];
    if ($slug === 'accueil') {
        preg_match('~<footer\b.*?</footer>~s',$body[4],$footer);
        $catalogue['globals'] = ['header'=>editable($body[1]), 'footer'=>editable($footer[0])];
    }
}
file_put_contents($out.'/site.json', json_encode($catalogue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
echo count($catalogue['pages']).' pages, '.count($catalogue['blocks'])." blocs exportés\n";
