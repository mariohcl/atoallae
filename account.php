<?php
require_once __DIR__ . '/inc/funciones.php';
require_once __DIR__ . '/inc/muro.php';

if (!isset($_SESSION['usuario'])) redirigir('login.php');

$secciones = ['pedidos' => 'Mis pedidos', 'datos' => 'Mis datos', 'direccion' => 'Dirección', 'clave' => 'Contraseña'];
$ver = is_string($_GET['ver'] ?? null) && isset($secciones[$_GET['ver']]) ? $_GET['ver'] : 'pedidos';
$cuenta = cuenta_actual();
$errores = [];
$guardado = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ver = isset($secciones[texto_post('ver')]) ? texto_post('ver') : 'datos';
    $actual = is_string($_POST['clave_actual'] ?? null) ? $_POST['clave_actual'] : '';
    $email_viejo = $_SESSION['usuario']['email'];
    $clave_vieja = $_SESSION['cuentas'][$email_viejo]['clave'];
    $clave_ok = password_verify($actual, $clave_vieja);
    $nueva = $cuenta;

    if (!token_valido()) {
        $errores['general'] = 'La página estuvo abierta mucho rato. Inténtalo de nuevo.';
    } elseif ($ver === 'datos') {
        $nueva = ['nombre' => texto_post('nombre'), 'email' => mb_strtolower(texto_post('email')), 'telefono' => texto_post('telefono')] + $cuenta;
        $cambia_email = $nueva['email'] !== $email_viejo;
        $email_usado = $cambia_email && (isset($_SESSION['cuentas'][$nueva['email']]) || in_array($nueva['email'], array_column(muro_leer(), 'autor'), true));
        $errores = array_filter([
            'nombre'       => mb_strlen($nueva['nombre']) >= 2 && mb_strlen($nueva['nombre']) <= 40 ? '' : 'Usa entre 2 y 40 caracteres.',
            'email'        => revisar_correo($nueva['email']) ?: ($email_usado ? 'Ese correo ya está en uso.' : ''),
            'telefono'     => $nueva['telefono'] === '' ? '' : revisar_telefono($nueva['telefono']),
            'clave_actual' => !$cambia_email || $clave_ok ? '' : 'Para cambiar el correo, escribe tu contraseña actual.',
        ]);
    } elseif ($ver === 'direccion') {
        foreach (['direccion', 'depto', 'region', 'comuna'] as $campo) $nueva[$campo] = texto_post($campo);
        $errores = array_filter(revisar_direccion($nueva));
    } elseif ($ver === 'clave') {
        $clave = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
        $errores = array_filter([
            'clave_actual' => $clave_ok ? '' : 'Esa no es tu contraseña actual.',
            'clave'        => strlen($clave) >= 8 ? '' : 'Usa al menos 8 caracteres.',
        ]);
        if (!$errores) $nueva['clave'] = password_hash($clave, PASSWORD_DEFAULT);
    }

    /* El nombre y el correo también se actualizan en las publicaciones del muro */
    if (!$errores && $ver === 'datos' && [$nueva['nombre'], $nueva['email']] !== [$cuenta['nombre'], $cuenta['email']]) {
        $propias = array_filter(muro_leer(), fn ($p) => $p['autor'] === $email_viejo);
        $listo = !$propias || muro_cambiar(function (&$m) use ($email_viejo, $nueva) {
            foreach ($m as $id => $p) if ($p['autor'] === $email_viejo) $m[$id] = ['nombre' => $nueva['nombre'], 'autor' => $nueva['email']] + $p;
        });
        if (!$listo) $errores['general'] = 'No se pudieron actualizar tus publicaciones. Inténtalo de nuevo.';
    }

    if (!$errores) {
        unset($_SESSION['cuentas'][$email_viejo]);
        $_SESSION['cuentas'][$nueva['email']] = $nueva;
        $_SESSION['usuario'] = ['nombre' => $nueva['nombre'], 'email' => $nueva['email']];
        avisar('Cambios guardados.');
        redirigir('account.php?ver=' . $ver);
    }
    $cuenta = $nueva;
}

