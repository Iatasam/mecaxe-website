<?php
// Clean links for every page, collection, product and news article (mecaxe.com/about-us, mecaxe.com/work-gloves,
// mecaxe.com/storm-shift-hi-vis-parka-mx-1109). It sends the same index.html for all of them, with that page's own
// title, description, link and preview picture in the <head>, so Google lists each one as its own page.
require __DIR__ . '/seo-lib.php';

$html = file_get_contents(__DIR__ . '/index.html');
$base = mx_base();
$origin = mx_origin();
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$rel = strpos($path, $base) === 0 ? substr($path, strlen($base)) : ltrim($path, '/');

function mx_redirect($to) {
    header('Location: ' . mx_origin() . mx_base() . $to, true, 301);
    exit;
}

// One level only: /about-us/ -> /about-us
if ($rel !== '' && substr($rel, -1) === '/') {
    $t = trim($rel, '/');
    if ($t !== '' && strpos($t, '/') === false) mx_redirect($t);
}
$rel = trim($rel, '/');

$site = mx_json('data/site.json');
$seo = $site['seo'] ?? [];
preg_match('#<title>(.*?)</title>#s', $html, $tm);
$homeTitle = trim($seo['title'] ?? '') ?: html_entity_decode($tm[1] ?? 'MECAXE INTERNATIONAL', ENT_QUOTES, 'UTF-8');
preg_match('#<meta name="description" content="([^"]*)"#', $html, $dm);
$homeDesc = trim($seo['description'] ?? '') ?: html_entity_decode($dm[1] ?? '', ENT_QUOTES, 'UTF-8');
$suffix = ' | MECAXE INTERNATIONAL';

$status = 200;
$title = $homeTitle; $desc = $homeDesc; $image = ''; $canon = ''; $crumbs = [];
$type = 'website';

if ($rel !== '') {
    $pages = mx_pages($html);
    $alias = mx_aliases();
    if (strpos($rel, '/') !== false) {
        $status = 404;
    } elseif (isset($pages[$rel]) || isset($alias[$rel])) {
        $pid = $alias[$rel] ?? $rel;
        $pg = $pages[$pid] ?? ['title' => ucwords(str_replace('-', ' ', $pid)), 'desc' => ''];
        $title = $pg['title'] . $suffix; $desc = $pg['desc'] ?: $homeDesc; $canon = $pid;
        $crumbs = [[$pg['title'], $pid]];
    } elseif (strpos($rel, 'news-') === 0) {
        $news = mx_news();
        $a = $news[substr($rel, 5)] ?? null;
        if ($a) {
            $title = $a['title'] . $suffix; $desc = mx_short($a['summary'] ?? '') ?: $homeDesc; $image = $a['image'] ?? ''; $canon = $rel; $type = 'article';
            $crumbs = [[$pages['news']['title'] ?? 'News', 'news'], [$a['title'], $rel]];
        } else $status = 404;
    } else {
        $cols = mx_collections();
        $c = $rel;
        if (strpos($c, 'collection-') === 0) $c = substr($c, 11);
        if (isset($cols[$c])) {
            if ($c !== $rel || isset($cols[$c]['canon'])) mx_redirect($cols[$c]['canon'] ?? $c);
            $title = $cols[$c]['name'] . $suffix; $desc = mx_short($cols[$c]['desc']) ?: $homeDesc; $canon = $c;
            $crumbs = [[$cols[$c]['name'], $c]];
        } else {
            $prods = mx_products();
            $id = null;
            if (isset($prods[$rel])) $id = $rel;
            elseif (strpos($rel, 'product-') === 0 && isset($prods[substr($rel, 8)])) $id = substr($rel, 8);
            else foreach ($prods as $k => $p) { if ($p['path'] === $rel || substr($rel, -strlen($k) - 1) === '-' . $k) { $id = $k; break; } }
            if ($id !== null) {
                $p = $prods[$id];
                if ($rel !== $p['path']) mx_redirect($p['path']);   // old or renamed link -> the current one
                $title = $p['name'] . ' (' . $p['sku'] . ')' . $suffix;
                $desc = mx_short($p['desc']) ?: mx_short($p['name'] . ' made by MECAXE INTERNATIONAL in Sialkot, Pakistan. ' . $homeDesc);
                $image = $p['image']; $canon = $p['path']; $type = 'product';
                $crumbs = $p['cat'] ? [[$p['cat'], mx_slugify($p['cat'])], [$p['name'], $p['path']]] : [[$p['name'], $p['path']]];
            } else $status = 404;
        }
    }
}

// ---------- write the <head> ----------
$e = function ($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); };
$url = $origin . $base . $canon;
$headEnd = stripos($html, '</head>');
$head = substr($html, 0, $headEnd);
$body = substr($html, $headEnd);

$head = str_replace('https://mecaxeinternational.com/', $origin . $base, $head);   // the site's own address, wherever it is hosted
$set = function ($re, $val) use (&$head) {   // put a value into a tag (callback, so $ or \\ in a title stay as they are)
    $head = preg_replace_callback($re, function ($m) use ($val) { return $m[1] . $val . $m[2]; }, $head, 1);
};
$set('#(<title>).*?(</title>)#s', $e($title));
$set('#(<meta name="description" content=")[^"]*(")#', $e($desc));
$set('#(<meta property="og:title" content=")[^"]*(")#', $e($title));
$set('#(<meta property="og:description" content=")[^"]*(")#', $e($desc));
$set('#(<meta property="og:type" content=")[^"]*(")#', $e($type === 'product' ? 'website' : $type));
if ($image !== '') $set('#(<meta property="og:image" content=")[^"]*(")#', $e(mx_abs($image)));

$add = "\n" . '<meta name="mx-route" content="path"><meta name="mx-base" content="' . $e($base) . '">';
if ($status === 404) $add .= "\n" . '<meta name="robots" content="noindex"><base href="' . $e($base) . '">';   // a wrong deep link still shows the site properly
else $add .= "\n" . '<link rel="canonical" href="' . $e($url) . '">' . "\n" . '<meta property="og:url" content="' . $e($url) . '">';
if ($status === 200 && $crumbs) {
    $items = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $origin . $base]];
    foreach ($crumbs as $i => $c) $items[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $c[0], 'item' => $origin . $base . $c[1]];
    $add .= "\n" . '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}
$set('#(</title>)()#', $add);

http_response_code($status);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=300');
echo $head, $body;
