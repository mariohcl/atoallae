<?php
require_once __DIR__ . '/inc/funciones.php';

/*
 * Prototipo: las cuentas viven en la sesión del navegador y se pierden al cerrarlo.
 * Para producción, reemplazar $_SESSION['cuentas'] por una tabla en la base de datos.
 */
$titulos = ['entrar' => 'Iniciar sesión', 'registro' => 'Crear cuenta', 'recuperar' => 'Recuperar contraseña'];
$modo = is_string($_GET['modo'] ?? null) && isset($titulos[$_GET['modo']]) ? $_GET['modo'] : 'entrar';
$volver = is_string($_GET['volver'] ?? null) && isset(VOLVER[$_GET['volver']]) ? $_GET['volver'] : '';
$destino = VOLVER[$volver] ?? 'account.php';
$errores = [];
$nombre = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = texto_post('accion');

    if ($accion === 'salir' && token_valido()) {
        unset($_SESSION['usuario']);
        session_regenerate_id(true);
        avisar('Cerraste tu sesión.');
        redirigir('index.php');
    }

    $modo   = isset($titulos[$accion]) ? $accion : 'entrar';
    $nombre = texto_post('nombre');
    $email  = mb_strtolower(texto_post('email'));
    $clave  = is_string($_POST['clave'] ?? null) ? $_POST['clave'] : '';
    $cuenta = $_SESSION['cuentas'][$email] ?? null;

    if (!token_valido()) $errores['general'] = 'La página estuvo abierta mucho rato. Inténtalo de nuevo.';
    if ($error = revisar_correo($email)) $errores['email'] = $error;

    if ($modo === 'recuperar' && !$errores) {
        /* Acá va el correo con el enlace para cambiar la contraseña */
        avisar('Correo válido. En este prototipo el envío del enlace aún no está conectado.');
        redirigir('login.php');
    }
    if ($modo === 'registro') {
        if (mb_strlen($nombre) < 2) $errores['nombre'] = 'Escribe tu nombre.';
        if (strlen($clave) < 8) $errores['clave'] = 'Usa al menos 8 caracteres.';
        if ($cuenta) $errores['email'] = 'Ese correo ya tiene una cuenta. Inicia sesión.';
        if (!$errores) {
            $cuenta = $_SESSION['cuentas'][$email] = ['nombre' => $nombre, 'email' => $email, 'clave' => password_hash($clave, PASSWORD_DEFAULT)];
        }
    }
    if ($modo === 'entrar' && !$errores && (!$cuenta || !password_verify($clave, $cuenta['clave']))) {
        $errores['general'] = 'El correo o la contraseña no coinciden. Revísalos o crea una cuenta.';
    }

    if (!$errores) {
        session_regenerate_id(true);
        $_SESSION['usuario'] = ['nombre' => $cuenta['nombre'], 'email' => $email];
        avisar($modo === 'registro' ? 'Tu cuenta está lista.' : "Hola de nuevo, {$cuenta['nombre']}.");
        redirigir($destino);
    }
} elseif (isset($_SESSION['usuario'])) {
    redirigir($destino);
}

$titulo = $titulos[$modo] . ' | Atoallae';
$descripcion = 'Entra a tu cuenta Atoallae o crea una nueva.';
$indexar = false;
$clase_body = 'pagina-login';

$url_modo = fn (string $m): string => 'login.php' . (($q = http_build_query(array_filter(['modo' => $m === 'entrar' ? '' : $m, 'volver' => $volver]))) ? '?' . e($q) : '');
$error_de = fn (string $m): array => $m === $modo ? $errores : [];

include 'header.php';
?>

<!-- Los tres formularios están en la página; main.js cambia entre ellos sin recargar -->
<section class="login" data-login="<?= $modo ?>">

    <div class="login-visual" data-hero>
        <div class="login-escena login-escena-entrar">
            <?= imagen('hero/amarilla-fondo.webp', '', 'hero-fondo', false) ?>
            <p aria-hidden="true">somoh<br> amigo?</p>
            <?= imagen('hero/login-persona.webp', 'Joven con lentes rosados y polera Atoallae blanca', 'login-persona', false) ?>
        </div>
        <div class="login-escena login-escena-registro">
            <p aria-hidden="true">¿qué<br> esperas?</p>
            <?= imagen('hero/registro-persona.webp', 'Joven con lentes poniéndose la capucha de un polerón rosado Atoallae', 'login-persona', false) ?>
        </div>
    </div>

    <div class="login-lado login-lado-entrar">
        <form class="login-form" data-modo="entrar" action="<?= $url_modo('entrar') ?>" method="post" data-validar>
            <h1>Iniciar sesión</h1>
            <p>¿No tienes cuenta? <a class="enlace" href="<?= $url_modo('registro') ?>" data-ir-modo="registro">Créala acá</a></p>
            <?php if (isset($error_de('entrar')['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
            <?= campo_token() ?>
            <?= campo('email', 'E-mail', 'email', $error_de('entrar'), $email, 'autocomplete="email"', 'entrar-email') ?>
            <?= campo('clave', 'Contraseña', 'password', $error_de('entrar'), '', 'autocomplete="current-password"', 'entrar-clave') ?>
            <p class="login-olvido"><a class="enlace" href="<?= $url_modo('recuperar') ?>" data-ir-modo="recuperar">Olvidé mi contraseña</a></p>
            <button class="boton boton-ancho" name="accion" value="entrar">Iniciar sesión</button>
        </form>

        <form class="login-form" data-modo="recuperar" action="<?= $url_modo('recuperar') ?>" method="post" data-validar>
            <h2 class="login-titulo">Recuperar contraseña</h2>
            <p>Escribe tu correo y te enviamos un enlace para crear una nueva.</p>
            <?php if (isset($error_de('recuperar')['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
            <?= campo_token() ?>
            <?= campo('email', 'E-mail', 'email', $error_de('recuperar'), $email, 'autocomplete="email"', 'recuperar-email') ?>
            <button class="boton boton-ancho" name="accion" value="recuperar">Enviar enlace</button>
            <p class="login-olvido"><a class="enlace" href="<?= $url_modo('entrar') ?>" data-ir-modo="entrar">Volver a iniciar sesión</a></p>
        </form>
    </div>

    <div class="login-lado login-lado-registro">
        <form class="login-form" data-modo="registro" action="<?= $url_modo('registro') ?>" method="post" data-validar>
            <h2 class="login-titulo">Crear cuenta</h2>
            <p>¿Ya tienes una? <a class="enlace" href="<?= $url_modo('entrar') ?>" data-ir-modo="entrar">Inicia sesión</a></p>
            <?php if (isset($error_de('registro')['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
            <?= campo_token() ?>
            <?= campo('nombre', 'Nombre', 'text', $error_de('registro'), $nombre, 'autocomplete="given-name" minlength="2"', 'registro-nombre') ?>
            <?= campo('email', 'E-mail', 'email', $error_de('registro'), $email, 'autocomplete="email"', 'registro-email') ?>
            <?= campo('clave', 'Contraseña', 'password', $error_de('registro'), '', 'autocomplete="new-password" minlength="8" data-fuerza', 'registro-clave') ?>
            <button class="boton boton-ancho" name="accion" value="registro">Crear cuenta</button>
            <p class="panel-nota">Al crearla aceptas los <a href="help.php?ver=terminos">términos</a> y la <a href="help.php?ver=privacidad">política de privacidad</a>.</p>
        </form>
    </div>
</section>

<?php include 'footer.php'; ?>
