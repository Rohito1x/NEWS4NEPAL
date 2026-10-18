<?php
header('Content-Type: text/plain');
$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST']
    . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
?>
User-agent: *
Allow: /
Allow: /category.php
Allow: /news-detail.php
Allow: /author.php
Allow: /search.php
Disallow: /admin/
Disallow: /backend/
Disallow: /vendor/
Disallow: /sql/
Disallow: /assets/
Disallow: /*?page=*

Sitemap: <?= $baseUrl ?>/sitemap.php
