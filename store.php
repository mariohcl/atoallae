<?php
require_once __DIR__ . '/inc/funciones.php';

/* ---------- Filtros que vienen en la dirección ---------- */
$lista_get = fn (string $campo): array => array_values(array_filter((array) ($_GET[$campo] ?? []), 'is_string'));

$categoria = $lista_get('categoria')[0] ?? '';
$categoria = isset(CATEGORIAS[$categoria]) ? $categoria : '';
$tallas_disponibles = array_values(array_unique(array_merge(...array_column($productos, 'tallas'))));
$tallas  = array_values(array_intersect($tallas_disponibles, $lista_get('talla')));
$colores = array_values(array_intersect(array_keys(COLORES), $lista_get('color')));
$orden   = $lista_get('orden')[0] ?? '';
$orden   = isset(ORDENES[$orden]) ? $orden : '';

/* Arma un enlace conservando los demás filtros */
$enlace = function (array $cambios) use ($categoria, $tallas, $colores, $orden): string {
    $datos = array_filter($cambios + ['categoria' => $categoria, 'talla' => $tallas, 'color' => $colores, 'orden' => $orden]);

    return 'store.php' . ($datos ? '?' . e(preg_replace('/%5B\d+%5D/', '%5B%5D', http_build_query($datos))) : '');
};

$sin_categoria = array_filter($productos, function ($p, $id) use ($tallas, $colores) {
    return (!$tallas || array_filter($tallas, fn ($t) => stock($id, $t) > 0)) && (!$colores || in_array($p['color'], $colores, true));
}, ARRAY_FILTER_USE_BOTH);
$lista = $categoria ? array_filter($sin_categoria, fn ($p) => $p['categoria'] === $categoria) : $sin_categoria;

uasort($lista, [
    ''       => fn ($a, $b) => !empty($b['destacado']) <=> !empty($a['destacado']),
    'menor'  => fn ($a, $b) => $a['precio'] <=> $b['precio'],
    'mayor'  => fn ($a, $b) => $b['precio'] <=> $a['precio'],
    'nombre' => fn ($a, $b) => strcasecmp($a['nombre'], $b['nombre']),
][$orden]);

$total   = count($lista);
$paginas = max(1, (int) ceil($total / PRODUCTOS_POR_PAGINA));
$pagina  = max(1, min($paginas, (int) ($lista_get('pagina')[0] ?? 1)));
$visibles = array_slice($lista, ($pagina - 1) * PRODUCTOS_POR_PAGINA, PRODUCTOS_POR_PAGINA, true);

$titulo = ($categoria ? CATEGORIAS[$categoria] . ' Atoallae' : 'Tienda Atoallae') . ($pagina > 1 ? ", página $pagina" : '');
$descripcion = ($categoria ? CATEGORIAS[$categoria] : 'Poleras, polerones y jockeys') . ' Atoallae desde ' . precio_desde($productos, $categoria) . '. Despacho a domicilio o retiro en tienda.';
$canonica = html_entity_decode($enlace(['talla' => [], 'color' => [], 'orden' => '', 'pagina' => $pagina > 1 ? $pagina : null]));

$posicion = ($pagina - 1) * PRODUCTOS_POR_PAGINA;
$esquemas = [['@type' => 'ItemList', 'itemListElement' => []]];
foreach ($visibles as $id => $p) {
    $esquemas[0]['itemListElement'][] = ['@type' => 'ListItem', 'position' => ++$posicion, 'name' => $p['nombre'], 'url' => SITIO_URL . '/single-product.php?id=' . $id];
}

include 'header.php';
?>

<section class="hero hero-tienda" data-hero>
    <div class="hero-escena">
        <?= imagen('hero/tienda-fondo.webp', '', 'hero-fondo', false) ?>
        <h1>
            <span class="hero-nuestra">nuestra</span>
            <span class="hero-store">store</span>
        </h1>
        <?= imagen('hero/tienda-persona.webp', 'Joven rubia con chaqueta de colores mirando sorprendida', 'hero-persona', false) ?>
        <p class="hero-store hero-store-frente" aria-hidden="true">store</p>
        <p class="hero-grito">atoallae<br> mega-bkn!</p>
    </div>
</section>

