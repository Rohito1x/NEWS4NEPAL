<?php
$slug = $_GET['slug'] ?? '';
$location = 'article.php' . ($slug ? '?slug=' . urlencode($slug) : '');
header('Location: ' . $location, true, 301);
exit;
