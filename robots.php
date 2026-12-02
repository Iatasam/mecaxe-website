<?php
// robots.txt with the sitemap address of wherever the site is hosted.
require __DIR__ . '/seo-lib.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nAllow: /\n\nSitemap: ", mx_origin(), mx_base(), "sitemap.xml\n";
