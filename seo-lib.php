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

function mx_aliases() {
    return ['past-exhibitions' => 'exhibitions', 'safety-catalog' => 'catalogs', 'motorbike-catalog' => 'catalogs', 'strength-and-commitment' => 'strength'];
}

// Collections: "All" pages, main categories and their sub categories (same links as the website menu).
function mx_collections() {
    $cats = mx_json('data/categories.json');
    $gslug = ['workwear' => 'all-workwear', 'moto' => 'all-motorbike-wear', 'uniform' => 'all-uniforms-costumes'];
    $all = ['workwear' => 'All Workwear', 'moto' => 'All Motorbike Wear', 'uniform' => 'All Uniforms & Costumes'];
    $cols = [];
    foreach ($gslug as $g => $slug) {
        $o = $cats[$g] ?? [];
        $name = trim($o['all'] ?? '') ?: $all[$g];
        $cols[$slug] = ['name' => $name, 'desc' => $o['description'] ?? '', 'list' => true];
        $s2 = mx_slugify($name);
        if (!isset($cols[$s2])) $cols[$s2] = $cols[$slug] + ['canon' => $slug];
    }
    foreach ($gslug as $g => $slug) {
        foreach (($cats[$g]['categories'] ?? []) as $c) {
            $s = mx_slugify($c['name'] ?? '');
            if ($s === '' || isset($cols[$s])) continue;
            $cols[$s] = ['name' => $c['name'], 'desc' => $c['description'] ?? '', 'list' => empty($c['hidden'])];
        }
    }
    foreach ($gslug as $g => $slug) {
        foreach (($cats[$g]['categories'] ?? []) as $c) {
            foreach (($c['subs'] ?? []) as $sub) {
                $s = mx_slugify($sub);
                if ($s === '' || isset($cols[$s])) continue;
                $cols[$s] = ['name' => $sub, 'desc' => $sub . ', part of our ' . ($c['name'] ?? '') . ' range, made in our own factory in Sialkot, Pakistan.', 'list' => empty($c['hidden'])];
            }
        }
    }
    return $cols;
}

// Products from every data/products/*.json file (published ones only), by their id ("mx-1109").
function mx_products() {
    $out = [];
    foreach (glob(__DIR__ . '/data/products/*.json') ?: [] as $f) {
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
                'desc' => trim(($r['description'] ?? '') . ' ' . ($r['spec'] ?? '')), 'image' => $img, 'cat' => $r['sub_category'] ?? '', 'mtime' => filemtime($f)];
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
