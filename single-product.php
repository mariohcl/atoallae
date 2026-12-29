<?php
require_once __DIR__ . '/inc/funciones.php';

$id = $_GET['id'] ?? '';
$id = is_string($id) ? $id : '';

if (!isset($productos[$id])) {
    http_response_code(404);
    $titulo = 'Producto no encontrado | Atoallae';
    $indexar = false;
    include 'header.php';
    echo '<section class="contenedor pagina-simple llamado"><h1>Ese producto no está en la tienda</h1><p>Puede que el enlace esté mal escrito o que ya no lo tengamos.</p><a class="boton" href="store.php">Ver toda la tienda</a></section>';
    include 'footer.php';
    exit;
}

$p = $productos[$id];
$unica = count($p['tallas']) === 1;
$relacionados = array_slice(array_diff_key($productos, [$id => 1]), 0, 4, true);
$url = SITIO_URL . '/single-product.php?id=' . $id;

$titulo = $p['nombre'] . ' | Tienda Atoallae';
$descripcion = $p['nombre'] . ' Atoallae, ' . mb_strtolower(CATEGORIAS[$p['categoria']]) . ' en color ' . $p['color'] . ', a ' . precio($p['precio']) . '.';
$clase_body = agotado($id) ? '' : 'pagina-ficha';
$canonica = 'single-product.php?id=' . $id;
$esquemas = [
    [
        '@type' => 'Product',
        'name' => $p['nombre'],
        'description' => $descripcion,
        'color' => $p['color'],
        'sku' => $p['sku'],
        'category' => CATEGORIAS[$p['categoria']],
        'image' => array_map(fn ($i) => SITIO_URL . '/images/' . $i, $p['imagenes']),
        'brand' => ['@type' => 'Brand', 'name' => SITIO_NOMBRE],
        'offers' => ['@type' => 'Offer', 'price' => $p['precio'], 'priceCurrency' => 'CLP', 'availability' => 'https://schema.org/' . (agotado($id) ? 'OutOfStock' : 'InStock'), 'url' => $url],
    ],
    [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => SITIO_URL . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Tienda', 'item' => SITIO_URL . '/store.php'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $p['nombre'], 'item' => $url],
        ],
    ],
];

include 'header.php';
?>

<div class="contenedor pagina-simple">
    <nav class="migas" aria-label="Ruta">
        <ol>
            <li><a href="index.php">Inicio</a></li>
            <li><a href="store.php">Tienda</a></li>
            <li><a href="store.php?categoria=<?= $p['categoria'] ?>"><?= CATEGORIAS[$p['categoria']] ?></a></li>
            <li aria-current="page"><?= e($p['nombre']) ?></li>
        </ol>
    </nav>

    <article class="ficha">
        <div class="ficha-galeria">
            <?= str_replace('<img', '<img data-principal', imagen($p['imagenes'][0], $p['alt'], 'ficha-principal', false)) ?>
            <?php if (count($p['imagenes']) > 1): ?>
                <div class="bullets">
                    <?php foreach ($p['imagenes'] as $n => $archivo): ?>
                        <button type="button" data-imagen="images/<?= $archivo ?>" aria-pressed="<?= $n ? 'false' : 'true' ?>" aria-label="Ver foto <?= $n + 1 ?>"><?= imagen($archivo) ?></button>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>

        <div class="ficha-datos">
            <h1><?= e($p['nombre']) ?></h1>
            <p class="ficha-precio"><?= precio_producto($p) ?></p>
            <p class="ficha-resumen"><?= e($p['resumen']) ?></p>

            <form id="comprar" action="cart.php" method="post" data-agregar>
                <?= campo_token() ?>
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="id" value="<?= $id ?>">

                <fieldset class="tallas">
                    <legend>Talla</legend>
                    <?php foreach ($p['tallas'] as $talla): ?>
                        <label<?= stock($id, $talla) ? '' : ' title="Agotada"' ?>><input type="radio" name="talla" value="<?= $talla ?>" data-stock="<?= stock($id, $talla) ?>" required<?= stock($id, $talla) ? '' : ' disabled' ?><?= $unica && !agotado($id) ? ' checked' : '' ?>><span><?= $talla ?></span></label>
                    <?php endforeach ?>
                </fieldset>
                <p class="ficha-stock" data-aviso-stock data-poco="<?= STOCK_POCO ?>" role="status"><?= agotado($id) ? 'Agotado por ahora.' : '' ?></p>
                <p><a class="enlace" href="help.php?ver=tallas" data-dialogo="guia-tallas">Guía de tallas</a></p>

                <div class="ficha-compra">
                    <?= cantidad('cantidad', 1, 'Cantidad') ?>
                    <button class="boton"<?= agotado($id) ? ' disabled' : '' ?>><?= icono('carro') ?> <?= agotado($id) ? 'Agotado' : 'Agregar al carro' ?></button>
                </div>
            </form>

            <?= datos_compra() ?>

            <dl class="ficha-detalle">
                <dt>SKU</dt><dd><?= $p['sku'] ?></dd>
                <dt>Color</dt><dd><?= ucfirst($p['color']) ?></dd>
                <dt>Categoría</dt><dd><a href="store.php?categoria=<?= $p['categoria'] ?>"><?= CATEGORIAS[$p['categoria']] ?></a></dd>
            </dl>
        </div>
    </article>

    <section class="descripcion">
        <h2>Descripción del producto</h2>
        <?= nl2br(e($p['descripcion'])) ?>
    </section>

    <section class="relacionados">
        <h2>Productos relacionados</h2>
        <div class="grilla-productos grilla-cuatro">
            <?php foreach ($relacionados as $rid => $r) echo tarjeta_producto($rid, $r) ?>
        </div>
    </section>
</div>

<?php if (!agotado($id)): ?>
<aside class="compra-fija" aria-label="Comprar <?= e($p['nombre']) ?>">
    <div class="contenedor">
        <?= imagen($p['imagenes'][0]) ?>
        <p class="compra-fija-datos"><strong><?= e($p['nombre']) ?></strong><span><?= precio_producto($p) ?></span></p>
        <button class="boton" form="comprar"><?= icono('carro') ?> <span data-texto-compra><?= $unica ? 'Agregar al carro' : 'Elegir talla' ?></span></button>
    </div>
</aside>
<?php endif ?>

<dialog class="pregunta dialogo-tallas" id="guia-tallas" aria-label="Guía de tallas">
    <h2>Guía de tallas</h2>
    <?= tabla_tallas($p['categoria']) ?>
    <?php if (!$unica): ?><p>Mide una prenda tuya estirada sobre la mesa y compara. Entre dos tallas, elige la más grande.</p><?php endif ?>
    <p class="panel-nota">Medidas de ejemplo del prototipo.</p>
    <form method="dialog"><button class="boton">Listo</button></form>
</dialog>

<?php include 'footer.php'; ?>
