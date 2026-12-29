<?php
require_once __DIR__ . '/inc/funciones.php';

$numero = is_string($_GET['n'] ?? null) ? $_GET['n'] : '';
$pedido = $_SESSION['pedidos'][$numero] ?? null;
if (!$pedido) redirigir('store.php');

$titulo = "Pedido $numero | Atoallae";
$descripcion = 'Confirmación de tu pedido en Atoallae.';
$indexar = false;

include 'header.php';
?>

<div class="contenedor pagina-simple">
    <?= pasos_compra(3) ?>
    <div class="carro">
        <div class="pedido">
            <span class="visto"><?= icono('listo') ?></span>
            <h1 class="carro-titulo">Recibimos tu pedido</h1>
            <p>Gracias, <?= e($pedido['nombre']) ?>. Tu número de pedido es <strong><?= e($numero) ?></strong>.</p>

            <dl class="pedido-datos">
                <dt>Contacto</dt>
                <dd><?= e($pedido['email']) ?><br><?= e($pedido['telefono']) ?></dd>
                <dt>Entrega</dt>
                <dd><?= $pedido['entrega'] === 'retiro' ? 'Retiro en tienda' : e(implode(', ', array_filter([$pedido['direccion'], $pedido['depto'], $pedido['comuna'], $pedido['region']]))) ?></dd>
                <dt>Pago</dt>
                <dd><?= MEDIOS_PAGO[$pedido['pago']][0] ?>, pendiente</dd>
            </dl>
            <p>Tienes <?= DIAS_RETRACTO ?> días desde que lo recibes para arrepentirte y <?= DIAS_CAMBIO ?> para cambiar la talla. <a class="enlace" href="help.php?ver=cambios">Ver cómo</a></p>
            <p class="panel-nota">Prototipo: no se hizo ningún cobro ni se envió un correo.</p>
            <div class="botones">
                <a class="boton" href="store.php">Volver a la tienda</a>
                <?php if (isset($_SESSION['usuario'])): ?><a class="boton boton-linea" href="account.php">Ver mis pedidos</a><?php endif ?>
            </div>
        </div>

        <aside class="resumen" aria-label="Resumen">
            <h2>Tu pedido</h2>
            <?= lista_corta($pedido['lineas']) ?>
            <dl>
                <dt>Productos</dt><dd><?= precio($pedido['total'] - $pedido['despacho']) ?></dd>
                <dt>Despacho</dt><dd><?= $pedido['despacho'] ? precio($pedido['despacho']) : 'Gratis' ?></dd>
            </dl>
            <p class="resumen-total">Total <strong><?= precio($pedido['total']) ?></strong></p>
        </aside>
    </div>
</div>

<?php include 'footer.php'; ?>
