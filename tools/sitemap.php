<?php

declare(strict_types=1);

require dirname(__DIR__) . '/pages.php';

echo '<?xml version="1.0" encoding="UTF-8"?>', PHP_EOL;
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', PHP_EOL;
foreach ([...MAIN_PAGES, ...GUIDE_PAGES] as $page) {
    echo '  <url><loc>', htmlspecialchars(canonicalUrl($page), ENT_XML1), '</loc></url>', PHP_EOL;
}
echo '</urlset>', PHP_EOL;
