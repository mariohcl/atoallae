<?php
require_once __DIR__ . '/inc/config.php';
$productos = require __DIR__ . '/inc/productos.php';

$rutas = ['', 'about.php', 'store.php', 'wall.php'];
foreach (array_keys(CATEGORIAS) as $c) $rutas[] = 'store.php?categoria=' . $c;
foreach (array_keys(AYUDA) as $a) $rutas[] = 'help.php?ver=' . $a;
foreach (array_keys($productos) as $id) $rutas[] = 'single-product.php?id=' . $id;

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n", '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($rutas as $ruta) echo '  <url><loc>', htmlspecialchars(SITIO_URL . '/' . $ruta), "</loc></url>\n";
echo '</urlset>';
