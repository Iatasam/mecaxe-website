<?php
// Shared helpers for clean links: reads the same data files the CMS edits, so new products, categories
// and news get their own link (and a place in the sitemap) as soon as they are saved.

function mx_slugify($t) {
    $t = strtolower((string)$t);
    $t = str_replace('&', ' ', $t);
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return trim($t, '-');
}

function mx_json($file) {
    $s = @file_get_contents(__DIR__ . '/' . $file);
    $d = $s === false ? null : json_decode($s, true);
    return is_array($d) ? $d : [];
}

function mx_base() {
    $b = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($b, '/') . '/';
}

function mx_origin() {
    $host = preg_replace('/^www\./i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || (string)($_SERVER['SERVER_PORT'] ?? '') === '443';
    $local = preg_match('/^(localhost|127\.|\[::1\])/', $host);
    return (($https || !$local) ? 'https' : 'http') . '://' . $host;
}

function mx_abs($path) {   // a picture path from the data files -> a full address
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    return mx_origin() . mx_base() . ltrim($path, '/');
}

function mx_short($t, $max = 158) {
    $t = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$t), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($t) <= $max) return $t;
    $cut = mb_substr($t, 0, $max - 1);
    $sp = mb_strrpos($cut, ' ');
    return rtrim($sp > 60 ? mb_substr($cut, 0, $sp) : $cut, " ,.;:-") . '…';
}

// The pages of the site (from index.html), their titles and a short description (their first paragraph).
function mx_pages($html) {
    $pages = [];
    if (preg_match_all('/<[a-z]+[^>]*\bid="page-([a-z0-9-]+)"[^>]*data-title="([^"]*)"/', $html, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[1] as $i => $g) {
            $id = $g[0];
            if ($id === 'product' || $id === 'collection') continue;
            $desc = '';
            $start = $m[0][$i][1];
            $end = isset($m[0][$i + 1]) ? $m[0][$i + 1][1] : $start + 20000;   // up to the next page
            $chunk = substr($html, $start, min(20000, $end - $start));
            if (preg_match_all('#<p[^>]*>(.*?)</p>#s', $chunk, $pm)) {
                foreach ($pm[1] as $p) { $p = mx_short($p); if (mb_strlen($p) > 60) { $desc = $p; break; } }
            }
            $pages[$id] = ['title' => html_entity_decode($m[2][$i][0], ENT_QUOTES, 'UTF-8'), 'desc' => $desc];
        }
    }
    return $pages;
}

function mx_page_seo() {   // CMS: Google title / description of other pages, by page name
    $map = ['About Us' => 'about-us', 'Our Strength' => 'strength', 'Brands' => 'brands', 'Certificates' => 'certificates',
            'Exhibitions' => 'exhibitions', 'Catalogs' => 'catalogs', 'Size Chart' => 'size-chart', 'Get the Right Size' => 'size-chart', 'Sustainability' => 'sustainability', 'Certificates & Compliance' => 'certificates', 'News' => 'news', 'Contact Us' => 'contact-us'];
    $out = [];
    foreach ((mx_json('data/site.json')['seo']['pages'] ?? []) as $x) {
        $id = $map[$x['page'] ?? ''] ?? null;
        if ($id) $out[$id] = ['title' => trim($x['title'] ?? ''), 'desc' => trim($x['description'] ?? '')];
    }
    return $out;
}

function mx_aliases() {
    return ['past-exhibitions' => 'exhibitions', 'safety-catalog' => 'catalogs', 'motorbike-catalog' => 'catalogs', 'strength-and-commitment' => 'strength', 'commitment' => 'about-us', 'compliance' => 'certificates'];
}

// Collections: "All" pages, main categories and their sub categories (same links as the website menu).
function mx_groups() {   // the three product lines: their "All" link and their name
    $cats = mx_json('data/categories.json');
    $out = [];
    foreach (['workwear' => ['all-workwear', 'All Workwear', 'Safety Workwear'], 'moto' => ['all-motorbike-wear', 'All Motorbike Wear', 'Motorbike Wear'],
              'uniform' => ['all-uniforms-costumes', 'All Uniforms & Costumes', 'Uniforms & Costumes']] as $g => $d) {
        $o = $cats[$g] ?? [];
        $cs = [];
        foreach (($o['categories'] ?? []) as $c) if (is_array($c) && trim($c['name'] ?? '') !== '' && empty($c['hidden'])) $cs[] = $c;
        $out[$g] = ['slug' => $d[0], 'all' => trim($o['all'] ?? '') ?: $d[1], 'name' => trim($o['name'] ?? '') ?: $d[2], 'desc' => $o['description'] ?? '', 'cats' => $cs];
    }
    return $out;
}

function mx_hidden_files() {   // product lists of hidden categories (their products are hidden too)
    $h = [];
    foreach (mx_json('data/categories.json') as $o) foreach ((is_array($o) ? ($o['categories'] ?? []) : []) as $c) {
        if (!empty($c['hidden']) && !empty($c['file'])) $h[preg_replace('/[^a-z0-9-]/', '', $c['file'])] = true;
    }
    return $h;
}

