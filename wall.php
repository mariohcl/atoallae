<?php
require_once __DIR__ . '/inc/funciones.php';
require_once __DIR__ . '/inc/muro.php';

$cuenta = $_SESSION['usuario'] ?? null;
$errores = [];
$frase = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* Si la foto supera el límite de PHP, el formulario llega vacío */
    $accion = $_POST ? texto_post('accion') : 'publicar';
    $id     = texto_post('id');
    $muro   = muro_leer();
    $post   = $muro[$id] ?? null;
    $es_fetch = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

    if ($accion === 'publicar') {
        if (!$cuenta) redirigir('login.php?volver=muro');
        $frase = preg_replace('/\s+/u', ' ', texto_post('frase'));
        $en_revision = count(array_filter($muro, fn ($p) => $p['autor'] === $cuenta['email'] && $p['estado'] === 'pendiente'));

        $errores = array_filter([
            'general' => !$_POST ? 'La foto es demasiado pesada. Prueba con una más liviana.'
                : (!token_valido() ? 'La página estuvo abierta mucho rato. Vuelve a publicar.'
                : ($en_revision >= 3 ? 'Ya tienes 3 publicaciones en revisión. Espera a que se aprueben para subir otra.' : '')),
            'frase'   => $frase === '' ? 'Escribe una frase, aunque sea corta.' : (mb_strlen($frase) > MURO_MAX_FRASE ? 'La frase puede tener hasta ' . MURO_MAX_FRASE . ' caracteres.' : ''),
            'permiso' => texto_post('permiso') ? '' : 'Marca esta casilla para publicar.',
        ]);
        if (!$errores) {
            [$foto, $error] = muro_guardar_foto($_FILES['foto'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            if ($error) $errores['foto'] = $error;
        }
        if (!$errores) {
            $nuevo = ['fecha' => time(), 'autor' => $cuenta['email'], 'nombre' => $cuenta['nombre'], 'frase' => $frase, 'foto' => $foto, 'saludes' => 0, 'estado' => 'pendiente', 'portada' => false, 'reportes' => 0];
            if (muro_cambiar(function (&$m) use ($nuevo) { $m[bin2hex(random_bytes(6))] = $nuevo; })) {
                $_SESSION['publicado'] = true;
                redirigir('wall.php#publicar');
            }
            muro_borrar_foto($nuevo);
            $errores['general'] = 'No se pudo guardar. Revisa que la carpeta "datos" tenga permiso de escritura.';
        }
    } else {
        $mensaje = 'No se pudo hacer el cambio. Recarga la página y prueba de nuevo.';
        $listo = false;

        if (token_valido() && $post && $accion === 'salud' && $post['estado'] === 'publicada') {
            $dado = in_array($id, $_SESSION['saludes'], true);
            $listo = muro_cambiar(function (&$m) use ($id, $dado) { $m[$id]['saludes'] = max(0, $m[$id]['saludes'] + ($dado ? -1 : 1)); });
            if ($listo) $_SESSION['saludes'] = $dado ? array_values(array_diff($_SESSION['saludes'], [$id])) : array_merge($_SESSION['saludes'], [$id]);
            $mensaje = '';
        } elseif (token_valido() && $post && $accion === 'reportar') {
            /* Un reporte por persona. Con 3, la publicación vuelve a revisión sola */
            $listo = in_array($id, $_SESSION['reportes'], true) || muro_cambiar(function (&$m) use ($id) {
                if (++$m[$id]['reportes'] >= 3) $m[$id]['estado'] = 'pendiente';
            });
            if ($listo) $_SESSION['reportes'][] = $id;
            $mensaje = 'Gracias por avisar. La vamos a revisar.';
        } elseif (token_valido() && $post && $accion === 'borrar' && $cuenta && $post['autor'] === $cuenta['email']) {
            $listo = muro_cambiar(function (&$m) use ($id) { unset($m[$id]); });
            if ($listo) muro_borrar_foto($post);
            $mensaje = 'Publicación borrada.';
        }

        if (!$listo && !$mensaje) $mensaje = 'No se pudo guardar. Inténtalo de nuevo.';
        if ($es_fetch) {
            http_response_code($listo ? 200 : 422);
            header('Content-Type: application/json');
            exit(json_encode(['mensaje' => $listo && $accion === 'salud' ? '' : $mensaje, 'saludes' => muro_leer()[$id]['saludes'] ?? 0, 'dado' => in_array($id, $_SESSION['saludes'], true)]));
        }
        if ($mensaje) avisar($mensaje);
        redirigir('wall.php' . ($accion === 'salud' ? '#post-' . rawurlencode($id) : ''));
    }
}

$muro = muro_leer();
$vista = is_string($_GET['ver'] ?? null) ? $_GET['ver'] : '';
$vista = in_array($vista, ['saludes', 'mias'], true) && ($vista !== 'mias' || $cuenta) ? $vista : '';

if ($vista === 'mias') {
    $lista = array_filter($muro, fn ($p) => $p['autor'] === $cuenta['email']);
    uasort($lista, fn ($a, $b) => $b['fecha'] <=> $a['fecha']);
} else {
    $lista = muro_publicadas($muro, $vista);
}
$cuantas = max(MURO_POR_PAGINA, min(500, (int) ($_GET['cuantas'] ?? 0)));
$visibles = array_slice($lista, 0, $cuantas, true);
$url_vista = fn (string $v, int $n = 0): string => 'wall.php' . (($q = http_build_query(array_filter(['ver' => $v, 'cuantas' => $n]))) ? '?' . e($q) : '');

$publicado = !empty($_SESSION['publicado']);
unset($_SESSION['publicado']);

/* Tres fotos pegadas en el hero: las más saludadas */
$pegadas = array_slice(array_filter(muro_publicadas($muro, 'saludes'), fn ($p) => $p['foto']), 0, 3, true);

$titulo = 'El muro | Atoallae';
$descripcion = MURO_CONSIGNA . ' Sube una foto o una frase al muro de Atoallae y junta saludes.';
$esquemas = [['@type' => 'CollectionPage', 'name' => 'El muro de Atoallae', 'url' => SITIO_URL . '/wall.php', 'inLanguage' => 'es-CL']];

include 'header.php';
?>

<section class="hero hero-muro" data-hero>
    <div class="hero-escena">
        <?= imagen('bg-contact.webp', '', 'hero-fondo', false) ?>
        <h1>El muro</h1>
        <div class="hero-pegadas" aria-hidden="true">
            <?php foreach ($pegadas as $p) echo '<div>' . imagen($p['foto'], '', '', false) . '</div>' ?>
        </div>
        <div class="hero-consigna">
            <p><?= destacar(MURO_CONSIGNA) ?></p>
            <a class="boton" href="#publicar">Subir lo mío</a>
            <a class="boton boton-linea" href="#muro">Ver lo del resto</a>
        </div>
    </div>
</section>

<div class="hoja">

<section class="contenedor muro-publicar" id="publicar">
    <div>
        <h2>Muéstralo en el muro</h2>
        <p>Un asado, un gol, un mueble que armaste sin instrucciones: lo que sea, si le pusiste todo. Escribe una frase y, si tienes, suma la foto.</p>
        <p>Cada ¡Salud! llena un poco el vaso. Con <?= MURO_LLENO ?> se llena y tu publicación se destaca. La mejor del mes se va a la portada. Revisamos todo antes de publicarlo, según estas <a class="enlace" href="help.php?ver=terminos#reglas-muro">reglas</a>.</p>
    </div>

    <div class="panel" id="panel-publicar" tabindex="-1">
        <?php if ($publicado): ?>
            <div class="panel-listo">
                <span class="visto"><?= icono('listo') ?></span>
                <h3>Tu publicación está en revisión</h3>
                <p>Apenas la aprobemos, aparece en el muro. Mientras, la puedes ver en Mis publicaciones.</p>
                <a class="enlace" href="wall.php#publicar" data-parcial="panel-publicar" data-sin-historia>Publicar otra</a>
            </div>
        <?php elseif (!$cuenta): ?>
            <div class="panel-listo">
                <?= trago(MURO_LLENO) ?>
                <h3>Para publicar necesitas una cuenta</h3>
                <p>Para dar ¡Salud! no hace falta.</p>
                <div class="botones">
                    <a class="boton" href="login.php?volver=muro">Iniciar sesión</a>
                    <a class="boton boton-linea" href="login.php?modo=registro&amp;volver=muro">Crear cuenta</a>
                </div>
            </div>
        <?php else: ?>
            <form action="wall.php#publicar" method="post" enctype="multipart/form-data" data-validar data-parcial="panel-publicar">
                <?php if (isset($errores['general'])): ?><p class="formulario-error" role="alert"><?= e($errores['general']) ?></p><?php endif ?>
                <?= campo_token() ?>
                <input type="hidden" name="accion" value="publicar">
                <?= campo('frase', 'Tu frase', 'textarea', $errores, $frase, 'maxlength="' . MURO_MAX_FRASE . '" data-contar') ?>

                <label class="subir" data-subir-foto>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                    <span class="subir-vacia"><?= icono('camara') ?> <span><b>Agregar una foto</b> <small>Opcional. JPG, PNG o WebP</small></span></span>
                </label>
                <?= campo_error('foto', $errores['foto'] ?? '') ?>

                <div class="campo casilla">
                    <input type="checkbox" id="permiso" name="permiso" value="1" required data-mensaje="Marca esta casilla para publicar.">
                    <label for="permiso">La foto es mía y las personas que aparecen están de acuerdo.</label>
                    <?= campo_error('permiso', $errores['permiso'] ?? '') ?>
                </div>
                <button class="boton boton-ancho">Publicar</button>
            </form>
        <?php endif ?>
    </div>
</section>

<section class="contenedor muro" id="muro">
    <h2 class="solo-lector">Publicaciones</h2>
    <nav class="categorias" aria-label="Ordenar el muro">
        <?php foreach (['' => 'Lo último', 'saludes' => 'Con más saludes'] + ($cuenta ? ['mias' => 'Mis publicaciones'] : []) as $v => $nombre): ?>
            <a id="ver-<?= $v ?: 'ultimo' ?>" href="<?= $url_vista($v) ?>" data-parcial="muro"<?= $v === $vista ? ' aria-current="true"' : '' ?>><?= $nombre ?></a>
        <?php endforeach ?>
    </nav>

    <?php if ($visibles): ?>
        <div class="muro-posts">
            <?php foreach ($visibles as $id => $p) echo tarjeta_muro($id, $p) ?>
        </div>
    <?php else: ?>
        <div class="tienda-vacia">
            <h3><?= $vista === 'mias' ? 'Todavía no publicas nada' : 'El muro está vacío' ?></h3>
            <p>Alguien tiene que partir.</p>
            <a class="boton" href="#publicar">Subir lo mío</a>
        </div>
    <?php endif ?>

    <?php if (count($lista) > $cuantas): ?>
        <p class="muro-mas"><a class="boton boton-linea" id="ver-mas" href="<?= $url_vista($vista, $cuantas + MURO_POR_PAGINA) ?>" data-parcial="muro">Ver más</a></p>
    <?php endif ?>
</section>

</div>

<?php include 'footer.php'; ?>