<div class="hoja">
<section class="contenedor tienda">
    <p class="store-concept">Poleras, polerones y jockeys Atoallae desde <strong><?= precio_desde($productos) ?></strong>. Elige tu talla, agrégalo al carro y listo.</p>
    <?= datos_compra() ?>

    <!-- main.js reemplaza este bloque al filtrar, sin recargar ni mover la página -->
    <div id="productos">
        <h2 class="solo-lector">Productos</h2>

        <nav class="categorias" aria-label="Categorías">
            <?php foreach (['' => 'Todo'] + CATEGORIAS as $clave => $nombre): ?>
                <a id="cat-<?= $clave ?: 'todo' ?>" href="<?= $enlace(['categoria' => $clave]) ?>" data-parcial="productos"<?= $clave === $categoria ? ' aria-current="true"' : '' ?>><?= $nombre ?>
                    <span><?= count($clave ? array_filter($sin_categoria, fn ($p) => $p['categoria'] === $clave) : $sin_categoria) ?></span></a>
            <?php endforeach ?>
        </nav>

        <form class="filtros" action="store.php" data-parcial="productos" data-autoenviar>
            <?php if ($categoria): ?><input type="hidden" name="categoria" value="<?= $categoria ?>"><?php endif ?>

            <fieldset>
                <legend>Talla</legend>
                <?php foreach ($tallas_disponibles as $t): ?>
                    <label class="filtro-talla"><input id="t-<?= md5($t) ?>" type="checkbox" name="talla[]" value="<?= $t ?>"<?= in_array($t, $tallas, true) ? ' checked' : '' ?>><span><?= $t ?></span></label>
                <?php endforeach ?>
            </fieldset>

            <fieldset>
                <legend>Color</legend>
                <?php foreach (COLORES as $color => $hex): ?>
                    <label class="filtro-color" title="<?= ucfirst($color) ?>"><input id="c-<?= $color ?>" type="checkbox" name="color[]" value="<?= $color ?>" aria-label="<?= ucfirst($color) ?>"<?= in_array($color, $colores, true) ? ' checked' : '' ?>><span style="--color: <?= $hex ?>"></span></label>
                <?php endforeach ?>
            </fieldset>

            <div class="filtro-orden">
                <label for="orden">Ordenar por</label>
                <select id="orden" name="orden">
                    <?php foreach (ORDENES as $clave => $nombre): ?><option value="<?= $clave ?>"<?= $clave === $orden ? ' selected' : '' ?>><?= $nombre ?></option><?php endforeach ?>
                </select>
            </div>
            <button class="boton boton-chico" data-solo-sin-js>Aplicar</button>
        </form>

        <div class="tienda-estado">
            <p role="status"><?= $total ?> <?= $total === 1 ? 'producto' : 'productos' ?><?= $paginas > 1 ? ", página $pagina de $paginas" : '' ?></p>
            <?php if ($tallas || $colores): ?>
                <a class="enlace" id="limpiar" href="<?= $enlace(['talla' => [], 'color' => []]) ?>" data-parcial="productos">Limpiar filtros</a>
            <?php endif ?>
        </div>

        <?php if ($visibles): ?>
            <div class="grilla-productos">
                <?php foreach ($visibles as $id => $p) echo tarjeta_producto($id, $p) ?>
            </div>
        <?php else: ?>
            <div class="tienda-vacia">
                <h3>No hay productos con esos filtros</h3>
                <p>Prueba con otra talla o color.</p>
                <a class="boton boton-linea" href="<?= $enlace(['talla' => [], 'color' => []]) ?>" data-parcial="productos">Limpiar filtros</a>
            </div>
        <?php endif ?>

        <?php if ($paginas > 1): ?>
            <nav class="paginacion" aria-label="Páginas">
                <?php if ($pagina > 1): ?><a id="pag-antes" href="<?= $enlace(['pagina' => $pagina - 1]) ?>" data-parcial="productos" data-subir rel="prev" aria-label="Página anterior"><?= icono('antes') ?></a><?php endif ?>
                <?php foreach (range(1, $paginas) as $n): ?>
                    <a id="pag-<?= $n ?>" href="<?= $enlace(['pagina' => $n]) ?>" data-parcial="productos" data-subir aria-label="Página <?= $n ?>"<?= $n === $pagina ? ' aria-current="page"' : '' ?>><?= $n ?></a>
                <?php endforeach ?>
                <?php if ($pagina < $paginas): ?><a id="pag-despues" href="<?= $enlace(['pagina' => $pagina + 1]) ?>" data-parcial="productos" data-subir rel="next" aria-label="Página siguiente"><?= icono('despues') ?></a><?php endif ?>
            </nav>
        <?php endif ?>
    </div>
</section>
</div>

<?php include 'footer.php'; ?>
