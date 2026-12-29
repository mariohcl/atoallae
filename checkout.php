<?php
require_once __DIR__ . '/inc/funciones.php';

if ($ajuste = ajustar_carro()) {
    avisar($ajuste);
    redirigir('cart.php');
}
$lineas = lineas_carro($productos);
if (!$lineas) redirigir('cart.php');

$subtotal = subtotal_carro($lineas);
$cuenta = cuenta_actual();
$errores = [];
$datos = ['entrega' => 'despacho', 'pago' => 'webpay'] + array_diff_key($cuenta, ['clave' => 1]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = array_map('texto_post', array_combine(array_keys($datos), array_keys($datos)));
    $datos['entrega'] = $datos['entrega'] === 'retiro' ? 'retiro' : 'despacho';
    $despacho = $datos['entrega'] === 'despacho';

    $errores = array_filter([
        'general'   => token_valido() && isset(MEDIOS_PAGO[$datos['pago']]) ? '' : 'La página estuvo abierta mucho rato. Revisa los datos y confirma de nuevo.',
        'nombre'    => mb_strlen($datos['nombre']) >= 3 ? '' : 'Escribe tu nombre y apellido.',
        'email'     => revisar_correo($datos['email']),
        'telefono'  => revisar_telefono($datos['telefono']),
        'terminos'  => texto_post('terminos') ? '' : 'Marca esta casilla para confirmar el pedido.',
    ] + ($despacho ? revisar_direccion($datos) : []));

    if (!$errores && !descontar_stock($lineas)) {
        $errores['general'] = 'No pudimos reservar tus productos. Vuelve al carro para ver qué queda.';
    }
    if (!$errores) {
        /* Acá va la creación real del pedido y el paso a Webpay */
        $numero = 'ATL-' . random_int(10000, 99999);
        $costo = $despacho ? COSTO_DESPACHO : 0;
        $_SESSION['pedidos'][$numero] = $datos + ['fecha' => time(), 'lineas' => $lineas, 'despacho' => $costo, 'total' => $subtotal + $costo];
        $_SESSION['carro'] = [];
        redirigir('order.php?n=' . $numero);
    }
}

$costo = $datos['entrega'] === 'despacho' ? COSTO_DESPACHO : 0;
$titulo = 'Datos y pago | Atoallae';
$descripcion = 'Completa tus datos para terminar la compra.';
$indexar = false;

include 'header.php';
?>

<div class="contenedor pagina-simple">
    <?= pasos_compra(2) ?>
    <h1 class="carro-titulo">Datos y pago</h1>

    <form class="carro" action="checkout.php" method="post" data-validar data-checkout>
        <?= campo_token() ?>
        <div class="checkout">
            <?php if (isset($errores['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>

            <section>
                <h2>Contacto</h2>
                <?php if (!isset($_SESSION['usuario'])): ?>
                    <p class="checkout-nota">¿Ya tienes cuenta? <a class="enlace" href="login.php?volver=checkout">Inicia sesión</a></p>
                <?php endif ?>
                <?= campo('nombre', 'Nombre y apellido', 'text', $errores, $datos['nombre'], 'autocomplete="name" minlength="3"') ?>
                <div class="campos-dos">
                    <?= campo('email', 'E-mail', 'email', $errores, $datos['email'], 'autocomplete="email"') ?>
                    <?= campo('telefono', 'Teléfono', 'tel', $errores, $datos['telefono'], CAMPO_TELEFONO) ?>
                </div>
            </section>

            <section>
                <h2 id="titulo-entrega">Entrega</h2>
                <div class="tarjetas" role="radiogroup" aria-labelledby="titulo-entrega">
                    <?php foreach (['despacho' => ['Despacho a domicilio', precio(COSTO_DESPACHO), 'camion'], 'retiro' => ['Retiro en tienda', 'Gratis', 'retiro']] as $clave => [$nombre, $nota, $ico]): ?>
                        <label><input type="radio" name="entrega" value="<?= $clave ?>"<?= $datos['entrega'] === $clave ? ' checked' : '' ?> data-costo="<?= $clave === 'despacho' ? COSTO_DESPACHO : 0 ?>"><span><?= icono($ico) ?><b><?= $nombre ?></b><small><?= $nota ?></small></span></label>
                    <?php endforeach ?>
                </div>
                <div class="checkout-direccion">
                    <?= campos_direccion($datos, $errores) ?>
                </div>
            </section>

            <section>
                <h2 id="titulo-pago">Pago</h2>
                <div class="tarjetas" role="radiogroup" aria-labelledby="titulo-pago">
                    <?php foreach (MEDIOS_PAGO as $clave => [$nombre, $nota, $ico]): ?>
                        <label><input type="radio" name="pago" value="<?= $clave ?>"<?= $datos['pago'] === $clave ? ' checked' : '' ?>><span><?= icono($ico) ?><b><?= $nombre ?></b><small><?= $nota ?></small></span></label>
                    <?php endforeach ?>
                </div>
            </section>
        </div>

        <aside class="resumen" aria-label="Resumen">
            <h2>Tu pedido</h2>
            <?= lista_corta($lineas) ?>
            <dl>
                <dt>Productos</dt><dd><?= precio($subtotal) ?></dd>
                <dt>Despacho</dt><dd data-despacho><?= $costo ? precio($costo) : 'Gratis' ?></dd>
            </dl>
            <p class="resumen-total">Total <strong data-total="<?= $subtotal ?>"><?= precio($subtotal + $costo) ?></strong></p>
            <div class="campo casilla">
                <input type="checkbox" id="terminos" name="terminos" value="1" required data-mensaje="Marca esta casilla para confirmar el pedido."<?= texto_post('terminos') ? ' checked' : '' ?>>
                <label for="terminos">Acepto los <a href="help.php?ver=terminos" target="_blank">términos</a> y los <a href="help.php?ver=cambios" target="_blank">cambios y devoluciones</a>.</label>
                <?= campo_error('terminos', $errores['terminos'] ?? '') ?>
            </div>
            <button class="boton boton-ancho">Confirmar pedido</button>
            <p class="panel-nota">Prototipo: no se hace ningún cobro.</p>
            <a class="enlace" href="cart.php">Volver al carro</a>
        </aside>
    </form>
</div>

<?php include 'footer.php'; ?>