$titulo = $secciones[$ver] . ' | Atoallae';
$descripcion = 'Tus datos y pedidos en Atoallae.';
$indexar = false;

include 'header.php';
?>

<div class="contenedor pagina-simple">
    <div class="cuenta-cabecera">
        <h1 class="carro-titulo">Hola, <?= e($_SESSION['usuario']['nombre']) ?></h1>
        <form action="login.php" method="post">
            <?= campo_token() ?>
            <button class="boton boton-linea boton-chico" name="accion" value="salir"><?= icono('salir') ?> Cerrar sesión</button>
        </form>
    </div>

    <nav class="categorias" aria-label="Mi cuenta">
        <?php foreach ($secciones as $clave => $nombre): ?>
            <a href="account.php<?= $clave === 'pedidos' ? '' : '?ver=' . $clave ?>"<?= $clave === $ver ? ' aria-current="page"' : '' ?>><?= $nombre ?></a>
        <?php endforeach ?>
        <a href="wall.php?ver=mias#muro">Mis publicaciones</a>
    </nav>

    <?php if ($ver === 'pedidos'): ?>
        <section class="cuenta-seccion cuenta-ancha">
            <h2 class="solo-lector">Mis pedidos</h2>
            <?php if (!$_SESSION['pedidos']): ?>
                <p>Todavía no tienes pedidos.</p>
                <p class="cuenta-accion"><a class="boton" href="store.php">Ver la tienda</a></p>
            <?php endif ?>
            <ul class="cuenta-pedidos">
                <?php foreach (array_reverse($_SESSION['pedidos']) as $numero => $pedido): $n = array_sum(array_column($pedido['lineas'], 'cantidad')); ?>
                    <li><a href="order.php?n=<?= e($numero) ?>"><strong><?= e($numero) ?></strong><span><?= date('d/m/Y', $pedido['fecha']) ?></span><span><?= $n ?> <?= $n === 1 ? 'producto' : 'productos' ?></span><b><?= precio($pedido['total']) ?></b></a></li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php else: ?>
        <form class="cuenta-seccion" action="account.php?ver=<?= $ver ?>" method="post" data-validar>
            <h2 class="solo-lector"><?= $secciones[$ver] ?></h2>
            <?php if (isset($errores['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
            <?= campo_token() ?>
            <input type="hidden" name="ver" value="<?= $ver ?>">

            <?php if ($ver === 'datos'): ?>
                <p class="cuenta-nota">El nombre es el que aparece en tus publicaciones del muro.</p>
                <?= campo('nombre', 'Nombre de perfil', 'text', $errores, $cuenta['nombre'], 'autocomplete="nickname" minlength="2" maxlength="40"') ?>
                <?= campo('telefono', 'Teléfono (opcional)', 'tel', $errores, $cuenta['telefono'], CAMPO_TELEFONO . ' data-opcional') ?>
                <?= campo('email', 'E-mail', 'email', $errores, $cuenta['email'], 'autocomplete="email" data-email-original="' . e($_SESSION['usuario']['email']) . '"') ?>
                <div data-si-cambia-email>
                    <?= campo('clave_actual', 'Contraseña actual, para cambiar el correo', 'password', $errores, '', 'autocomplete="current-password" data-opcional') ?>
                </div>
            <?php elseif ($ver === 'direccion'): ?>
                <p class="cuenta-nota">La usamos para completar tus próximas compras.</p>
                <?= campos_direccion($cuenta, $errores) ?>
            <?php else: ?>
                <?= campo('clave_actual', 'Contraseña actual', 'password', $errores, '', 'autocomplete="current-password"') ?>
                <?= campo('clave', 'Contraseña nueva', 'password', $errores, '', 'autocomplete="new-password" minlength="8" data-fuerza') ?>
            <?php endif ?>
            <button class="boton">Guardar cambios</button>
        </form>
    <?php endif ?>
</div>

<?php include 'footer.php'; ?>