// Collections: "All" pages, main categories and their sub categories (same links and names as the website menu).
// 'title' is the Google title; 'count' is how many products it shows (empty ones are kept out of Google).
function mx_collections($prods = null) {
    $prods = $prods ?? mx_products();
    $groups = mx_groups();
    $cols = [];
    foreach ($groups as $g => $o) {
        $c = ['name' => $o['all'], 'title' => $o['name'] . ' Manufacturer', 'desc' => $o['desc'], 'count' => 0, 'group' => $g];
        $cols[$o['slug']] = $c;
        $s2 = mx_slugify($o['all']);
        if (!isset($cols[$s2])) $cols[$s2] = $c + ['canon' => $o['slug']];
    }
    foreach ($groups as $g => $o) foreach ($o['cats'] as $c) {
        $s = mx_slugify($c['name']);
        if (isset($cols[$s])) continue;
        $cols[$s] = ['name' => $c['name'], 'title' => trim($c['seo_title'] ?? '') ?: $c['name'] . ' Manufacturer', 'full' => trim($c['seo_title'] ?? '') !== '',
            'desc' => trim($c['seo_description'] ?? '') ?: ($c['description'] ?? ''), 'count' => 0, 'file' => preg_replace('/[^a-z0-9-]/', '', $c['file'] ?? ''), 'group' => $g];
    }
    foreach ($groups as $g => $o) foreach ($o['cats'] as $c) foreach (($c['subs'] ?? []) as $sub) {
        $s = mx_slugify($sub);
        if ($s === '' || isset($cols[$s])) continue;
        $cols[$s] = ['name' => $sub, 'title' => $sub . ' Manufacturer', 'desc' => $sub . ', part of our ' . $c['name'] . ' range, made in our own factory in Sialkot, Pakistan.', 'count' => 0, 'group' => $g];
    }
    $bySub = [];
    foreach ($cols as $s => $c) $bySub[strtolower($c['name'])] = $s;
    foreach ($prods as $p) {
        foreach (array_merge([$p['cat']], $p['also']) as $sub) { $k = strtolower(trim($sub)); if (isset($bySub[$k])) $cols[$bySub[$k]]['count']++; }
        foreach ($cols as $s => &$c) { if (!empty($c['file']) && $c['file'] === $p['file']) $c['count']++; }
        unset($c);
        foreach ($groups as $g => $o) if (($p['group'] ?? '') === $g) $cols[$o['slug']]['count']++;
    }
    return $cols;
}

// Products from every data/products/*.json file (published ones only), by their id ("mx-1109").
function mx_products() {
    $out = [];
    $hidden = mx_hidden_files();
    $fileGroup = [];
    foreach (mx_json('data/categories.json') as $g => $o) foreach ((is_array($o) ? ($o['categories'] ?? []) : []) as $c) if (!empty($c['file'])) $fileGroup[preg_replace('/[^a-z0-9-]/', '', $c['file'])] = $g;
    foreach (glob(__DIR__ . '/data/products/*.json') ?: [] as $f) {
        $file = basename($f, '.json');
        if (isset($hidden[$file])) continue;
        $d = json_decode(@file_get_contents($f), true);
        foreach ((is_array($d) ? ($d['products'] ?? []) : []) as $r) {
            if (!is_array($r) || empty($r['sku']) || (isset($r['published']) && $r['published'] === false)) continue;
            $id = preg_replace('/[^a-z0-9-]+/', '-', strtolower(trim($r['sku'])));
            if (isset($out[$id])) continue;
            $name = trim($r['title'] ?? '') ?: $r['sku'];
            $img = '';
            foreach (($r['images'] ?? []) as $im) { if (trim((string)$im) !== '') { $img = $im; break; } }
            if ($img === '') foreach (($r['colors'] ?? []) as $c) { if (!empty($c['image'])) { $img = $c['image']; break; } }
            $out[$id] = ['id' => $id, 'sku' => trim($r['sku']), 'name' => $name, 'path' => mx_slugify($name) . '-' . $id,
                'title' => trim($r['seo_title'] ?? '') ?: $name . ' (' . trim($r['sku']) . ')', 'full' => trim($r['seo_title'] ?? '') !== '',
                'desc' => trim($r['seo_description'] ?? '') ?: trim(($r['description'] ?? '') . ' ' . ($r['spec'] ?? '')), 'image' => $img,
                'cat' => trim($r['sub_category'] ?? ''), 'also' => array_values(array_filter(array_map('trim', (array)($r['also_in'] ?? [])))),
                'file' => $file, 'group' => $fileGroup[$file] ?? '', 'mtime' => filemtime($f)];
        }
    }
    return $out;
}

function mx_news() {
    $out = [];
    foreach ((mx_json('data/news.json')['articles'] ?? []) as $a) {
        if (!is_array($a) || empty($a['slug']) || (isset($a['published']) && $a['published'] === false)) continue;
        $out[$a['slug']] = $a;
    }
    return $out;
}
