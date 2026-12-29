<?php
require_once __DIR__ . '/inc/funciones.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = texto_post('accion');
    $id     = texto_post('id');
    $talla  = texto_post('talla');
    $clave  = $id . '|' . $talla;
    $valido = token_valido() && isset($productos[$id]) && in_array($talla, $productos[$id]['tallas'], true);
    $mensaje = 'No se pudo actualizar el carro. Recarga la página y prueba de nuevo.';

    if ($valido) {
        $cantidad = max(0, min(MAXIMO_POR_PRODUCTO, (int) (texto_post('cantidad') ?: ($accion === 'agregar' ? 1 : 0))));
        $nombre = $productos[$id]['nombre'];

        $hay = min(MAXIMO_POR_PRODUCTO, stock($id, $talla));
        $en_talla = $talla === 'Única' ? '' : " en talla $talla";

        if ($accion === 'agregar') {
            $quiere = ($_SESSION['carro'][$clave] ?? 0) + max(1, $cantidad);
            if ($quiere > $hay) {
                $valido = false;
                $mensaje = $hay ? "Solo puedes llevar $hay de $nombre$en_talla." : "$nombre se agotó$en_talla.";
            } else {
                $_SESSION['carro'][$clave] = $quiere;
                $mensaje = "$nombre agregado al carro.";
            }
        } elseif ($accion === 'quitar' || $cantidad === 0) {
            unset($_SESSION['carro'][$clave]);
            $mensaje = "$nombre quitado del carro.";
        } else {
            $_SESSION['carro'][$clave] = $cantidad;
            $mensaje = 'Carro actualizado.';
        }
    }

    /* Pedido hecho desde main.js: responde sin cambiar de página */
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
        http_response_code($valido ? 200 : 422);
        header('Content-Type: application/json');
        exit(json_encode(['mensaje' => $mensaje, 'unidades' => total_unidades()]));
    }

    avisar($mensaje);
    redirigir('cart.php');
}

if ($ajuste = ajustar_carro()) avisar($ajuste);
$lineas = lineas_carro($productos);
$total = subtotal_carro($lineas);

$titulo = 'Carro de compras | Atoallae';
$descripcion = 'Revisa los productos que elegiste en la tienda Atoallae.';
$indexar = false;

include 'header.php';
?>

<div class="contenedor pagina-simple">
    <?php if (!$lineas): ?>
        <section class="llamado">
            <h1>Tu carro está vacío</h1>
            <p>Elige algo de la tienda y aparecerá acá.</p>
            <a class="boton" href="store.php">Visitar nuestra tienda</a>
        </section>
    <?php else: ?>
        <?= pasos_compra(1) ?>
        <h1 class="carro-titulo">Tu carro</h1>
        <div class="carro" id="carro">
            <ul class="carro-lista">
                <?php foreach ($lineas as $l): ?>
                    <li>
                        <a href="single-product.php?id=<?= $l['id'] ?>" tabindex="-1" aria-hidden="true"><?= imagen($l['imagenes'][0]) ?></a>
                        <div>
                            <h2><a href="single-product.php?id=<?= $l['id'] ?>"><?= e($l['nombre']) ?></a></h2>
                            <p>Talla <?= mb_strtolower($l['talla']) === 'única' ? 'única' : $l['talla'] ?></p>
                            <form action="cart.php" method="post" data-parcial="carro" data-autoenviar>
                                <?= campo_token() ?>
                                <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                <input type="hidden" name="talla" value="<?= $l['talla'] ?>">
                                <?= cantidad('c-' . md5($l['id'] . $l['talla']), $l['cantidad'], 'Cantidad de ' . $l['nombre'], stock($l['id'], $l['talla'])) ?>
                                <button class="enlace" name="accion" value="actualizar" data-solo-sin-js>Actualizar</button>
                                <button class="enlace" name="accion" value="quitar">Quitar</button>
                            </form>
                        </div>
                        <p class="carro-subtotal"><?= precio($l['subtotal']) ?></p>
                    </li>
                <?php endforeach ?>
            </ul>
            <aside class="resumen" aria-label="Resumen">
                <h2>Resumen</h2>
                <dl>
                    <dt>Productos (<?= total_unidades() ?>)</dt><dd><?= precio($total) ?></dd>
                    <dt>Despacho</dt><dd><?= precio(COSTO_DESPACHO) ?>, o gratis con retiro</dd>
                </dl>
                <p class="resumen-total">Total <strong><?= precio($total) ?></strong></p>
                <a class="boton boton-ancho" href="checkout.php">Ir a pagar</a>
                <a class="enlace" href="store.php">Seguir comprando</a>
                <p class="panel-nota">Cambio de talla hasta <?= DIAS_CAMBIO ?> días. <a href="help.php?ver=cambios">Ver condiciones</a></p>
            </aside>
        </div>
    <?php endif ?>
</div>

<?php include 'footer.php'; ?>
