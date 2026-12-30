<?php
if (!defined('WP_CLI')) exit;
$directory=getenv('AC_NATIVE_DIRECTORY');
if (!$directory) throw new RuntimeException('Missing private validation directory.');
$source=json_decode(file_get_contents($directory.'/pages-native.json'),true);
$serialized=json_decode(file_get_contents($directory.'/serialized.json'),true);
if (!empty($serialized['invalid'])) throw new RuntimeException('Invalid block serialization.');
function ac_native_document($html) {
    $doc=new DOMDocument('1.0','UTF-8'); libxml_use_internal_errors(true);
    $doc->loadHTML('<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>');
    return $doc;
}
function ac_native_text($html) {
    $doc=ac_native_document($html); $xpath=new DOMXPath($doc);
    foreach(iterator_to_array($xpath->query('//script | //style')) as $node) $node->parentNode->removeChild($node);
    $parts=[];
    foreach($xpath->query('//body//text()') as $node) if(trim($node->nodeValue)!=='') $parts[]=trim($node->nodeValue);
    return preg_replace('/\s+/u',' ',implode(' ',$parts));
}
function ac_native_images($html) {
    $doc=ac_native_document($html); $urls=[];
    foreach($doc->getElementsByTagName('img') as $image) $urls[]=$image->getAttribute('src');
    sort($urls); return $urls;
}
$sourceById=[]; foreach($source as $page) $sourceById[$page['ID']]=$page;
$rendered=[];
foreach($serialized['pages'] as $page) {
    $original=$sourceById[$page['ID']]['html'];
    $html=do_blocks($page['content']).$page['assets'];
    $textBefore=ac_native_text($original); $textAfter=ac_native_text($html);
    if ($textBefore!==$textAfter) {
        file_put_contents($directory.'/text-before-'.$page['slug'].'.txt',$textBefore);
        file_put_contents($directory.'/text-after-'.$page['slug'].'.txt',$textAfter);
        throw new RuntimeException('Text differs: '.$page['slug']);
    }
    if (ac_native_images($original)!==ac_native_images($html)) throw new RuntimeException('Images differ: '.$page['slug']);
    $rendered[$page['slug']]=$html;
    WP_CLI::log('OK '.$page['slug'].' : texte et images conservés.');
}
file_put_contents($directory.'/native-rendered.json',wp_json_encode($rendered,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
file_put_contents($directory.'/native-validated.sha256',hash_file('sha256',$directory.'/serialized.json'));
WP_CLI::success(count($rendered).' pages converties vérifiées avant publication.');
