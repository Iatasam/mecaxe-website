<?php
// sitemap.xml for Google: the home page, every page, collection, product and news article. Built from the data files,
// so it is always up to date with the CMS.
require __DIR__ . '/seo-lib.php';
$root = mx_origin() . mx_base();
$html = file_get_contents(__DIR__ . '/index.html');
$urls = [['', filemtime(__DIR__ . '/index.html'), '1.0']];
foreach (mx_pages($html) as $id => $p) $urls[] = [$id, filemtime(__DIR__ . '/index.html'), '0.6'];
$cm = @filemtime(__DIR__ . '/data/categories.json') ?: time();
$prods = mx_products();
foreach (mx_collections($prods) as $slug => $c) if ($c['count'] && empty($c['canon'])) $urls[] = [$slug, $cm, '0.8'];   // categories with products only
foreach ($prods as $p) $urls[] = [$p['path'], $p['mtime'], '0.7'];
$nm = @filemtime(__DIR__ . '/data/news.json') ?: time();
foreach (mx_news() as $slug => $a) $urls[] = ['news-' . $slug, !empty($a['publish_date']) ? strtotime($a['publish_date']) : $nm, '0.5'];
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($urls as $u) {
    echo '  <url><loc>', htmlspecialchars($root . $u[0], ENT_XML1, 'UTF-8'), '</loc><lastmod>', date('Y-m-d', $u[1] ?: time()), '</lastmod><priority>', $u[2], '</priority></url>', "\n";
}
echo '</urlset>', "\n";
